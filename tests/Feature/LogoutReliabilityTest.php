<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\activityLog;
use App\Models\karyawan;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LogoutReliabilityTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestUser(string $username): User
    {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => 'IT Support',
            'divisi' => 'ITSM',
            'status_aktif' => '1',
            'cuti' => 10,
        ]);

        return User::create([
            'username' => $username,
            'jabatan' => 'IT Support',
            'status_akun' => '1',
            'karyawan_id' => $emp->id,
            'password' => Hash::make('SecretPass123!'),
        ])->fresh();
    }

    public function test_get_logout_redirects_cleanly_to_login_without_405_and_without_registering_get_route(): void
    {
        // Pastikan tidak ada route GET /logout baru agar tetap lolos audit DANGEROUS_GET
        $getLogoutRoute = collect(Route::getRoutes()->getRoutesByMethod()['GET'] ?? [])
            ->first(fn ($r) => trim($r->uri(), '/') === 'logout');
        $this->assertNull($getLogoutRoute, 'Tidak boleh mendaftarkan route GET /logout.');

        $response = $this->get('/logout');
        $response->assertRedirect(route('login'));
    }

    public function test_post_logout_after_idle_timeout_logs_out_cleanly_without_error_flash(): void
    {
        $user = $this->createTestUser('logout_idle_user');

        $response = $this->actingAs($user)
            ->withSession([
                'last_activity' => time() - 3600,
                'last_user_id' => $user->id,
            ])
            ->post('/logout');

        $response->assertRedirect('/');
        $response->assertSessionHasNoErrors();
        $this->assertGuest();

        $logs = activityLog::where('user_id', (string) $user->id)->get();
        $this->assertCount(1, $logs);
        $this->assertSame('logout', $logs->first()->status);
        $this->assertNull($logs->first()->detail);
    }

    public function test_csrf_refresh_json_request_after_idle_timeout_returns_401_without_flashing_error(): void
    {
        $user = $this->createTestUser('logout_csrf_idle');

        $response = $this->actingAs($user)
            ->withSession([
                'last_activity' => time() - 3600,
                'last_user_id' => $user->id,
            ])
            ->getJson('/csrf-token');

        $response->assertStatus(401);
        $this->assertGuest();
    }

    public function test_token_mismatch_on_logout_redirects_guest_cleanly_while_preserving_csrf_for_authenticated_users(): void
    {
        // VerifyCsrfToken tidak boleh mengecualikan /logout
        $csrfInspector = new class(app(), app('encrypter')) extends VerifyCsrfToken {
            public function getExceptList(): array
            {
                return $this->except;
            }
        };
        $this->assertNotContains('logout', $csrfInspector->getExceptList());
        $this->assertNotContains('/logout', $csrfInspector->getExceptList());

        /** @var ExceptionHandler $handler */
        $handler = app(ExceptionHandler::class);

        // 1. Ketika user sudah guest (sesi habis / tab lain logout / double-click ke-2), 419 di /logout redirect ke login
        Auth::guard('web')->logout();
        $guestReq = Request::create('/logout', 'POST');
        $guestRes = $handler->render($guestReq, new TokenMismatchException('CSRF token mismatch.'));
        $this->assertSame(302, $guestRes->getStatusCode());
        $this->assertSame(route('login'), $guestRes->headers->get('Location'));

        $guestJsonReq = Request::create('/logout', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']);
        $guestJsonRes = $handler->render($guestJsonReq, new TokenMismatchException('CSRF token mismatch.'));
        $this->assertSame(204, $guestJsonRes->getStatusCode());

        // 2. Ketika user MASIH login, request POST /logout tanpa token CSRF valid WAJIB tetap ditolak 419
        $user = $this->createTestUser('logout_csrf_guard');
        Auth::guard('web')->login($user);
        try {
            $authReq = Request::create('/logout', 'POST');
            $authRes = $handler->render($authReq, new TokenMismatchException('CSRF token mismatch.'));
            $this->assertSame(419, $authRes->getStatusCode());
            $this->assertTrue(Auth::guard('web')->check(), 'User tidak boleh ter-logout paksa oleh CSRF tanpa token valid.');
        } finally {
            Auth::guard('web')->logout();
        }
    }

    public function test_layouts_and_service_worker_use_safe_logout_contracts(): void
    {
        $layouts = [
            'resources/views/layouts/app.blade.php',
            'resources/views/layouts/menus.blade.php',
            'resources/views/layouts_office/navbar.blade.php',
            'resources/views/layouts_crm/navbar.blade.php',
            'resources/views/layouts_kpi/navbar.blade.php',
            'resources/views/layout_HR/navbar.blade.php',
            'resources/views/layout_HR/app.blade.php',
        ];

        foreach ($layouts as $relativePath) {
            $content = file_get_contents(base_path($relativePath));
            $this->assertIsString($content);
            $this->assertStringContainsString('form="logout-form"', $content, "{$relativePath} harus memakai button submit form=\"logout-form\".");
            $this->assertStringNotContainsString("href=\"{{ route('logout') }}\"", $content, "{$relativePath} tidak boleh memakai link GET ke route logout.");
        }

        $swContent = file_get_contents(public_path('service-worker.js'));
        $this->assertIsString($swContent);
        $this->assertStringContainsString("event.request.method !== 'GET'", $swContent);
        $this->assertStringContainsString("'/logout'", $swContent);
        $this->assertStringNotContainsString('navigationPreload.enable()', $swContent);
    }
}
