<?php

namespace App\Services\ActivityLogBackup;

use App\Models\ActivityLogBackup;
use App\Services\ActivityLogBackup\Contracts\ActivityLogBackupWriterInterface;
use Google\Client as GoogleClient;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use Google\Service\Sheets\AddTableRequest;
use Google\Service\Sheets\AutoResizeDimensionsRequest;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\ClearValuesRequest;
use Google\Service\Sheets\Color;
use Google\Service\Sheets\ColorStyle;
use Google\Service\Sheets\DeleteTableRequest;
use Google\Service\Sheets\DimensionProperties;
use Google\Service\Sheets\DimensionRange;
use Google\Service\Sheets\GridProperties;
use Google\Service\Sheets\GridRange;
use Google\Service\Sheets\Request as SheetsRequest;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\Spreadsheet as GoogleSpreadsheet;
use Google\Service\Sheets\SpreadsheetProperties;
use Google\Service\Sheets\Table;
use Google\Service\Sheets\TableColumnProperties;
use Google\Service\Sheets\TableRowsProperties;
use Google\Service\Sheets\UpdateDimensionPropertiesRequest;
use Google\Service\Sheets\UpdateSheetPropertiesRequest;
use Google\Service\Sheets\ValueRange;
use RuntimeException;

class GoogleSheetsBackupWriter implements ActivityLogBackupWriterInterface
{
    private const MAX_RETRIES = 3;

    /**
     * Header names treated as numeric DOUBLE columns inside Google Sheets Tables.
     */
    private const NUMERIC_HEADERS = [
        'ID',
        'Response Time (ms)',
    ];

    /**
     * Capped pixel widths for long text columns after auto-resize so the sheet stays readable.
     */
    private const CAPPED_COLUMN_WIDTHS = [
        'URL' => 320,
        'User Agent' => 260,
        'Detail' => 360,
    ];

    public function __construct(private readonly ActivityLogSpreadsheetFormatter $formatter)
    {
    }

    public function driverName(): string
    {
        return 'google_sheets';
    }

    public function write(string $period, string $logType, array $headers, callable $rowChunkProducer): BackupWriteResult
    {
        $client = $this->createGoogleClient();
        $sheetsService = new Sheets($client);

        $spreadsheetId = $this->resolveSpreadsheetId($client, $sheetsService, $period);
        $sheetName = $this->formatter->sheetName($period, $logType);
        $tableName = $this->tableNameFor($sheetName);

        $sheetId = $this->ensureWorksheetExists($sheetsService, $spreadsheetId, $sheetName);
        $this->removeExistingTables($sheetsService, $spreadsheetId, $sheetId, $tableName);
        $this->clearWorksheet($sheetsService, $spreadsheetId, $sheetName);

        // Tulis header di baris 1
        $this->appendBatch($sheetsService, $spreadsheetId, $sheetName, [$headers]);

        $batchSize = max(100, (int) config('activity-log-backup.google_sheets.batch_size', 1000));
        $buffer = [];
        $rowsWritten = 0;

        $produced = $rowChunkProducer(function (array $chunk) use (
            $sheetsService,
            $spreadsheetId,
            $sheetName,
            $batchSize,
            &$buffer,
            &$rowsWritten
        ): void {
            foreach ($chunk as $row) {
                $buffer[] = array_map(
                    static fn ($cell) => $cell === null ? '' : $cell,
                    array_values($row)
                );

                if (count($buffer) >= $batchSize) {
                    $this->appendBatch($sheetsService, $spreadsheetId, $sheetName, $buffer);
                    $rowsWritten += count($buffer);
                    $buffer = [];
                }
            }
        });

        if ($buffer !== []) {
            $this->appendBatch($sheetsService, $spreadsheetId, $sheetName, $buffer);
            $rowsWritten += count($buffer);
        }

        if ($produced !== $rowsWritten) {
            throw new RuntimeException(
                "Jumlah baris Google Sheets tidak cocok untuk {$period} ({$logType}): diproduksi {$produced}, ditulis {$rowsWritten}."
            );
        }

        // Konversi rentang header + data langsung menjadi Google Sheets Table
        if ($rowsWritten > 0) {
            $this->applyTableFormatting(
                $sheetsService,
                $spreadsheetId,
                $sheetId,
                $sheetName,
                $logType,
                $headers,
                $rowsWritten + 1
            );
        }

        return new BackupWriteResult(
            driver: $this->driverName(),
            rowsWritten: $rowsWritten,
            spreadsheetId: $spreadsheetId,
            sheetName: $sheetName,
            localFilePath: null,
        );
    }

