<?php

namespace Tests\Feature;

use App\Models\activityLog;
use App\Models\ActivityLogBackup;
use App\Models\ActivityLogMonthlyEngagement;
use App\Models\karyawan;
use App\Models\User;
use App\Services\ActivityLogBackup\ActivityLogBackupService;
use App\Services\ActivityLogBackup\ActivityLogSpreadsheetFormatter;
use App\Services\ActivityLogBackup\BackupWriteResult;
use App\Services\ActivityLogBackup\GoogleSheetsBackupWriter;
use App\Services\ActivityLogBackup\LocalExcelBackupWriter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Mockery;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

class ActivityLogBackupAndRetentionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'activity-log-backup.retention_months' => 1,
            'activity-log-backup.local.disk' => 'local',
            'activity-log-backup.local.directory' => 'backups/activity-logs',
            'activity-log-backup.read_chunk_size' => 100,
            'activity-log-backup.delete_chunk_size' => 100,
            'activity-log-backup.google_sheets.require_success_in_both_mode' => true,
        ]);
    }

    private function createTestUser(string $username, string $divisi = 'ITSM'): array
    {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => 'IT Support',
            'divisi' => $divisi,
            'status_aktif' => '1',
            'cuti' => 10,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => 'IT Support',
            'status_akun' => '1',
            'karyawan_id' => $emp->id,
            'password' => Hash::make('SecretPass123!'),
        ]);

        return [$user->fresh(), $emp->fresh()];
    }

    private function insertLog(array $attributes, string $createdAt): int
    {
        $defaults = [
            'user_id' => null,
            'status' => 'visit',
            'url' => 'http://localhost/home',
            'ip' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'platform' => 'Linux',
            'browser' => 'Chrome',
            'device' => 'WebKit',
            'method' => 'GET',
            'detail' => null,
            'is_up' => null,
            'response_time_ms' => null,
            'checked_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];

        return (int) DB::table('activity_logs')->insertGetId(array_merge($defaults, $attributes));
    }

    public function test_cutoff_retains_current_and_previous_month_while_archiving_older_months_and_preserving_uptime(): void
    {
        [$user] = $this->createTestUser('backup_ret_user');

        // Gunakan tahun uji 2024 agar terisolasi total dari data dev 2026
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        // September & Oktober 2024 -> harus di-backup & non-uptime dihapus
        $sepActivityId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/rkm?q==CMD|calc',
            'detail' => '=SUM(A1:A5)',
        ], '2024-09-15 10:00:00');

        $sepUptimeId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => '200',
            'url' => 'https://coffee.inixindobdg.co.id/',
            'is_up' => 1,
            'response_time_ms' => 145,
            'checked_at' => '2024-09-15 06:00:00',
            'detail' => 'Uptime OK (coffee)',
        ], '2024-09-15 06:00:00');

        $octActivityId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'create',
            'method' => 'POST',
            'url' => 'http://localhost/rkm',
            'detail' => '{"nama":"+formula"}',
        ], '2024-10-20 11:30:00');

        $octUptimeDownId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => '0',
            'url' => 'https://latte.inixindobdg.co.id/',
            'is_up' => 0,
            'response_time_ms' => 10000,
            'checked_at' => '2024-10-20 12:00:00',
            'detail' => 'Uptime DOWN (latte)',
        ], '2024-10-20 12:00:00');

        // November & Desember 2024 -> WAJIB tetap utuh di DB (masa retensi)
        $novActivityId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/november',
        ], '2024-11-10 09:00:00');

        $decActivityId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'login',
            'method' => 'POST',
            'url' => 'http://localhost/login',
        ], '2024-12-05 08:00:00');

        Cache::put("activity_log_visit_{$user->id}", ['cached'], 3600);

        $service = app(ActivityLogBackupService::class);
        $summary = $service->archive(
            onlyMonth: null,
            dryRun: false,
            force: false,
            driverOverride: 'local_xlsx',
            referenceDate: $refDate,
        );

        $this->assertFalse($summary['has_failures']);
        $this->assertSame('2024-11-01 00:00:00', $summary['cutoff']);

        // Non-uptime Sep & Okt sudah terhapus
        $this->assertDatabaseMissing('activity_logs', ['id' => $sepActivityId]);
        $this->assertDatabaseMissing('activity_logs', ['id' => $octActivityId]);

        // Uptime Sep & Okt TETAP ADA di DB (untuk KPI)
        $this->assertDatabaseHas('activity_logs', ['id' => $sepUptimeId]);
        $this->assertDatabaseHas('activity_logs', ['id' => $octUptimeDownId]);

        // Data Nov & Des TETAP ADA di DB
        $this->assertDatabaseHas('activity_logs', ['id' => $novActivityId]);
        $this->assertDatabaseHas('activity_logs', ['id' => $decActivityId]);

        // Cache user ter-invalidate
        $this->assertFalse(Cache::has("activity_log_visit_{$user->id}"));

        // Tracking backup tercatat rapi untuk uptime & activity
        $this->assertDatabaseHas('activity_log_backups', [
            'period' => '2024-09',
            'log_type' => ActivityLogBackup::TYPE_UPTIME,
            'status' => ActivityLogBackup::STATUS_COMPLETED,
            'deleted_count' => 0,
        ]);
        $this->assertDatabaseHas('activity_log_backups', [
            'period' => '2024-10',
            'log_type' => ActivityLogBackup::TYPE_ACTIVITY,
            'status' => ActivityLogBackup::STATUS_COMPLETED,
        ]);

        // Ringkasan engagement bulanan tersimpan untuk Sep & Okt
        $this->assertDatabaseHas('activity_log_monthly_engagements', [
            'period' => '2024-09',
            'year' => 2024,
            'month' => 9,
            'user_id' => $user->id,
            'activity_count' => 1,
        ]);
        $this->assertDatabaseHas('activity_log_monthly_engagements', [
            'period' => '2024-10',
            'year' => 2024,
            'month' => 10,
            'user_id' => $user->id,
            'activity_count' => 1,
        ]);

        // Verifikasi isi workbook Excel lokal 2024-09: punya 2 sheet (Uptime_2024-09 & Activity_2024-09) + formula tersanitasi
        $sepPath = 'backups/activity-logs/2024/activity-log-2024-09.xlsx';
        Storage::disk('local')->assertExists($sepPath);

        $workbook = IOFactory::load(Storage::disk('local')->path($sepPath));
        $this->assertTrue($workbook->sheetNameExists('Uptime_2024-09'));
        $this->assertTrue($workbook->sheetNameExists('Activity_2024-09'));

        $activitySheet = $workbook->getSheetByName('Activity_2024-09');
        $this->assertSame('ID', $activitySheet->getCell('A1')->getValue());
        $this->assertSame($sepActivityId, (int) $activitySheet->getCell('A2')->getValue());
        // Detail diawali '=' harus dinetralkan dengan prefix kutip tunggal (anti formula injection)
        $this->assertSame("'=SUM(A1:A5)", $activitySheet->getCell('O2')->getValue());

        $uptimeSheet = $workbook->getSheetByName('Uptime_2024-09');
        $this->assertSame($sepUptimeId, (int) $uptimeSheet->getCell('A2')->getValue());
        $this->assertSame('UP', $uptimeSheet->getCell('F2')->getValue());
        $this->assertSame(145, (int) $uptimeSheet->getCell('G2')->getValue());

        // Eksekusi ulang bulan yang sama tidak menduplikasi backup uptime
        $secondRun = $service->archive(
            onlyMonth: '2024-09',
            dryRun: false,
            force: false,
            driverOverride: 'local_xlsx',
            referenceDate: $refDate,
        );
        $this->assertSame('skipped_already_backed_up', $secondRun['periods'][0]['uptime']['status']);
        $this->assertSame('no_data', $secondRun['periods'][0]['activity']['status']);
    }

    public function test_hybrid_both_driver_fails_safe_and_does_not_delete_db_when_google_sheets_fails(): void
    {
        [$user] = $this->createTestUser('backup_failsafe_user');
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        $octId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/important',
        ], '2024-10-12 09:00:00');

        $failingGoogleWriter = Mockery::mock(GoogleSheetsBackupWriter::class);
        $failingGoogleWriter->shouldReceive('write')
            ->once()
            ->andThrow(new RuntimeException('Simulated Google Sheets 503 outage'));

        $service = new ActivityLogBackupService(
            app(LocalExcelBackupWriter::class),
            $failingGoogleWriter,
            app(ActivityLogSpreadsheetFormatter::class),
        );

        $summary = $service->archive(
            onlyMonth: '2024-10',
            dryRun: false,
            force: false,
            driverOverride: 'both',
            referenceDate: $refDate,
        );

        $this->assertTrue($summary['has_failures']);
        $this->assertSame(ActivityLogBackup::STATUS_FAILED, $summary['periods'][0]['activity']['status']);

        // FAIL-SAFE: Data DB WAJIB tetap ada karena backup Google Sheets gagal
        $this->assertDatabaseHas('activity_logs', ['id' => $octId]);
        $this->assertDatabaseHas('activity_log_backups', [
            'period' => '2024-10',
            'log_type' => ActivityLogBackup::TYPE_ACTIVITY,
            'status' => ActivityLogBackup::STATUS_FAILED,
            'deleted_count' => 0,
        ]);
    }

    public function test_hybrid_both_driver_writes_local_and_google_sheets_then_prunes_non_uptime(): void
    {
        [$user] = $this->createTestUser('backup_hybrid_ok_user');
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        $octActId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/hybrid-act',
        ], '2024-10-05 14:00:00');

        $octUpId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => '200',
            'url' => 'https://coffee.inixindobdg.co.id/',
            'is_up' => 1,
            'response_time_ms' => 98,
            'checked_at' => '2024-10-05 12:00:00',
        ], '2024-10-05 12:00:00');

        $googleWriter = Mockery::mock(GoogleSheetsBackupWriter::class);
        $googleWriter->shouldReceive('write')
            ->twice()
            ->andReturnUsing(function (string $period, string $logType, array $headers, callable $producer): BackupWriteResult {
                $count = 0;
                $produced = $producer(function (array $chunk) use (&$count): void {
                    $count += count($chunk);
                });

                $this->assertSame($produced, $count);

                return new BackupWriteResult(
                    driver: 'google_sheets',
                    rowsWritten: $count,
                    spreadsheetId: 'sheet-mock-2024',
                    sheetName: ($logType === ActivityLogBackup::TYPE_UPTIME ? 'Uptime_' : 'Activity_') . $period,
                );
            });

        $service = new ActivityLogBackupService(
            app(LocalExcelBackupWriter::class),
            $googleWriter,
            app(ActivityLogSpreadsheetFormatter::class),
        );

        $summary = $service->archive(
            onlyMonth: '2024-10',
            dryRun: false,
            force: false,
            driverOverride: 'both',
            referenceDate: $refDate,
        );

        $this->assertFalse($summary['has_failures']);
        $this->assertDatabaseMissing('activity_logs', ['id' => $octActId]);
        $this->assertDatabaseHas('activity_logs', ['id' => $octUpId]);
        Storage::disk('local')->assertExists('backups/activity-logs/2024/activity-log-2024-10.xlsx');

        $this->assertDatabaseHas('activity_log_backups', [
            'period' => '2024-10',
            'log_type' => ActivityLogBackup::TYPE_ACTIVITY,
            'status' => ActivityLogBackup::STATUS_COMPLETED,
            'spreadsheet_id' => 'sheet-mock-2024',
            'sheet_name' => 'Activity_2024-10',
            'local_file_path' => 'backups/activity-logs/2024/activity-log-2024-10.xlsx',
        ]);
        $this->assertDatabaseHas('activity_log_backups', [
            'period' => '2024-10',
            'log_type' => ActivityLogBackup::TYPE_UPTIME,
            'status' => ActivityLogBackup::STATUS_COMPLETED,
            'spreadsheet_id' => 'sheet-mock-2024',
            'sheet_name' => 'Uptime_2024-10',
            'deleted_count' => 0,
        ]);
    }

    public function test_dry_run_makes_no_writes_and_deletes_nothing(): void
    {
        [$user] = $this->createTestUser('backup_dryrun_user');
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        $octId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
        ], '2024-10-03 10:00:00');

        $service = app(ActivityLogBackupService::class);
        $summary = $service->archive(
            onlyMonth: '2024-10',
            dryRun: true,
            force: false,
            driverOverride: 'local_xlsx',
            referenceDate: $refDate,
        );

        $this->assertTrue($summary['dry_run']);
        $this->assertSame('dry_run', $summary['periods'][0]['activity']['status']);
        $this->assertSame(1, $summary['periods'][0]['activity']['would_delete_count']);
        $this->assertDatabaseHas('activity_logs', ['id' => $octId]);
        $this->assertDatabaseMissing('activity_log_backups', ['period' => '2024-10']);
        Storage::disk('local')->assertMissing('backups/activity-logs/2024/activity-log-2024-10.xlsx');
    }

    public function test_refuses_to_archive_retained_month_without_force(): void
    {
        $service = app(ActivityLogBackupService::class);
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        $this->expectException(InvalidArgumentException::class);
        $service->archive(
            onlyMonth: '2024-11',
            dryRun: false,
            force: false,
            driverOverride: 'local_xlsx',
            referenceDate: $refDate,
        );
    }

    public function test_hybrid_non_strict_fallback_archives_locally_when_google_sheets_unavailable(): void
    {
        config(['activity-log-backup.google_sheets.require_success_in_both_mode' => false]);

        [$user] = $this->createTestUser('backup_nonstrict_user');
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        $octId = $this->insertLog([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/local-fallback',
        ], '2024-10-18 10:00:00');

        $failingGoogleWriter = Mockery::mock(GoogleSheetsBackupWriter::class);
        $failingGoogleWriter->shouldReceive('write')
            ->once()
            ->andThrow(new RuntimeException('Credentials not configured yet'));

        $service = new ActivityLogBackupService(
            app(LocalExcelBackupWriter::class),
            $failingGoogleWriter,
            app(ActivityLogSpreadsheetFormatter::class),
        );

        $summary = $service->archive(
            onlyMonth: '2024-10',
            dryRun: false,
            force: false,
            driverOverride: 'both',
            referenceDate: $refDate,
        );

        $this->assertFalse($summary['has_failures']);
        $this->assertDatabaseMissing('activity_logs', ['id' => $octId]);
        Storage::disk('local')->assertExists('backups/activity-logs/2024/activity-log-2024-10.xlsx');
        $this->assertStringContainsString(
            'Google Sheets dilewati',
            (string) $summary['periods'][0]['activity']['warning']
        );
    }

    public function test_archived_monthly_engagement_merges_with_live_logs_without_double_counting(): void
    {
        [$userA] = $this->createTestUser('eng_user_a', 'ITSM');
        [$userB] = $this->createTestUser('eng_user_b', 'ITSM');
        $refDate = Carbon::create(2024, 12, 8, 2, 0, 0, 'Asia/Jakarta');

        // User A & B aktif di Okt 2024; User A juga punya log uptime di Okt 2024
        $this->insertLog(['user_id' => (string) $userA->id, 'status' => 'visit'], '2024-10-02 09:00:00');
        $this->insertLog(['user_id' => (string) $userB->id, 'status' => 'login'], '2024-10-03 09:00:00');
        $this->insertLog([
            'user_id' => (string) $userA->id,
            'status' => '200',
            'is_up' => 1,
            'checked_at' => '2024-10-04 06:00:00',
        ], '2024-10-04 06:00:00');

        // User A aktif di Nov 2024 (tetap live)
        $this->insertLog(['user_id' => (string) $userA->id, 'status' => 'visit'], '2024-11-05 09:00:00');

        app(ActivityLogBackupService::class)->archive(
            onlyMonth: '2024-10',
            dryRun: false,
            force: false,
            driverOverride: 'local_xlsx',
            referenceDate: $refDate,
        );

        $ids = collect([$userA->id, $userB->id]);
        $live = activityLog::whereYear('created_at', 2024)
            ->whereIn('user_id', $ids)
            ->selectRaw('MONTH(created_at) as bulan, user_id')
            ->distinct()
            ->get();
        $archived = ActivityLogMonthlyEngagement::where('year', 2024)
            ->whereIn('user_id', $ids)
            ->select('month as bulan', 'user_id')
            ->get();

        $merged = $live->concat($archived)
            ->groupBy('bulan')
            ->map(fn ($items) => $items->pluck('user_id')->map(fn ($id) => (string) $id)->unique()->count());

        // Okt = 2 user unik (User A tidak terhitung dobel meski punya live uptime + archived activity)
        $this->assertSame(2, $merged->get(10));
        // Nov = 1 user unik (live)
        $this->assertSame(1, $merged->get(11));
    }

    public function test_google_sheets_writer_builds_native_table_and_resize_requests(): void
    {
        $formatter = app(ActivityLogSpreadsheetFormatter::class);
        $writer = app(GoogleSheetsBackupWriter::class);

        $this->assertSame('Activity_2026_10', $writer->tableNameFor('Activity_2026-10'));
        $this->assertSame('Uptime_2026_10', $writer->tableNameFor('Uptime_2026-10'));
        $this->assertSame('Tbl_2026_10', $writer->tableNameFor('2026-10'));

        $activityHeaders = $formatter->headersFor(ActivityLogBackup::TYPE_ACTIVITY);
        $requests = $writer->buildTableBatchRequests(
            sheetId: 12345,
            sheetName: 'Activity_2026-10',
            logType: ActivityLogBackup::TYPE_ACTIVITY,
            headers: $activityHeaders,
            totalRows: 156,
        );

        // Request 0 = addTable, Request 1 = autoResizeDimensions, Request 2..4 = capped widths (URL, User Agent, Detail),
        // Request 5 = updateSheetProperties (freeze header baris 1, kolom 0)
        $this->assertCount(6, $requests);

        $table = $requests[0]->getAddTable()->getTable();
        $this->assertSame('Activity_2026_10', $table->getName());
        $this->assertSame(12345, $table->getRange()->getSheetId());
        $this->assertSame(0, $table->getRange()->getStartRowIndex());
        $this->assertSame(156, $table->getRange()->getEndRowIndex());
        $this->assertSame(0, $table->getRange()->getStartColumnIndex());
        $this->assertSame(count($activityHeaders), $table->getRange()->getEndColumnIndex());

        $cols = $table->getColumnProperties();
        $this->assertSame('DOUBLE', $cols[0]->getColumnType()); // ID
        $this->assertSame('TEXT', $cols[1]->getColumnType());   // Waktu

        $freezeReq = $requests[5]->getUpdateSheetProperties();
        $this->assertNotNull($freezeReq);
        $this->assertSame('gridProperties.frozenRowCount,gridProperties.frozenColumnCount', $freezeReq->getFields());
        $this->assertSame(12345, $freezeReq->getProperties()->getSheetId());
        $this->assertSame(1, $freezeReq->getProperties()->getGridProperties()->getFrozenRowCount());
        $this->assertSame(0, $freezeReq->getProperties()->getGridProperties()->getFrozenColumnCount());

        $unfreezeReq = $writer->buildFreezeHeaderRequest(12345, -5, -2)->getUpdateSheetProperties();
        $this->assertSame(0, $unfreezeReq->getProperties()->getGridProperties()->getFrozenRowCount());
        $this->assertSame(0, $unfreezeReq->getProperties()->getGridProperties()->getFrozenColumnCount());

        $uptimeHeaders = $formatter->headersFor(ActivityLogBackup::TYPE_UPTIME);
        $uptimeReqs = $writer->buildTableBatchRequests(
            sheetId: 67890,
            sheetName: 'Uptime_2026-10',
            logType: ActivityLogBackup::TYPE_UPTIME,
            headers: $uptimeHeaders,
            totalRows: 50,
        );
        $uptimeCols = $uptimeReqs[0]->getAddTable()->getTable()->getColumnProperties();
        $this->assertSame('DOUBLE', $uptimeCols[0]->getColumnType()); // ID
        $this->assertSame('DOUBLE', $uptimeCols[6]->getColumnType()); // Response Time (ms)

        $uptimeFreezeReq = end($uptimeReqs)->getUpdateSheetProperties();
        $this->assertNotNull($uptimeFreezeReq);
        $this->assertSame(67890, $uptimeFreezeReq->getProperties()->getSheetId());
        $this->assertSame(1, $uptimeFreezeReq->getProperties()->getGridProperties()->getFrozenRowCount());
        $this->assertSame(0, $uptimeFreezeReq->getProperties()->getGridProperties()->getFrozenColumnCount());
    }

    public function test_artisan_command_archive_activity_dry_run_succeeds(): void
    {
        $exitCode = Artisan::call('log:archive-activity', ['--dry-run' => true]);

        $this->assertSame(0, $exitCode);
    }
}
