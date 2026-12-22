<?php

namespace App\Services\ActivityLogBackup;

use App\Models\activityLog;
use App\Models\ActivityLogBackup;
use App\Models\ActivityLogMonthlyEngagement;
use App\Models\karyawan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class ActivityLogBackupService
{
    public function __construct(
        private readonly LocalExcelBackupWriter $localWriter,
        private readonly GoogleSheetsBackupWriter $googleSheetsWriter,
        private readonly ActivityLogSpreadsheetFormatter $formatter,
    ) {
    }

    /**
     * Hitung batas cutoff retensi.
     * Contoh (retention_months = 1, reference = 2026-12-08):
     * cutoff = 2026-11-01 00:00:00 -> Desember & November tetap ada; Oktober, September, dst. diproses.
     */
    public function resolveCutoff(?Carbon $referenceDate = null): Carbon
    {
        $now = ($referenceDate ?? Carbon::now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $retentionMonths = max(0, (int) config('activity-log-backup.retention_months', 1));

        return $now->copy()->startOfMonth()->subMonths($retentionMonths);
    }

    /**
     * Jalankan arsip & retensi untuk semua bulan yang melewati batas retensi (atau bulan spesifik).
     *
     * @return array{
     *     cutoff: string,
     *     driver: string,
     *     dry_run: bool,
     *     periods: array<int, array<string, mixed>>,
     *     has_failures: bool
     * }
     */
    public function archive(
        ?string $onlyMonth = null,
        bool $dryRun = false,
        bool $force = false,
        ?string $driverOverride = null,
        ?Carbon $referenceDate = null
    ): array {
        $driver = $this->resolveDriver($driverOverride);
        $cutoff = $this->resolveCutoff($referenceDate);
        $periods = $this->discoverEligiblePeriods($cutoff, $onlyMonth, $force);

        $karyawanMap = karyawan::select('id', 'nama_lengkap', 'jabatan', 'divisi')
            ->get()
            ->keyBy(static fn ($k) => (string) $k->id);

        $results = [];
        $hasFailures = false;

        foreach ($periods as $period) {
            $uptimeResult = $this->processUptimePeriod($period, $driver, $dryRun, $force);
            $activityResult = $this->processActivityPeriod($period, $driver, $dryRun, $force, $karyawanMap);

            if (($uptimeResult['status'] ?? '') === ActivityLogBackup::STATUS_FAILED
                || ($activityResult['status'] ?? '') === ActivityLogBackup::STATUS_FAILED) {
                $hasFailures = true;
            }

            $results[] = [
                'period' => $period,
                'uptime' => $uptimeResult,
                'activity' => $activityResult,
            ];
        }

        return [
            'cutoff' => $cutoff->format('Y-m-d H:i:s'),
            'driver' => $driver,
            'dry_run' => $dryRun,
            'periods' => $results,
            'has_failures' => $hasFailures,
        ];
    }

    /**
     * @return array<int, string>
     */
    public function discoverEligiblePeriods(Carbon $cutoff, ?string $onlyMonth = null, bool $force = false): array
    {
        if ($onlyMonth !== null && $onlyMonth !== '') {
            if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $onlyMonth) !== 1) {
                throw new InvalidArgumentException("Format bulan tidak valid: '{$onlyMonth}'. Gunakan format YYYY-MM.");
            }

            $periodStart = Carbon::createFromFormat('Y-m-d H:i:s', "{$onlyMonth}-01 00:00:00", 'Asia/Jakarta');
            if ($periodStart->greaterThanOrEqualTo($cutoff) && !$force) {
                throw new InvalidArgumentException(
                    "Periode {$onlyMonth} masih dalam masa retensi (cutoff: {$cutoff->format('Y-m-d')}). Gunakan --force hanya jika benar-benar yakin."
                );
            }

            return [$onlyMonth];
        }

        $cutoffStr = $cutoff->format('Y-m-d H:i:s');

        $activityPeriods = activityLog::userActivity()
            ->where('created_at', '<', $cutoffStr)
            ->selectRaw("DISTINCT DATE_FORMAT(created_at, '%Y-%m') as period")
            ->pluck('period');

        $uptimePeriods = activityLog::uptime()
            ->whereRaw('COALESCE(checked_at, created_at) < ?', [$cutoffStr])
            ->selectRaw("DISTINCT DATE_FORMAT(COALESCE(checked_at, created_at), '%Y-%m') as period")
            ->pluck('period');

        return $activityPeriods
            ->concat($uptimePeriods)
            ->filter(static fn ($p) => is_string($p) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) === 1)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Backup data uptime untuk periode tertentu TANPA menghapus dari database.
     *
     * @return array<string, mixed>
     */
    private function processUptimePeriod(string $period, string $driver, bool $dryRun, bool $force): array
    {
        $existing = ActivityLogBackup::where('period', $period)
            ->where('log_type', ActivityLogBackup::TYPE_UPTIME)
            ->first();

        if ($existing && $existing->status === ActivityLogBackup::STATUS_COMPLETED && !$force) {
            return [
                'status' => 'skipped_already_backed_up',
                'row_count' => $existing->row_count,
                'deleted_count' => 0,
                'spreadsheet_id' => $existing->spreadsheet_id,
                'sheet_name' => $existing->sheet_name,
                'local_file_path' => $existing->local_file_path,
            ];
        }

        [$periodStart, $periodEnd] = $this->periodBounds($period);

        $baseQuery = activityLog::uptime()
            ->whereRaw('COALESCE(checked_at, created_at) BETWEEN ? AND ?', [$periodStart, $periodEnd]);

        $maxId = (clone $baseQuery)->max('id');
        if ($maxId === null) {
            return [
                'status' => 'no_data',
                'row_count' => 0,
                'deleted_count' => 0,
            ];
        }

        $rowCount = (clone $baseQuery)->where('id', '<=', $maxId)->count();
        if ($rowCount === 0) {
            return [
                'status' => 'no_data',
                'row_count' => 0,
                'deleted_count' => 0,
            ];
        }

        if ($dryRun) {
            return [
                'status' => 'dry_run',
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'note' => 'Uptime akan di-backup ke spreadsheet dan TIDAK dihapus dari DB',
            ];
        }

        $record = ActivityLogBackup::updateOrCreate(
            ['period' => $period, 'log_type' => ActivityLogBackup::TYPE_UPTIME],
            [
                'status' => ActivityLogBackup::STATUS_PENDING,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'max_activity_log_id' => $maxId,
                'storage_driver' => $driver,
                'error_message' => null,
            ]
        );

        $readChunk = max(100, (int) config('activity-log-backup.read_chunk_size', 1000));
        $headers = $this->formatter->headersFor(ActivityLogBackup::TYPE_UPTIME);

        $producer = function (callable $consumer) use ($periodStart, $periodEnd, $maxId, $readChunk): int {
            $total = 0;

            activityLog::uptime()
                ->whereRaw('COALESCE(checked_at, created_at) BETWEEN ? AND ?', [$periodStart, $periodEnd])
                ->where('id', '<=', $maxId)
                ->select(['id', 'status', 'url', 'ip', 'detail', 'is_up', 'response_time_ms', 'checked_at', 'created_at'])
                ->chunkById($readChunk, function (Collection $chunk) use ($consumer, &$total): void {
                    $rows = [];
                    foreach ($chunk as $log) {
                        $rows[] = $this->formatter->formatUptimeRow($log);
                    }
                    $consumer($rows);
                    $total += count($rows);
                }, 'id');

            return $total;
        };

        try {
            $writeMeta = $this->executeWriters($driver, $period, ActivityLogBackup::TYPE_UPTIME, $headers, $producer, $rowCount);

            $record->update([
                'status' => ActivityLogBackup::STATUS_COMPLETED,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'spreadsheet_id' => $writeMeta['spreadsheet_id'],
                'sheet_name' => $writeMeta['sheet_name'],
                'local_file_path' => $writeMeta['local_file_path'],
                'backed_up_at' => now(),
                'deleted_at' => null,
                'error_message' => $writeMeta['warning'],
            ]);

            return [
                'status' => ActivityLogBackup::STATUS_COMPLETED,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'spreadsheet_id' => $writeMeta['spreadsheet_id'],
                'sheet_name' => $writeMeta['sheet_name'],
                'local_file_path' => $writeMeta['local_file_path'],
                'warning' => $writeMeta['warning'],
            ];
        } catch (\Throwable $e) {
            Log::error("Backup uptime activity log gagal untuk periode {$period}", [
                'error' => $e->getMessage(),
            ]);

            $record->update([
                'status' => ActivityLogBackup::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return [
                'status' => ActivityLogBackup::STATUS_FAILED,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Backup data aktivitas user non-uptime, simpan ringkasan engagement bulanan,
     * lalu hapus baris yang ter-backup setelah verifikasi berhasil.
     *
     * @param  Collection<string, object>  $karyawanMap
     * @return array<string, mixed>
     */
    private function processActivityPeriod(
        string $period,
        string $driver,
        bool $dryRun,
        bool $force,
        Collection $karyawanMap
    ): array {
        [$periodStart, $periodEnd] = $this->periodBounds($period);

        $baseQuery = activityLog::userActivity()
            ->whereBetween('created_at', [$periodStart, $periodEnd]);

        $maxId = (clone $baseQuery)->max('id');
        if ($maxId === null) {
            return [
                'status' => 'no_data',
                'row_count' => 0,
                'deleted_count' => 0,
            ];
        }

        $rowCount = (clone $baseQuery)->where('id', '<=', $maxId)->count();
        if ($rowCount === 0) {
            return [
                'status' => 'no_data',
                'row_count' => 0,
                'deleted_count' => 0,
            ];
        }

        $existing = ActivityLogBackup::where('period', $period)
            ->where('log_type', ActivityLogBackup::TYPE_ACTIVITY)
            ->first();

        if ($existing && $existing->status === ActivityLogBackup::STATUS_COMPLETED && !$force && $existing->deleted_at !== null) {
            // Jika masih ada data baru tersisa untuk periode lama, tetap proses hanya jika force atau ada sisa belum terhapus
            if ($maxId <= (int) ($existing->max_activity_log_id ?? 0)) {
                return [
                    'status' => 'skipped_already_backed_up',
                    'row_count' => $existing->row_count,
                    'deleted_count' => $existing->deleted_count,
                ];
            }
        }

        if ($dryRun) {
            $activeUserCount = (clone $baseQuery)
                ->where('id', '<=', $maxId)
                ->whereNotNull('user_id')
                ->whereRaw("user_id REGEXP '^[0-9]+$'")
                ->distinct('user_id')
                ->count('user_id');

            return [
                'status' => 'dry_run',
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'would_delete_count' => $rowCount,
                'engagement_users' => $activeUserCount,
            ];
        }

        $record = ActivityLogBackup::updateOrCreate(
            ['period' => $period, 'log_type' => ActivityLogBackup::TYPE_ACTIVITY],
            [
                'status' => ActivityLogBackup::STATUS_PENDING,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'max_activity_log_id' => $maxId,
                'storage_driver' => $driver,
                'error_message' => null,
            ]
        );

        $readChunk = max(100, (int) config('activity-log-backup.read_chunk_size', 1000));
        $headers = $this->formatter->headersFor(ActivityLogBackup::TYPE_ACTIVITY);

        $producer = function (callable $consumer) use ($periodStart, $periodEnd, $maxId, $readChunk, $karyawanMap): int {
            $total = 0;

            activityLog::userActivity()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->where('id', '<=', $maxId)
                ->select([
                    'id',
                    'user_id',
                    'status',
                    'method',
                    'url',
                    'ip',
                    'platform',
                    'browser',
                    'device',
                    'user_agent',
                    'detail',
                    'created_at',
                ])
                ->chunkById($readChunk, function (Collection $chunk) use ($consumer, $karyawanMap, &$total): void {
                    $rows = [];
                    foreach ($chunk as $log) {
                        $karyawan = $log->user_id !== null ? $karyawanMap->get((string) $log->user_id) : null;
                        $rows[] = $this->formatter->formatActivityRow($log, $karyawan);
                    }
                    $consumer($rows);
                    $total += count($rows);
                }, 'id');

            return $total;
        };

        try {
            // 1. Simpan ringkasan engagement bulanan SEBELUM penghapusan
            $engagementSaved = $this->saveMonthlyEngagementSummary($period, $periodStart, $periodEnd, $maxId);

            // 2. Backup ke spreadsheet (fail-safe: jika gagal akan lempar exception -> DB tidak dihapus)
            $writeMeta = $this->executeWriters($driver, $period, ActivityLogBackup::TYPE_ACTIVITY, $headers, $producer, $rowCount);

            // 3. Kumpulkan user_id terdampak untuk invalidasi cache
            $affectedUserIds = activityLog::userActivity()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->where('id', '<=', $maxId)
                ->whereNotNull('user_id')
                ->distinct()
                ->pluck('user_id');

            // 4. Hapus data non-uptime secara bertahap (chunked delete) hanya sampai max_id yang ter-backup
            $deleteChunk = max(100, (int) config('activity-log-backup.delete_chunk_size', 2000));
            $deletedTotal = 0;

            do {
                $ids = activityLog::userActivity()
                    ->whereBetween('created_at', [$periodStart, $periodEnd])
                    ->where('id', '<=', $maxId)
                    ->orderBy('id')
                    ->limit($deleteChunk)
                    ->pluck('id');

                if ($ids->isEmpty()) {
                    break;
                }

                $deletedTotal += activityLog::whereIn('id', $ids)->delete();
            } while (true);

            // 5. Bersihkan cache halaman activity log user terdampak
            foreach ($affectedUserIds as $userId) {
                activityLog::clearUserCache($userId);
            }

            $record->update([
                'status' => ActivityLogBackup::STATUS_COMPLETED,
                'row_count' => $rowCount,
                'deleted_count' => $deletedTotal,
                'spreadsheet_id' => $writeMeta['spreadsheet_id'],
                'sheet_name' => $writeMeta['sheet_name'],
                'local_file_path' => $writeMeta['local_file_path'],
                'backed_up_at' => now(),
                'deleted_at' => now(),
                'error_message' => $writeMeta['warning'],
            ]);

            return [
                'status' => ActivityLogBackup::STATUS_COMPLETED,
                'row_count' => $rowCount,
                'deleted_count' => $deletedTotal,
                'engagement_users_saved' => $engagementSaved,
                'spreadsheet_id' => $writeMeta['spreadsheet_id'],
                'sheet_name' => $writeMeta['sheet_name'],
                'local_file_path' => $writeMeta['local_file_path'],
                'warning' => $writeMeta['warning'],
            ];
        } catch (\Throwable $e) {
            Log::error("Backup & pruning activity log gagal untuk periode {$period}; data DB TIDAK dihapus.", [
                'error' => $e->getMessage(),
            ]);

            $record->update([
                'status' => ActivityLogBackup::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return [
                'status' => ActivityLogBackup::STATUS_FAILED,
                'row_count' => $rowCount,
                'deleted_count' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Simpan daftar user aktif per bulan ke `activity_log_monthly_engagements`
     * agar heatmap engagement tahunan di Dashboard KPI tetap akurat setelah pruning.
     */
    private function saveMonthlyEngagementSummary(
        string $period,
        string $periodStart,
        string $periodEnd,
        int $maxId
    ): int {
        [$yearStr, $monthStr] = explode('-', $period);
        $year = (int) $yearStr;
        $month = (int) $monthStr;

        $rows = activityLog::userActivity()
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->where('id', '<=', $maxId)
            ->whereNotNull('user_id')
            ->whereRaw("user_id REGEXP '^[0-9]+$'")
            ->selectRaw('CAST(user_id AS UNSIGNED) as uid, COUNT(*) as total')
            ->groupBy(DB::raw('CAST(user_id AS UNSIGNED)'))
            ->get();

        if ($rows->isEmpty()) {
            return 0;
        }

        $now = now();
        $upsertPayload = [];

        foreach ($rows as $row) {
            $upsertPayload[] = [
                'period' => $period,
                'year' => $year,
                'month' => $month,
                'user_id' => (int) $row->uid,
                'activity_count' => (int) $row->total,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($upsertPayload, 500) as $batch) {
            ActivityLogMonthlyEngagement::upsert(
                $batch,
                ['period', 'user_id'],
                ['activity_count', 'updated_at']
            );
        }

        return count($upsertPayload);
    }

    /**
     * @param  array<int, string>  $headers
     * @return array{spreadsheet_id: ?string, sheet_name: ?string, local_file_path: ?string, warning: ?string}
     */
    private function executeWriters(
        string $driver,
        string $period,
        string $logType,
        array $headers,
        callable $producer,
        int $expectedCount
    ): array {
        $spreadsheetId = null;
        $sheetName = null;
        $localFilePath = null;
        $warning = null;

        if ($driver === 'local_xlsx' || $driver === 'both') {
            $localResult = $this->localWriter->write($period, $logType, $headers, $producer);
            if ($localResult->rowsWritten !== $expectedCount) {
                throw new RuntimeException(
                    "Verifikasi jumlah baris arsip lokal gagal: diharapkan {$expectedCount}, tertulis {$localResult->rowsWritten}."
                );
            }
            $localFilePath = $localResult->localFilePath;
            $sheetName = $localResult->sheetName;
        }

        if ($driver === 'google_sheets' || $driver === 'both') {
            try {
                $sheetsResult = $this->googleSheetsWriter->write($period, $logType, $headers, $producer);
                if ($sheetsResult->rowsWritten !== $expectedCount) {
                    throw new RuntimeException(
                        "Verifikasi jumlah baris Google Sheets gagal: diharapkan {$expectedCount}, tertulis {$sheetsResult->rowsWritten}."
                    );
                }
                $spreadsheetId = $sheetsResult->spreadsheetId;
                $sheetName = $sheetsResult->sheetName ?? $sheetName;
            } catch (\Throwable $e) {
                $strict = (bool) config('activity-log-backup.google_sheets.require_success_in_both_mode', true);
                if ($driver === 'google_sheets' || $strict) {
                    throw $e;
                }

                $warning = 'Arsip lokal berhasil, namun Google Sheets dilewati: ' . $e->getMessage();
                Log::warning($warning, [
                    'period' => $period,
                    'log_type' => $logType,
                ]);
            }
        }

        return [
            'spreadsheet_id' => $spreadsheetId,
            'sheet_name' => $sheetName,
            'local_file_path' => $localFilePath,
            'warning' => $warning,
        ];
    }

    private function resolveDriver(?string $override): string
    {
        $driver = strtolower(trim((string) ($override ?: config('activity-log-backup.driver', 'both'))));

        if (!in_array($driver, ['both', 'google_sheets', 'local_xlsx'], true)) {
            throw new InvalidArgumentException(
                "Driver backup tidak valid: '{$driver}'. Pilih salah satu: both, google_sheets, local_xlsx."
            );
        }

        return $driver;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function periodBounds(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m-d H:i:s', "{$period}-01 00:00:00", 'Asia/Jakarta');
        $end = $start->copy()->endOfMonth();

        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    }
}