    /**
     * Konversi tab yang sudah ada datanya di Google Spreadsheet menjadi Google Sheets Table
     * tanpa menghapus atau mengubah isi datanya.
     *
     * @return array{spreadsheet_id: string, sheet_name: string, table_name: string, total_rows: int, total_columns: int}
     */
    public function convertExistingSheetToTable(
        string $sheetName,
        string $logType = ActivityLogBackup::TYPE_ACTIVITY,
        ?string $spreadsheetId = null
    ): array {
        $client = $this->createGoogleClient();
        $sheetsService = new Sheets($client);

        $targetSpreadsheetId = trim((string) ($spreadsheetId ?: config('activity-log-backup.google_sheets.spreadsheet_id', '')));
        if ($targetSpreadsheetId === '') {
            throw new RuntimeException('ACTIVITY_LOG_GOOGLE_SPREADSHEET_ID belum dikonfigurasi.');
        }

        $spreadsheet = $this->withRetry(fn () => $sheetsService->spreadsheets->get($targetSpreadsheetId, [
            'fields' => 'sheets(properties(sheetId,title),tables(tableId,name))',
        ]));

        $sheetId = null;
        foreach ($spreadsheet->getSheets() ?? [] as $sheet) {
            if ($sheet->getProperties()?->getTitle() === $sheetName) {
                $sheetId = (int) $sheet->getProperties()->getSheetId();
                break;
            }
        }

        if ($sheetId === null) {
            throw new RuntimeException("Tab '{$sheetName}' tidak ditemukan di spreadsheet {$targetSpreadsheetId}.");
        }

        $quotedName = "'" . str_replace("'", "''", $sheetName) . "'";
        $values = $this->withRetry(fn () => $sheetsService->spreadsheets_values->get(
            $targetSpreadsheetId,
            "{$quotedName}!A:Z"
        ))->getValues() ?? [];

        $totalRows = count($values);
        if ($totalRows < 2) {
            throw new RuntimeException("Tab '{$sheetName}' membutuhkan minimal 1 baris header dan 1 baris data untuk dikonversi ke table.");
        }

        $headers = array_values(array_map(static fn ($v) => trim((string) $v), $values[0]));
        $tableName = $this->tableNameFor($sheetName);

        $this->removeExistingTables($sheetsService, $targetSpreadsheetId, $sheetId, $tableName);
        $this->applyTableFormatting($sheetsService, $targetSpreadsheetId, $sheetId, $sheetName, $logType, $headers, $totalRows);

        return [
            'spreadsheet_id' => $targetSpreadsheetId,
            'sheet_name' => $sheetName,
            'table_name' => $tableName,
            'total_rows' => $totalRows,
            'total_columns' => count($headers),
        ];
    }

