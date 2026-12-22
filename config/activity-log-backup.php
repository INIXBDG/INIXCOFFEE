<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver Backup Activity Log
    |--------------------------------------------------------------------------
    | Pilihan:
    | - 'both'          : Backup ke Google Sheets sekaligus arsip .xlsx lokal (Hybrid)
    | - 'google_sheets' : Hanya Google Sheets API
    | - 'local_xlsx'    : Hanya file Excel .xlsx di storage server
    */
    'driver' => env('ACTIVITY_LOG_BACKUP_DRIVER', 'both'),

    /*
    |--------------------------------------------------------------------------
    | Retensi Bulan Penuh Sebelum Bulan Berjalan
    |--------------------------------------------------------------------------
    | Nilai 1 artinya bulan berjalan + 1 bulan penuh sebelumnya tetap disimpan di DB.
    | Contoh saat Desember: Desember & November tetap ada; Oktober, September, dst.
    | akan di-backup ke spreadsheet dan (khusus non-uptime) dihapus dari database.
    */
    'retention_months' => max(0, (int) env('ACTIVITY_LOG_RETENTION_MONTHS', 1)),

    /*
    |--------------------------------------------------------------------------
    | Ukuran Batch Query & Penghapusan
    |--------------------------------------------------------------------------
    */
    'read_chunk_size' => max(100, (int) env('ACTIVITY_LOG_BACKUP_READ_CHUNK', 1000)),
    'delete_chunk_size' => max(100, (int) env('ACTIVITY_LOG_BACKUP_DELETE_CHUNK', 2000)),

    /*
    |--------------------------------------------------------------------------
    | Arsip Cadangan Excel (.xlsx) Lokal
    |--------------------------------------------------------------------------
    */
    'local' => [
        'disk' => env('ACTIVITY_LOG_BACKUP_DISK', 'local'),
        'directory' => trim((string) env('ACTIVITY_LOG_BACKUP_DIR', 'backups/activity-logs'), '/'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Google Sheets API (Service Account)
    |--------------------------------------------------------------------------
    | Gunakan spreadsheet_id tetap (tab per bulan: Activity_YYYY-MM / Uptime_YYYY-MM),
    | atau kosongkan spreadsheet_id dan isi drive_folder_id untuk membuat file
    | spreadsheet baru per tahun secara otomatis di dalam folder Google Drive tersebut.
    */
    'google_sheets' => [
        'credentials_path' => env('ACTIVITY_LOG_GOOGLE_CREDENTIALS') ?: storage_path('app/google/credentials.json'),
        'spreadsheet_id' => trim((string) env('ACTIVITY_LOG_GOOGLE_SPREADSHEET_ID', '')),
        'drive_folder_id' => trim((string) env('ACTIVITY_LOG_GOOGLE_DRIVE_FOLDER_ID', '')),
        'spreadsheet_name_prefix' => (string) env('ACTIVITY_LOG_GOOGLE_SPREADSHEET_PREFIX', 'INIXCOFFEE Activity Log'),
        'batch_size' => max(100, (int) env('ACTIVITY_LOG_GOOGLE_SHEETS_BATCH_SIZE', 1000)),
        'activity_sheet_prefix' => (string) env('ACTIVITY_LOG_GOOGLE_ACTIVITY_PREFIX', 'Activity_'),
        'uptime_sheet_prefix' => (string) env('ACTIVITY_LOG_GOOGLE_UPTIME_PREFIX', 'Uptime_'),
        // Fail-safe: pada mode 'both', jika true maka data DB TIDAK dihapus bila Google Sheets gagal.
        'require_success_in_both_mode' => filter_var(
            env('ACTIVITY_LOG_REQUIRE_GOOGLE_SHEETS', true),
            FILTER_VALIDATE_BOOL
        ),
    ],
];
