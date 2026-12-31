<?php

namespace Tests\Feature;

use App\Http\Middleware\AlertCookieMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityPhaseThreeFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createUserWithRole(string $roleName): User
    {
        $suffix = substr(md5(uniqid((string) mt_rand(), true)), 0, 8);

        $karyawanId = DB::table('karyawans')->insertGetId([
            'nama_lengkap' => 'Phase3 Test ' . $roleName . ' ' . $suffix,
            'jabatan' => $roleName,
            'divisi' => 'Testing',
            'kode_karyawan' => 'P3' . strtoupper(substr($suffix, 0, 5)),
            'status_aktif' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('users')->insertGetId([
            'username' => 'p3_' . $suffix,
            'password' => Hash::make('OldSecret123!'),
            'jabatan' => $roleName,
            'status_akun' => '1',
            'karyawan_id' => $karyawanId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::findOrFail($userId);
        $user->assignRole($roleName);
        $user->load('karyawan', 'roles', 'permissions');

        return $user;
    }

    public function test_no_raw_json_encode_blade_expressions_remain_in_views(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $contents = File::get($file->getPathname());
            $this->assertDoesNotMatchRegularExpression(
                '/\{!!\s*json_encode\s*\(/i',
                $contents,
                'Penggunaan raw {!! json_encode(...) !!} masih ditemukan di: ' . $file->getRelativePathname()
            );
        }
    }

    public function test_dashboard_and_sla_js_escape_dynamic_dom_interpolations(): void
    {
        $dashboardJs = File::get(public_path('js/dashboard.js'));
        $slaJs = File::get(public_path('js/sla-management.js'));

        foreach (['dashboard.js' => $dashboardJs, 'sla-management.js' => $slaJs] as $name => $js) {
            $this->assertStringContainsString('escapeHtml', $js, "{$name} wajib memiliki helper escapeHtml.");
            $this->assertStringNotContainsString('${item.nama_programmer}', $js, "{$name} tidak boleh menyisipkan item.nama_programmer mentah.");
            $this->assertStringNotContainsString('${item.responder}', $js, "{$name} tidak boleh menyisipkan item.responder mentah.");
            $this->assertStringNotContainsString('${item.laporan', $js, "{$name} tidak boleh menyisipkan item.laporan mentah.");
        }

        // Pastikan seluruh layout utama memuat helper global escapeHtml
        $layouts = [
            'layouts/app.blade.php',
            'layouts/menus.blade.php',
            'layouts_crm/app.blade.php',
            'layouts_kpi/app.blade.php',
            'layouts_office/app.blade.php',
            'layout_HR/app.blade.php',
        ];
        foreach ($layouts as $layout) {
            $this->assertStringContainsString(
                "@include('partials.xss-helpers')",
                File::get(resource_path('views/' . $layout)),
                "Layout {$layout} wajib memuat partials.xss-helpers."
            );
        }
    }

    public function test_security_headers_include_csp_and_report_only_csp(): void
    {
        $middleware = new SecurityHeaders();
        $request = Request::create('/home', 'GET');

        $response = $middleware->handle($request, fn () => new Response('OK', 200));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $cspReportOnly = (string) $response->headers->get('Content-Security-Policy-Report-Only');

        $this->assertStringContainsString("base-uri 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("default-src 'self'", $cspReportOnly);
        $this->assertStringContainsString("connect-src 'self' wss://ws-ap1.pusher.com", $cspReportOnly);
    }

    public function test_alert_cookie_middleware_respects_https_secure_flag(): void
    {
        $middleware = new AlertCookieMiddleware();
        session()->flash('success', 'Data tersimpan');

        config(['session.secure' => false]);
        $httpReq = Request::create('http://localhost:8000/home', 'GET');
        $httpRes = $middleware->handle($httpReq, fn () => new LaravelResponse('OK', 200));
        $httpCookie = collect($httpRes->headers->getCookies())
            ->first(fn ($c) => $c->getName() === 'swal_success');
        $this->assertNotNull($httpCookie);
        $this->assertFalse($httpCookie->isSecure());
        $this->assertSame('lax', strtolower((string) $httpCookie->getSameSite()));

        session()->flash('success', 'Data tersimpan HTTPS');
        $httpsReq = Request::create('https://example.com/home', 'GET');
        $httpsRes = $middleware->handle($httpsReq, fn () => new LaravelResponse('OK', 200));
        $httpsCookie = collect($httpsRes->headers->getCookies())
            ->first(fn ($c) => $c->getName() === 'swal_success');
        $this->assertNotNull($httpsCookie);
        $this->assertTrue($httpsCookie->isSecure());
    }

    public function test_api_webpush_routes_use_valid_guard_and_require_authentication(): void
    {
        $route = Route::getRoutes()->getByName('api.webpush.vapid-key');
        $this->assertNotNull($route);
        $this->assertNotContains('auth:api', $route->gatherMiddleware());

        // Tanpa autentikasi: wajib 401 (bukan 500 "Auth guard [api] is not defined")
        $this->getJson('/api/webpush/vapid-key')->assertStatus(401);

        // Dengan user terautentikasi: lolos autentikasi (200 atau 500 bila vapid key kosong, bukan error guard)
        $user = $this->createUserWithRole('Programmer');
        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->getJson('/api/webpush/vapid-key');
        $this->assertNotSame(401, $response->status());
        $this->assertStringNotContainsString('Auth guard [api] is not defined', (string) $response->getContent());
    }

    public function test_password_update_revokes_tokens_and_invalidates_stale_sessions_while_change_user_works(): void
    {
        $user = $this->createUserWithRole('Programmer');
        $targetUser = $this->createUserWithRole('Driver');

        $oldHash = $user->getAuthPassword();
        $user->createToken('stale-mobile-token');
        $this->assertSame(1, $user->tokens()->count());

        // Ganti password akun sendiri
        $response = $this->actingAs($user)
            ->withSession([
                'last_activity' => time(),
                'password_hash_web_user_id' => $user->id,
                'password_hash_web' => $oldHash,
            ])
            ->put('/user/' . $user->hashids . '/password', [
                'expassword' => 'OldSecret123!',
                'password' => 'NewStrongPass987!',
                'password_confirmation' => 'NewStrongPass987!',
            ]);

        $response->assertRedirect(route('user.show', ['hashid' => $user->hashids]));

        $user->refresh();
        $this->assertTrue(Hash::check('NewStrongPass987!', $user->password));
        $this->assertSame(0, $user->tokens()->count(), 'Personal access token lama wajib dicabut saat ganti password.');

        // Simulasi perangkat lain yang masih membawa password_hash_web lama -> ditolak & diarahkan ke /login
        $this->actingAs($user)
            ->withSession([
                'last_activity' => time(),
                'password_hash_web_user_id' => $user->id,
                'password_hash_web' => $oldHash,
            ])
            ->get('/home')
            ->assertRedirect('/login');

        // Verifikasi admin change-user menyinkronkan password_hash_web sehingga tidak memicu logout palsu
        $this->actingAs($user)
            ->withSession([
                'last_activity' => time(),
                'password_hash_web_user_id' => $user->id,
                'password_hash_web' => $user->getAuthPassword(),
            ])
            ->postJson('/change-user', ['user_id' => $targetUser->id])
            ->assertStatus(200)
            ->assertSessionHas('password_hash_web_user_id', $targetUser->id)
            ->assertSessionHas('password_hash_web', $targetUser->getAuthPassword());
    }
}