    /**
     * Format nama tabel valid untuk Google Sheets (hanya huruf, angka, underscore, diawali huruf).
     */
    public function tableNameFor(string $sheetName): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9_]+/', '_', $sheetName) ?? $sheetName;
        $sanitized = trim(preg_replace('/_+/', '_', $sanitized) ?? $sanitized, '_');

        if ($sanitized === '' || preg_match('/^[A-Za-z]/', $sanitized) !== 1) {
            $sanitized = 'Tbl_' . $sanitized;
        }

        return substr($sanitized, 0, 255);
    }

    /**
     * Bangun daftar batchUpdate Request untuk konversi ke Google Sheets Table + rapikan lebar kolom.
     *
     * @param  array<int, string>  $headers
     * @return array<int, SheetsRequest>
     */
    public function buildTableBatchRequests(
        int $sheetId,
        string $sheetName,
        string $logType,
        array $headers,
        int $totalRows
    ): array {
        $columnCount = count($headers);
        $tableName = $this->tableNameFor($sheetName);

        $columnProperties = [];
        foreach (array_values($headers) as $index => $headerName) {
            $isNumeric = in_array($headerName, self::NUMERIC_HEADERS, true);

            $colProp = new TableColumnProperties();
            $colProp->setColumnIndex($index);
            $colProp->setColumnName($headerName !== '' ? $headerName : 'Column_' . ($index + 1));
            $colProp->setColumnType(
                $isNumeric
                    ? TableColumnProperties::COLUMN_TYPE_DOUBLE
                    : TableColumnProperties::COLUMN_TYPE_TEXT
            );

            $columnProperties[] = $colProp;
        }

        $isUptime = $logType === ActivityLogBackup::TYPE_UPTIME;

        $headerColor = $isUptime
            ? new Color(['red' => 0.106, 'green' => 0.369, 'blue' => 0.125])
            : new Color(['red' => 0.122, 'green' => 0.306, 'blue' => 0.471]);
        $firstBandColor = new Color(['red' => 1.0, 'green' => 1.0, 'blue' => 1.0]);
        $secondBandColor = $isUptime
            ? new Color(['red' => 0.945, 'green' => 0.973, 'blue' => 0.953])
            : new Color(['red' => 0.949, 'green' => 0.965, 'blue' => 0.988]);

        $rowsProperties = new TableRowsProperties();
        $rowsProperties->setHeaderColorStyle(new ColorStyle(['rgbColor' => $headerColor]));
        $rowsProperties->setFirstBandColorStyle(new ColorStyle(['rgbColor' => $firstBandColor]));
        $rowsProperties->setSecondBandColorStyle(new ColorStyle(['rgbColor' => $secondBandColor]));

        $range = new GridRange();
        $range->setSheetId($sheetId);
        $range->setStartRowIndex(0);
        $range->setEndRowIndex(max(2, $totalRows));
        $range->setStartColumnIndex(0);
        $range->setEndColumnIndex($columnCount);

        $table = new Table();
        $table->setName($tableName);
        $table->setRange($range);
        $table->setColumnProperties($columnProperties);
        $table->setRowsProperties($rowsProperties);

        $addTableRequest = new AddTableRequest();
        $addTableRequest->setTable($table);

        $autoResize = new AutoResizeDimensionsRequest();
        $autoResize->setDimensions(new DimensionRange([
            'sheetId' => $sheetId,
            'dimension' => 'COLUMNS',
            'startIndex' => 0,
            'endIndex' => $columnCount,
        ]));

        $requests = [
            new SheetsRequest(['addTable' => $addTableRequest]),
            new SheetsRequest(['autoResizeDimensions' => $autoResize]),
        ];

        // Batasi lebar kolom teks panjang agar tabel tetap nyaman dibaca
        foreach (array_values($headers) as $index => $headerName) {
            if (!isset(self::CAPPED_COLUMN_WIDTHS[$headerName])) {
                continue;
            }

            $updateDim = new UpdateDimensionPropertiesRequest();
            $updateDim->setRange(new DimensionRange([
                'sheetId' => $sheetId,
                'dimension' => 'COLUMNS',
                'startIndex' => $index,
                'endIndex' => $index + 1,
            ]));
            $updateDim->setProperties(new DimensionProperties([
                'pixelSize' => self::CAPPED_COLUMN_WIDTHS[$headerName],
            ]));
            $updateDim->setFields('pixelSize');

            $requests[] = new SheetsRequest(['updateDimensionProperties' => $updateDim]);
        }

        $requests[] = $this->buildFreezeHeaderRequest($sheetId, 1, 0);

        return $requests;
    }

    /**
     * Bangun request updateSheetProperties untuk mengatur freeze header secara eksplisit
     * setelah data selesai ditulis agar area freeze tidak meluas dan mengunci scroll.
     */
    public function buildFreezeHeaderRequest(
        int $sheetId,
        int $frozenRowCount = 1,
        int $frozenColumnCount = 0
    ): SheetsRequest {
        $gridProperties = new GridProperties();
        $gridProperties->setFrozenRowCount(max(0, $frozenRowCount));
        $gridProperties->setFrozenColumnCount(max(0, $frozenColumnCount));

        $sheetProperties = new SheetProperties();
        $sheetProperties->setSheetId($sheetId);
        $sheetProperties->setGridProperties($gridProperties);

        $updateSheetProperties = new UpdateSheetPropertiesRequest();
        $updateSheetProperties->setProperties($sheetProperties);
        $updateSheetProperties->setFields('gridProperties.frozenRowCount,gridProperties.frozenColumnCount');

        return new SheetsRequest(['updateSheetProperties' => $updateSheetProperties]);
    }

    /**
     * Reset jumlah baris/kolom freeze di semua tab grid pada spreadsheet target
     * (berguna untuk memperbaiki tab lama yang area freeze-nya meluas hingga tidak bisa di-scroll).
     *
     * @return array<int, array{spreadsheet_id: string, sheet_name: string, previous_frozen_rows: int, frozen_rows: int}>
     */
    public function resetFrozenRows(?string $spreadsheetId = null, int $frozenRowCount = 1): array
    {
        $targetIds = [];
        $explicitId = trim((string) ($spreadsheetId ?: config('activity-log-backup.google_sheets.spreadsheet_id', '')));

        if ($explicitId !== '') {
            $targetIds[] = $explicitId;
        } else {
            $targetIds = ActivityLogBackup::query()
                ->whereNotNull('spreadsheet_id')
                ->where('spreadsheet_id', '!=', '')
                ->distinct()
                ->pluck('spreadsheet_id')
                ->map(static fn ($id) => trim((string) $id))
                ->filter(static fn ($id) => $id !== '')
                ->unique()
                ->values()
                ->all();
        }

        if ($targetIds === []) {
            throw new RuntimeException(
                'Tidak ada spreadsheet ID target. Set ACTIVITY_LOG_GOOGLE_SPREADSHEET_ID atau berikan parameter spreadsheetId.'
            );
        }

        $client = $this->createGoogleClient();
        $sheetsService = new Sheets($client);
        $updated = [];

        foreach ($targetIds as $targetId) {
            $spreadsheet = $this->withRetry(fn () => $sheetsService->spreadsheets->get($targetId, [
                'fields' => 'sheets.properties(sheetId,title,sheetType,gridProperties(rowCount,frozenRowCount,frozenColumnCount))',
            ]));

            $requests = [];
            $sheetMeta = [];

            foreach ($spreadsheet->getSheets() ?? [] as $sheet) {
                $props = $sheet->getProperties();
                $grid = $props?->getGridProperties();

                if (!$props || !$grid) {
                    continue;
                }

                $sheetType = $props->getSheetType();
                if ($sheetType !== null && $sheetType !== '' && $sheetType !== SheetProperties::SHEET_TYPE_GRID) {
                    continue;
                }

                $sheetId = (int) $props->getSheetId();
                $rowCount = (int) ($grid->getRowCount() ?? 0);
                $safeFrozen = $rowCount > 1 ? min(max(0, $frozenRowCount), $rowCount - 1) : 0;

                $requests[] = $this->buildFreezeHeaderRequest($sheetId, $safeFrozen, 0);
                $sheetMeta[] = [
                    'spreadsheet_id' => $targetId,
                    'sheet_name' => (string) $props->getTitle(),
                    'previous_frozen_rows' => (int) ($grid->getFrozenRowCount() ?? 0),
                    'frozen_rows' => $safeFrozen,
                ];
            }

            if ($requests !== []) {
                $this->withRetry(fn () => $sheetsService->spreadsheets->batchUpdate(
                    $targetId,
                    new BatchUpdateSpreadsheetRequest(['requests' => $requests])
                ));
                $updated = array_merge($updated, $sheetMeta);
            }
        }

        return $updated;
    }

    /**
     * @param  array<int, string>  $headers
     */
    private function applyTableFormatting(
        Sheets $sheetsService,
        string $spreadsheetId,
        int $sheetId,
        string $sheetName,
        string $logType,
        array $headers,
        int $totalRows
    ): void {
        $requests = $this->buildTableBatchRequests($sheetId, $sheetName, $logType, $headers, $totalRows);

        $batchRequest = new BatchUpdateSpreadsheetRequest([
            'requests' => $requests,
        ]);

        $this->withRetry(fn () => $sheetsService->spreadsheets->batchUpdate($spreadsheetId, $batchRequest));
    }

    private function removeExistingTables(
        Sheets $sheetsService,
        string $spreadsheetId,
        int $sheetId,
        string $tableName
    ): void {
        $spreadsheet = $this->withRetry(fn () => $sheetsService->spreadsheets->get($spreadsheetId, [
            'fields' => 'sheets(properties(sheetId),tables(tableId,name))',
        ]));

        $tableIdsToDelete = [];
        $targetNameLower = strtolower($tableName);

        foreach ($spreadsheet->getSheets() ?? [] as $sheet) {
            $currentSheetId = $sheet->getProperties()?->getSheetId();
            foreach ($sheet->getTables() ?? [] as $table) {
                $existingId = $table->getTableId();
                $existingName = strtolower((string) $table->getName());
                if ($existingId && ($currentSheetId === $sheetId || $existingName === $targetNameLower)) {
                    $tableIdsToDelete[$existingId] = $existingId;
                }
            }
        }

        if ($tableIdsToDelete === []) {
            return;
        }

        $requests = [];
        foreach ($tableIdsToDelete as $tableId) {
            $deleteTable = new DeleteTableRequest();
            $deleteTable->setTableId($tableId);
            $requests[] = new SheetsRequest(['deleteTable' => $deleteTable]);
        }

        $this->withRetry(fn () => $sheetsService->spreadsheets->batchUpdate(
            $spreadsheetId,
            new BatchUpdateSpreadsheetRequest(['requests' => $requests])
        ));
    }

    private function createGoogleClient(): GoogleClient
    {
        $credentialsPath = (string) config(
            'activity-log-backup.google_sheets.credentials_path',
            storage_path('app/google/credentials.json')
        );

        if ($credentialsPath === '' || !is_file($credentialsPath) || !is_readable($credentialsPath)) {
            throw new RuntimeException(
                "File kredensial Google Service Account tidak ditemukan atau tidak dapat dibaca: {$credentialsPath}"
            );
        }

        $client = new GoogleClient();
        $client->setAuthConfig($credentialsPath);
        $client->addScope(Sheets::SPREADSHEETS);

        $driveFolderId = (string) config('activity-log-backup.google_sheets.drive_folder_id', '');
        if ($driveFolderId !== '') {
            $client->addScope(Drive::DRIVE_FILE);
        }

        return $client;
    }

    private function resolveSpreadsheetId(GoogleClient $client, Sheets $sheetsService, string $period): string
    {
        $configuredId = trim((string) config('activity-log-backup.google_sheets.spreadsheet_id', ''));
        if ($configuredId !== '') {
            return $configuredId;
        }

        $driveFolderId = trim((string) config('activity-log-backup.google_sheets.drive_folder_id', ''));
        if ($driveFolderId === '') {
            throw new RuntimeException(
                'ACTIVITY_LOG_GOOGLE_SPREADSHEET_ID atau ACTIVITY_LOG_GOOGLE_DRIVE_FOLDER_ID belum dikonfigurasi.'
            );
        }

        $year = substr($period, 0, 4);
        $prefix = trim((string) config('activity-log-backup.google_sheets.spreadsheet_name_prefix', 'INIXCOFFEE Activity Log'));
        $targetTitle = "{$prefix} {$year}";

        $driveService = new Drive($client);
        $escapedTitle = str_replace("'", "\\'", $targetTitle);
        $escapedFolder = str_replace("'", "\\'", $driveFolderId);

        $existing = $this->withRetry(fn () => $driveService->files->listFiles([
            'q' => "name = '{$escapedTitle}' and '{$escapedFolder}' in parents and mimeType = 'application/vnd.google-apps.spreadsheet' and trashed = false",
            'fields' => 'files(id, name)',
            'pageSize' => 1,
            'supportsAllDrives' => true,
            'includeItemsFromAllDrives' => true,
        ]));

        $files = $existing->getFiles();
        if (!empty($files)) {
            return (string) $files[0]->getId();
        }

        $created = $this->withRetry(function () use ($driveService, $targetTitle, $driveFolderId) {
            $fileMetadata = new DriveFile([
                'name' => $targetTitle,
                'mimeType' => 'application/vnd.google-apps.spreadsheet',
                'parents' => [$driveFolderId],
            ]);

            return $driveService->files->create($fileMetadata, [
                'fields' => 'id',
                'supportsAllDrives' => true,
            ]);
        });

        $newId = (string) $created->getId();
        if ($newId === '') {
            $spreadsheet = $this->withRetry(fn () => $sheetsService->spreadsheets->create(new GoogleSpreadsheet([
                'properties' => new SpreadsheetProperties(['title' => $targetTitle]),
            ])));
            $newId = (string) $spreadsheet->spreadsheetId;
        }

        return $newId;
    }

    private function ensureWorksheetExists(Sheets $sheetsService, string $spreadsheetId, string $sheetName): int
    {
        $spreadsheet = $this->withRetry(fn () => $sheetsService->spreadsheets->get($spreadsheetId, [
            'fields' => 'sheets.properties(sheetId,title)',
        ]));

        foreach ($spreadsheet->getSheets() ?? [] as $sheet) {
            if ($sheet->getProperties()?->getTitle() === $sheetName) {
                return (int) $sheet->getProperties()->getSheetId();
            }
        }

        $batchRequest = new BatchUpdateSpreadsheetRequest([
            'requests' => [
                new SheetsRequest([
                    'addSheet' => [
                        'properties' => [
                            'title' => $sheetName,
                        ],
                    ],
                ]),
            ],
        ]);

        $response = $this->withRetry(fn () => $sheetsService->spreadsheets->batchUpdate($spreadsheetId, $batchRequest));
        $addedSheetId = $response->getReplies()[0]?->getAddSheet()?->getProperties()?->getSheetId();

        if ($addedSheetId === null) {
            throw new RuntimeException("Gagal mendapatkan sheetId setelah membuat tab '{$sheetName}'.");
        }

        return (int) $addedSheetId;
    }

    private function clearWorksheet(Sheets $sheetsService, string $spreadsheetId, string $sheetName): void
    {
        $quotedName = "'" . str_replace("'", "''", $sheetName) . "'";
        $this->withRetry(fn () => $sheetsService->spreadsheets_values->clear(
            $spreadsheetId,
            "{$quotedName}!A:Z",
            new ClearValuesRequest()
        ));
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function appendBatch(Sheets $sheetsService, string $spreadsheetId, string $sheetName, array $rows): void
    {
        $quotedName = "'" . str_replace("'", "''", $sheetName) . "'";
        $body = new ValueRange(['values' => $rows]);

        // Gunakan OVERWRITE (bukan INSERT_ROWS) karena sheet sudah dibersihkan sebelumnya;
        // INSERT_ROWS pada sheet yang memiliki frozenRowCount dapat meluaskan area freeze hingga mengunci scroll.
        $this->withRetry(fn () => $sheetsService->spreadsheets_values->append(
            $spreadsheetId,
            "{$quotedName}!A1",
            $body,
            [
                'valueInputOption' => 'RAW',
                'insertDataOption' => 'OVERWRITE',
            ]
        ));
    }

    /**
     * @template T
     * @param  callable(): T  $operation
     * @return T
     */
    private function withRetry(callable $operation): mixed
    {
        $attempt = 0;

        while (true) {
            try {
                return $operation();
            } catch (GoogleServiceException $e) {
                $attempt++;
                $code = (int) $e->getCode();
                $retryable = $code === 429 || ($code >= 500 && $code < 600);

                if (!$retryable || $attempt >= self::MAX_RETRIES) {
                    throw new RuntimeException('Google Sheets API error: ' . $e->getMessage(), $code, $e);
                }

                usleep($attempt * 500_000);
            }
        }
    }
}
