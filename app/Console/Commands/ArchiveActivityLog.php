<?php

namespace App\Console\Commands;

use App\Services\ActivityLogBackup\ActivityLogBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ArchiveActivityLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'log:archive-activity
                            {--month= : Proses periode bulan tertentu (format YYYY-MM)}
                            {--dry-run : Simulasi tanpa menulis backup atau menghapus data}
                            {--force : Paksa proses ulang periode yang sudah di-backup atau dalam masa retensi}
                            {--driver= : Override driver backup (both|google_sheets|local_xlsx)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Backup bulanan Activity Log & Uptime ke Spreadsheet, lalu hapus Activity Log non-uptime melewati retensi';

    public function handle(ActivityLogBackupService $backupService): int
    {
        $month = $this->option('month');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $driver = $this->option('driver');

        $this->info('Memulai arsip & retensi bulanan Activity Log...');

        try {
            $summary = $backupService->archive(
                onlyMonth: is_string($month) && $month !== '' ? $month : null,
                dryRun: $dryRun,
                force: $force,
                driverOverride: is_string($driver) && $driver !== '' ? $driver : null,
            );

            $this->line(sprintf(
                'Cutoff retensi: < %s | Driver: %s | Mode: %s',
                $summary['cutoff'],
                $summary['driver'],
                $summary['dry_run'] ? 'DRY-RUN' : 'LIVE'
            ));

            if (empty($summary['periods'])) {
                $message = "Tidak ada data activity log yang melewati cutoff ({$summary['cutoff']}).";
                $this->info($message);
                Log::info($message);

                return Command::SUCCESS;
            }

            $tableRows = [];
            foreach ($summary['periods'] as $item) {
                $period = $item['period'];
                foreach (['uptime', 'activity'] as $type) {
                    $detail = $item[$type] ?? [];
                    $target = implode(' | ', array_filter([
                        $detail['local_file_path'] ?? null,
                        !empty($detail['spreadsheet_id']) ? 'gsheet:' . $detail['spreadsheet_id'] : null,
                    ]));

                    $tableRows[] = [
                        $period,
                        $type,
                        (string) ($detail['status'] ?? '-'),
                        (string) ($detail['row_count'] ?? 0),
                        (string) ($detail['deleted_count'] ?? 0),
                        $target !== '' ? $target : ($detail['error'] ?? $detail['note'] ?? '-'),
                    ];
                }
            }

            $this->table(
                ['Periode', 'Tipe', 'Status', 'Baris Backup', 'Baris Dihapus', 'Target / Catatan'],
                $tableRows
            );

            if ($summary['has_failures']) {
                $errMessage = 'Proses log:archive-activity selesai dengan sebagian kegagalan. Data yang gagal backup TIDAK dihapus.';
                $this->error($errMessage);
                Log::error($errMessage, ['summary' => $summary]);

                return Command::FAILURE;
            }

            $okMessage = 'Proses log:archive-activity selesai dengan sukses.';
            $this->info($okMessage);
            Log::info($okMessage, ['periods' => array_column($summary['periods'], 'period')]);

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Command log:archive-activity gagal: ' . $e->getMessage());
            $this->error('Gagal: ' . $e->getMessage());

            return Command::FAILURE;
        }
    }
}
