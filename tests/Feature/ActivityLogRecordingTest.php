<?php

namespace Tests\Feature;

use App\Http\Middleware\LogActivity;
use App\Models\activityLog;
use App\Models\karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ActivityLogRecordingTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $username, string $jabatan = 'IT Support'): array
    {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => 'ITSM',
            'status_aktif' => '1',
            'cuti' => 10,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => $jabatan,
            'status_akun' => '1',
            'karyawan_id' => $emp->id,
            'password' => Hash::make('SecretPass123!'),
        ]);

        return [$user->fresh(), $emp->fresh()];
    }

    public function test_login_records_single_login_log_without_duplicate_create_and_sets_last_user_id(): void
    {
        [$user] = $this->createTestUser('actlog_login_user');

        $response = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
        ])->post('/login', [
            'username' => $user->username,
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);
        $this->assertEquals($user->id, session('last_user_id'));

        $logs = activityLog::where('user_id', (string) $user->id)->get();
        $this->assertCount(1, $logs, 'Login harus mencatat tepat 1 log tanpa duplikat status create.');
        $this->assertSame('login', $logs->first()->status);
        $this->assertSame('POST', $logs->first()->method);
        $this->assertNull($logs->first()->detail);
    }

    public function test_manual_logout_records_single_logout_log_and_clears_last_user_id(): void
    {
        [$user] = $this->createTestUser('actlog_logout_user');

        $response = $this->actingAs($user)
            ->withSession([
                'last_activity' => time(),
                'last_user_id' => $user->id,
            ])
            ->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();

        $logs = activityLog::where('user_id', (string) $user->id)->get();
        $this->assertCount(1, $logs);
        $this->assertSame('logout', $logs->first()->status);
        $this->assertSame('POST', $logs->first()->method);
    }

    public function test_session_timeout_records_exactly_one_logout_log(): void
    {
        [$user] = $this->createTestUser('actlog_timeout_user');

        $response = $this->actingAs($user)
            ->withSession([
                'last_activity' => time() - 3600,
                'last_user_id' => $user->id,
            ])
            ->get('/activity-log');

        $response->assertRedirect('/login');
        $this->assertGuest();

        $logs = activityLog::where('user_id', (string) $user->id)->get();
        $this->assertCount(1, $logs, 'SessionTimeout tidak boleh menghasilkan duplikat logout bersama Logout listener.');
        $this->assertSame('logout', $logs->first()->status);
        $this->assertSame('Session timeout', $logs->first()->detail);
    }

    public function test_detect_session_expired_records_logout_once_when_last_log_not_logout(): void
    {
        [$user] = $this->createTestUser('actlog_expired_user');

        activityLog::create([
            'user_id' => (string) $user->id,
            'status' => 'login',
            'url' => 'http://localhost/login',
            'method' => 'POST',
        ]);

        $response = $this->withSession([
            'last_user_id' => $user->id,
        ])->get('/login');

        $response->assertOk();

        $logoutLogs = activityLog::where('user_id', (string) $user->id)
            ->where('status', 'logout')
            ->get();

        $this->assertCount(1, $logoutLogs);
        $this->assertSame('Session expired', $logoutLogs->first()->detail);

        // Request berikutnya tidak boleh menambah logout duplikat
        $this->withSession(['last_user_id' => $user->id])->get('/login');
        $this->assertSame(
            1,
            activityLog::where('user_id', (string) $user->id)->where('status', 'logout')->count()
        );
    }

    public function test_authenticated_html_visit_is_logged_while_guest_and_polling_ajax_are_skipped(): void
    {
        [$user] = $this->createTestUser('actlog_visit_user');

        Route::middleware(['web', 'auth'])->group(function () {
            Route::get('/_test-activity/page', fn () => response('<html>ok</html>', 200));
            Route::get('/_test-activity/json', fn () => response()->json(['ok' => true]));
            Route::get('/audit/status', fn () => response()->json(['running' => false]));
        });

        // Guest tidak dicatat
        $this->get('/login')->assertOk();
        $this->assertSame(0, activityLog::where('user_id', (string) $user->id)->count());

        // HTML GET normal dicatat sebagai visit
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['User-Agent' => str_repeat('ChromeTestAgent/', 25)])
            ->get('/_test-activity/page')
            ->assertOk();

        // AJAX GET & JSON GET tidak dicatat
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/_test-activity/json')
            ->assertOk();

        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->getJson('/_test-activity/json')
            ->assertOk();

        // Polling/utility routes tidak dicatat
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->get('/audit/status')
            ->assertOk();

        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->get('/csrf-token')
            ->assertOk();

        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post('/session/keep-alive')
            ->assertOk();

        $logs = activityLog::where('user_id', (string) $user->id)->get();
        $this->assertCount(1, $logs, 'Hanya kunjungan HTML normal yang boleh tercatat.');
        $this->assertSame('visit', $logs->first()->status);
        $this->assertSame('GET', $logs->first()->method);
        $this->assertLessThanOrEqual(255, strlen((string) $logs->first()->user_agent));
        $this->assertNull($logs->first()->detail);
    }

    public function test_mutations_record_create_update_delete_with_sanitized_payload(): void
    {
        [$user] = $this->createTestUser('actlog_crud_user');

        Route::middleware(['web', 'auth'])->group(function () {
            Route::post('/_test-activity/items', fn () => response()->json(['created' => true], 201));
            Route::put('/_test-activity/items/{item}', fn () => response()->json(['updated' => true], 200));
            Route::delete('/_test-activity/items/{item}', fn () => response()->json(['deleted' => true], 200));
        });

        // POST -> create (password & base64 disanitasi)
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post('/_test-activity/items', [
                'nama' => 'Item Uji',
                'password' => 'rahasia-banget',
                'password_confirmation' => 'rahasia-banget',
                'api_token' => 'tok-123',
                'foto' => 'data:image/jpeg;base64,' . str_repeat('A', 2000),
            ])
            ->assertCreated();

        // PUT -> update
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->put('/_test-activity/items/77', [
                'nama' => 'Item Diubah',
            ])
            ->assertOk();

        // DELETE -> delete (route param non-id tetap terbaca)
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->delete('/_test-activity/items/77')
            ->assertOk();

        $logs = activityLog::where('user_id', (string) $user->id)->orderBy('id')->get();
        $this->assertCount(3, $logs);

        // Create check
        $this->assertSame('create', $logs[0]->status);
        $createDetail = json_decode((string) $logs[0]->detail, true);
        $this->assertSame('Item Uji', $createDetail['nama']);
        $this->assertSame('[REDACTED]', $createDetail['password']);
        $this->assertSame('[REDACTED]', $createDetail['password_confirmation']);
        $this->assertSame('[REDACTED]', $createDetail['api_token']);
        $this->assertSame('[omitted base64 data]', $createDetail['foto']);
        $this->assertArrayNotHasKey('_token', $createDetail);

        // Update check
        $this->assertSame('update', $logs[1]->status);
        $updateDetail = json_decode((string) $logs[1]->detail, true);
        $this->assertSame('Item Diubah', $updateDetail['nama']);

        // Delete check
        $this->assertSame('delete', $logs[2]->status);
        $this->assertSame('Deleted ID: 77', $logs[2]->detail);
    }

    public function test_absensi_routes_record_absen_status_only_on_success(): void
    {
        [$user] = $this->createTestUser('actlog_absen_user');
        Auth::login($user);

        // Hapus log login dari Auth::login di atas agar fokus ke middleware LogActivity
        activityLog::where('user_id', (string) $user->id)->delete();

        $middleware = app(LogActivity::class);

        $makeAbsensiRequest = function (string $routeName, string $uri, array $payload): Request {
            $req = Request::create($uri, 'POST', $payload);
            $route = new RoutingRoute(['POST'], ltrim($uri, '/'), ['as' => $routeName]);
            $route->bind($req);
            $req->setRouteResolver(fn () => $route);

            return $req;
        };

        // Gagal (HTTP 400) tidak boleh dicatat sebagai Absen Masuk
        $reqFail = $makeAbsensiRequest('absensi.masuk', '/absensi', ['keterangan' => 'Masuk']);
        $middleware->handle($reqFail, fn () => new Response('Error', 400));
        $this->assertSame(0, activityLog::where('user_id', (string) $user->id)->count());

        // Sukses (HTTP 200) dicatat sebagai Absen Masuk & foto base64 tidak memenuhi detail
        $reqIn = $makeAbsensiRequest('absensi.masuk', '/absensi', [
            'keterangan' => 'Masuk',
            'foto' => 'data:image/jpeg;base64,' . str_repeat('B', 5000),
        ]);
        $middleware->handle($reqIn, fn () => new Response('OK', 200));

        // Sukses (HTTP 200) dicatat sebagai Absen Keluar
        $reqOut = $makeAbsensiRequest('absensi.keluar', '/absensi/update', [
            'keterangan_pulang' => 'Normal',
        ]);
        $middleware->handle($reqOut, fn () => new Response('OK', 200));

        $logs = activityLog::where('user_id', (string) $user->id)->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('Absen Masuk', $logs[0]->status);
        $this->assertStringContainsString('[omitted base64 data]', (string) $logs[0]->detail);
        $this->assertSame('Absen Keluar', $logs[1]->status);
    }

    public function test_activity_log_page_renders_all_columns_and_handles_empty_visit_with_absen_rows(): void
    {
        [$user] = $this->createTestUser('actlog_view_user');

        activityLog::create([
            'user_id' => (string) $user->id,
            'status' => 'login',
            'url' => 'http://localhost/login',
            'method' => 'POST',
        ]);

        activityLog::create([
            'user_id' => (string) $user->id,
            'status' => 'Absen Masuk',
            'url' => 'http://localhost/absensi',
            'browser' => 'Chrome',
            'ip' => '127.0.0.1',
            'platform' => 'Linux',
            'method' => 'POST',
        ]);

        // Data uptime milik user ini tidak boleh bocor ke tab Visit Monitoring
        activityLog::create([
            'user_id' => (string) $user->id,
            'status' => '200',
            'url' => 'https://coffee.inixindobdg.co.id/',
            'is_up' => true,
            'response_time_ms' => 120,
            'checked_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->get('/activity-log');

        $response->assertOk();
        $response->assertSee('http://localhost/login');
        $response->assertSee('http://localhost/absensi');
        $response->assertSee('Absen Masuk');
        $response->assertDontSee('//cek');
        $response->assertDontSee('https://coffee.inixindobdg.co.id/');
    }

    public function test_clean_activity_log_command_delegates_safely_with_retention_and_invalidates_cache(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        config([
            'activity-log-backup.driver' => 'local_xlsx',
            'activity-log-backup.retention_months' => 1,
            'activity-log-backup.local.disk' => 'local',
        ]);

        [$user] = $this->createTestUser('actlog_clean_user');
        $oldDate = now('Asia/Jakarta')->startOfMonth()->subMonths(2)->addDays(5);
        $retainedDate = now('Asia/Jakarta')->startOfMonth()->subMonth()->addDays(5);

        $oldVisit = activityLog::create([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/home',
            'method' => 'GET',
        ]);
        \Illuminate\Support\Facades\DB::table('activity_logs')
            ->where('id', $oldVisit->id)
            ->update(['created_at' => $oldDate, 'updated_at' => $oldDate]);

        $retainedVisit = activityLog::create([
            'user_id' => (string) $user->id,
            'status' => 'visit',
            'url' => 'http://localhost/retained',
            'method' => 'GET',
        ]);
        \Illuminate\Support\Facades\DB::table('activity_logs')
            ->where('id', $retainedVisit->id)
            ->update(['created_at' => $retainedDate, 'updated_at' => $retainedDate]);

        $oldUptime = activityLog::create([
            'user_id' => (string) $user->id,
            'status' => '200',
            'url' => 'https://coffee.inixindobdg.co.id/',
            'is_up' => true,
            'checked_at' => $oldDate,
        ]);
        \Illuminate\Support\Facades\DB::table('activity_logs')
            ->where('id', $oldUptime->id)
            ->update(['created_at' => $oldDate, 'updated_at' => $oldDate]);

        Cache::put("activity_log_visit_{$user->id}", ['stale'], 3600);
        Cache::put("activity_log_auth_{$user->id}", ['stale'], 3600);
        Cache::put("activity_log_absen_{$user->id}", ['stale'], 3600);

        $exitCode = Artisan::call('log:clean-activity', ['--driver' => 'local_xlsx']);

        $this->assertSame(0, $exitCode);
        // Log lama non-uptime terhapus setelah di-backup
        $this->assertDatabaseMissing('activity_logs', ['id' => $oldVisit->id]);
        // Log bulan retensi (1 bulan lalu) tetap ada
        $this->assertDatabaseHas('activity_logs', ['id' => $retainedVisit->id]);
        // Log uptime TIDAK pernah dihapus
        $this->assertDatabaseHas('activity_logs', ['id' => $oldUptime->id]);
        // Cache user terdampak ter-invalidate
        $this->assertFalse(Cache::has("activity_log_visit_{$user->id}"));
        $this->assertFalse(Cache::has("activity_log_auth_{$user->id}"));
        $this->assertFalse(Cache::has("activity_log_absen_{$user->id}"));
    }
}
