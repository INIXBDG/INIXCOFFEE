<?php

namespace App\Services\ActivityLogBackup;

use App\Services\ActivityLogBackup\Contracts\ActivityLogBackupWriterInterface;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

class LocalExcelBackupWriter implements ActivityLogBackupWriterInterface
{
    public function __construct(private readonly ActivityLogSpreadsheetFormatter $formatter)
    {
    }

    public function driverName(): string
    {
        return 'local_xlsx';
    }

    public function buildRelativePath(string $period): string
    {
        $year = substr($period, 0, 4);
        $directory = trim((string) config('activity-log-backup.local.directory', 'backups/activity-logs'), '/');

        return "{$directory}/{$year}/activity-log-{$period}.xlsx";
    }

    public function write(string $period, string $logType, array $headers, callable $rowChunkProducer): BackupWriteResult
    {
        $diskName = (string) config('activity-log-backup.local.disk', 'local');
        $disk = Storage::disk($diskName);
        $relativePath = $this->buildRelativePath($period);
        $sheetName = $this->formatter->sheetName($period, $logType);

        $tempLoadFile = null;
        $tempSaveFile = null;

        try {
            // Muat file bulanan yang sudah ada agar sheet Activity & Uptime tersimpan dalam satu workbook
            if ($disk->exists($relativePath)) {
                $tempLoadFile = tempnam(sys_get_temp_dir(), 'actlog_load_') . '.xlsx';
                $readStream = $disk->readStream($relativePath);
                if (!is_resource($readStream)) {
                    throw new RuntimeException("Gagal membaca file backup lokal yang sudah ada: {$relativePath}");
                }
                file_put_contents($tempLoadFile, $readStream);
                fclose($readStream);

                $spreadsheet = IOFactory::load($tempLoadFile);

                if ($spreadsheet->sheetNameExists($sheetName)) {
                    $existingSheet = $spreadsheet->getSheetByName($sheetName);
                    $sheet = $spreadsheet->createSheet();
                    if ($existingSheet !== null) {
                        $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($existingSheet));
                    }
                    $sheet->setTitle($sheetName);
                } else {
                    $sheet = $spreadsheet->createSheet();
                    $sheet->setTitle($sheetName);
                }
            } else {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle($sheetName);
            }

            // Header row
            foreach ($headers as $colIdx => $headerText) {
                $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValueExplicit($colLetter . '1', (string) $headerText, DataType::TYPE_STRING);
            }

            $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F4E78'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->freezePane('A2');

            // Stream rows into worksheet
            $currentRow = 2;
            $rowsWritten = 0;

            $produced = $rowChunkProducer(function (array $chunk) use ($sheet, &$currentRow, &$rowsWritten): void {
                foreach ($chunk as $row) {
                    foreach (array_values($row) as $colIdx => $cellValue) {
                        $colLetter = Coordinate::stringFromColumnIndex($colIdx + 1);
                        $cellCoord = $colLetter . $currentRow;

                        if (is_int($cellValue) || is_float($cellValue)) {
                            $sheet->setCellValueExplicit($cellCoord, $cellValue, DataType::TYPE_NUMERIC);
                        } else {
                            $sheet->setCellValueExplicit($cellCoord, (string) ($cellValue ?? ''), DataType::TYPE_STRING);
                        }
                    }

                    $currentRow++;
                    $rowsWritten++;
                }
            });

            if ($produced !== $rowsWritten) {
                throw new RuntimeException(
                    "Jumlah baris Excel tidak cocok untuk {$period} ({$logType}): diproduksi {$produced}, ditulis {$rowsWritten}."
                );
            }

            $sheet->setAutoFilter("A1:{$lastColLetter}" . max(1, $currentRow - 1));

            for ($i = 1; $i <= count($headers); $i++) {
                $colLetter = Coordinate::stringFromColumnIndex($i);
                $sheet->getColumnDimension($colLetter)->setWidth(20);
            }

            // Simpan ke temp file lalu stream ke Laravel Storage disk
            $tempSaveFile = tempnam(sys_get_temp_dir(), 'actlog_save_') . '.xlsx';
            $writer = new Xlsx($spreadsheet);
            $writer->save($tempSaveFile);

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            $stream = fopen($tempSaveFile, 'rb');
            if (!is_resource($stream)) {
                throw new RuntimeException("Gagal membuka file sementara hasil export: {$tempSaveFile}");
            }

            try {
                $stored = $disk->writeStream($relativePath, $stream);
            } finally {
                fclose($stream);
            }

            if ($stored === false || !$disk->exists($relativePath) || $disk->size($relativePath) <= 0) {
                throw new RuntimeException("Verifikasi file backup lokal gagal: {$relativePath}");
            }

            return new BackupWriteResult(
                driver: $this->driverName(),
                rowsWritten: $rowsWritten,
                spreadsheetId: null,
                sheetName: $sheetName,
                localFilePath: $relativePath,
            );
        } finally {
            if ($tempLoadFile && file_exists($tempLoadFile)) {
                @unlink($tempLoadFile);
            }
            if ($tempSaveFile && file_exists($tempSaveFile)) {
                @unlink($tempSaveFile);
            }
        }
    }
}
