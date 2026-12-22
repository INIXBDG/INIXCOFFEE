<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanActivityLog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'log:clean-activity
                            {--month= : Proses periode bulan tertentu (format YYYY-MM)}
                            {--dry-run : Simulasi tanpa menulis backup atau menghapus data}
                            {--force : Paksa proses ulang periode yang sudah di-backup atau dalam masa retensi}
                            {--driver= : Override driver backup (both|google_sheets|local_xlsx)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Alias aman menuju log:archive-activity (backup bulanan ke spreadsheet sebelum hapus data non-uptime)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->warn('Command log:clean-activity kini mendelegasikan secara aman ke log:archive-activity (backup-before-delete + retensi bulanan).');

        return $this->call('log:archive-activity', array_filter([
            '--month' => $this->option('month'),
            '--dry-run' => (bool) $this->option('dry-run'),
            '--force' => (bool) $this->option('force'),
            '--driver' => $this->option('driver'),
        ], static fn ($value) => $value !== null && $value !== false && $value !== ''));
    }
}
