<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Middleware\VerifyCsrfWhenStateful;
use App\Models\Aktivitas;
use App\Models\Contact;
use App\Models\Peluang;
use App\Models\Perusahaan;
use App\Models\Project;
use App\Models\ProjectAdministration;
use App\Models\ProjectTask;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Policies\ProjectTaskPolicy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SecurityPhaseTwoFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createUserWithRole(string $roleName, ?string $idSales = null, ?string $kodeKaryawan = null): User
    {
        $suffix = substr(md5(uniqid((string) mt_rand(), true)), 0, 8);
        $kode = $kodeKaryawan ?? ('K' . strtoupper(substr($suffix, 0, 6)));

        $karyawanId = DB::table('karyawans')->insertGetId([
            'nama_lengkap' => 'Phase2 Test ' . $roleName . ' ' . $suffix,
            'jabatan' => $roleName,
            'divisi' => 'Testing',
            'kode_karyawan' => $kode,
            'status_aktif' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $userId = DB::table('users')->insertGetId([
            'username' => 'p2_' . $suffix,
            'password' => Hash::make('SecretPass123!'),
            'jabatan' => $roleName,
            'status_akun' => '1',
            'karyawan_id' => $karyawanId,
            'id_sales' => $idSales,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::findOrFail($userId);
        $user->assignRole($roleName);
        $user->load('karyawan', 'roles', 'permissions');

        return $user;
    }

    private function asUser(User $user)
    {
        return $this->actingAs($user)->withSession(['last_activity' => time()]);
    }

    public function test_accounting_and_no_akun_enforce_spatie_rbac(): void
    {
        $driver = $this->createUserWithRole('Driver');
        $gm = $this->createUserWithRole('GM');
        $finance = $this->createUserWithRole('Finance & Accounting');

        // Driver ditolak di Jurnal Akuntansi & No Akun
        $this->asUser($driver)->get('/jurnalakuntansi')->assertStatus(403);
        $this->asUser($driver)->getJson('/jurnalakuntansi/data')->assertStatus(403);
        $this->asUser($driver)->postJson('/jurnalakuntansi/petty-cash', [])->assertStatus(403);
        $this->asUser($driver)->getJson('/no-akun/data')->assertStatus(403);
        $this->asUser($driver)->postJson('/no-akun', ['no' => '999999', 'nama_akun' => 'Blocked'])->assertStatus(403);

        // GM (punya View LaporanAnalisis Accounting) boleh read, tetapi ditolak write
        $this->asUser($gm)->getJson('/no-akun/data')->assertStatus(200);
        $this->asUser($gm)->postJson('/no-akun', ['no' => '999998', 'nama_akun' => 'GM Blocked'])->assertStatus(403);

        // Finance & Accounting boleh read & write
        $this->asUser($finance)->getJson('/no-akun/data')->assertStatus(200);
        $uniqueNo = '999' . random_int(100, 999);
        $this->asUser($finance)
            ->postJson('/no-akun', ['no' => $uniqueNo, 'nama_akun' => 'Akun Uji Fase 2'])
            ->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_invoice_rkm_enforces_spatie_rbac_across_read_and_write_methods(): void
    {
        $driver = $this->createUserWithRole('Driver');
        $gm = $this->createUserWithRole('GM');
        $finance = $this->createUserWithRole('Finance & Accounting');

        $this->asUser($driver)->get('/invoice')->assertStatus(403);
        $this->asUser($driver)->post('/invoice', [])->assertStatus(403);
        $this->asUser($driver)->post('/invoice-bulk', [])->assertStatus(403);

        // GM hanya punya View Invoice -> ditolak pada endpoint write (create/store/bulkStore)
        $this->asUser($gm)->post('/invoice', [])->assertStatus(403);
        $this->asUser($gm)->post('/invoice-bulk', [])->assertStatus(403);

        // Finance & Accounting punya Invoice RKM -> lolos middleware otorisasi (validasi 302/422, bukan 403)
        $response = $this->asUser($finance)->postJson('/invoice-bulk', []);
        $this->assertNotSame(403, $response->status());
    }

    public function test_dashboard_layout_and_schedule_logs_require_akses_development_and_safe_sorting(): void
    {
        $driver = $this->createUserWithRole('Driver');
        $programmer = $this->createUserWithRole('Programmer');

        // Driver ditolak di Setting Dashboard & Schedule Logs
        $this->asUser($driver)->get('/admin/layout-setting')->assertStatus(403);
        $this->asUser($driver)->postJson('/admin/layout-setting/update', [])->assertStatus(403);
        $this->asUser($driver)->postJson('/admin/layout-setting/reset', [])->assertStatus(403);
        $this->asUser($driver)->get('/schedule-logs')->assertStatus(403);
        $this->asUser($driver)->getJson('/schedule-logs/data')->assertStatus(403);
        $this->asUser($driver)->deleteJson('/schedule-logs/clear-all')->assertStatus(403);

        // Programmer (Akses Development) boleh akses dan arah sorting tidak valid tidak memicu 500
        $this->asUser($programmer)->get('/admin/layout-setting')->assertStatus(200);
        $this->asUser($programmer)
            ->getJson('/schedule-logs/data?draw=1&order[0][column]=0&order[0][dir]=INVALID_SQL_DIR')
            ->assertStatus(200)
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
    }

    public function test_crm_checklist_validates_field_whitelist_and_enforces_rbac(): void
    {
        $driver = $this->createUserWithRole('Driver');
        $admSales = $this->createUserWithRole('Adm Sales');

        $this->asUser($driver)
            ->postJson('/crm/checklist/update', [
                'rkm_id' => 1,
                'field' => 'PA',
                'value' => 1,
            ])
            ->assertStatus(403);

        // Field di luar whitelist (mis. id_rkm) wajib ditolak 422
        $this->asUser($admSales)
            ->postJson('/crm/checklist/update', [
                'rkm_id' => 1,
                'field' => 'id_rkm',
                'value' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('field');
    }

    public function test_crm_contact_pic_aktivitas_peluang_block_cross_sales_idor_and_invalid_sort(): void
    {
        $salesA = $this->createUserWithRole('Sales', 'SLS_A');
        $salesB = $this->createUserWithRole('Sales', 'SLS_B');
        $spvSales = $this->createUserWithRole('SPV Sales');

        $companyB = Perusahaan::create([
            'nama_perusahaan' => 'PT Milik Sales B ' . uniqid(),
            'sales_key' => 'SLS_B',
            'status' => 'Prospek',
        ]);

        $contactB = Contact::create([
            'id_perusahaan' => $companyB->id,
            'sales_key' => 'SLS_B',
            'nama' => 'PIC Sales B',
            'email' => 'picb_' . uniqid() . '@example.com',
            'cp' => '08123456789',
            'divisi' => 'IT',
            'status' => '1',
        ]);

        $aktivitasB = Aktivitas::create([
            'id_sales' => 'SLS_B',
            'id_contact' => $contactB->id,
            'aktivitas' => 'Call',
            'deskripsi' => 'Follow up rahasia Sales B',
            'waktu_aktivitas' => now(),
        ]);

        $peluangBId = DB::table('peluangs')->insertGetId([
            'id_contact' => $companyB->id,
            'id_sales' => 'SLS_B',
            'materi' => 1,
            'harga' => 1000000,
            'pax' => 2,
            'tahap' => 'biru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // ContactController IDOR: Sales A tidak boleh lihat detail, edit, atau hapus perusahaan milik Sales B
        $this->asUser($salesA)->get('/crm/contact/' . $companyB->id . '/detail')->assertStatus(403);
        $this->asUser($salesA)->put('/crm/contact/update/' . $companyB->id, [
            'nama_perusahaan' => 'Dibajak Sales A',
            'kategori_perusahaan' => 'Swasta',
            'email' => 'hijack@example.com',
            'status' => 'Prospek',
        ])->assertStatus(403);
        $this->asUser($salesA)->delete('/crm/contact/delete/' . $companyB->id)->assertStatus(403);

        // Sort direction invalid di Contact/PIC/Aktivitas tidak memicu 500
        $this->asUser($salesA)
            ->getJson('/crm/contact/data?draw=1&order[0][column]=0&order[0][dir]=DROP_TABLE')
            ->assertStatus(200);
        $this->asUser($salesA)
            ->getJson('/crm/index/pic?draw=1&order[0][column]=1&order[0][dir]=INVALID')
            ->assertStatus(200);
        $this->asUser($salesA)
            ->getJson('/crm/index/aktivitas?draw=1&order[0][column]=1&order[0][dir]=INVALID')
            ->assertStatus(200);

        // PicController IDOR: Sales A tidak boleh ubah atau hapus PIC milik Sales B
        $this->asUser($salesA)->put('/crm/update/pic', [
            'contact_id' => $contactB->id,
            'id_perusahaan' => $companyB->id,
            'nama' => 'PIC Dibajak',
        ])->assertStatus(403);
        $this->asUser($salesA)->delete('/crm/delete/pic/' . $contactB->id)->assertStatus(403);

        // AktivitasController IDOR: Sales A tidak boleh ubah, hapus, atau intip target/kontak Sales B
        $this->asUser($salesA)->putJson('/crm/aktivitas/update/' . $aktivitasB->id, [
            'aktivitas' => 'Call',
            'deskripsi' => 'Diubah Sales A',
            'waktu_aktivitas' => now()->toDateTimeString(),
        ])->assertStatus(403);
        $this->asUser($salesA)->deleteJson('/crm/aktivitas/delete/' . $aktivitasB->id)->assertStatus(403);
        $this->asUser($salesA)->getJson('/crm/target-aktivitas/SLS_B')->assertStatus(403);
        $this->asUser($salesA)->getJson('/crm/get-contacts-peserta/' . $companyB->id)->assertStatus(403);

        // PeluangController IDOR: Sales A tidak boleh akses/ubah/hapus peluang milik Sales B
        $this->asUser($salesA)->get('/crm/peluang/detail/' . $peluangBId)->assertStatus(403);
        $this->asUser($salesA)->put('/crm/peluang/delete/' . $peluangBId)->assertStatus(403);
        $this->asUser($salesA)->put('/crm/peluang/update/' . $peluangBId, ['tahap' => 'lost'])->assertStatus(403);

        // Pemilik asli (Sales B) dan SPV Sales tetap memiliki akses
        $this->asUser($salesB)->get('/crm/contact/' . $companyB->id . '/detail')->assertStatus(200);
        $this->asUser($spvSales)->get('/crm/contact/' . $companyB->id . '/detail')->assertStatus(200);
    }

    public function test_project_and_project_task_policies_are_fixed_and_enforced(): void
    {
        $driver = $this->createUserWithRole('Driver');
        $spvSales = $this->createUserWithRole('SPV Sales');
        $eduManager = $this->createUserWithRole('Education Manager');
        $koorItsm = $this->createUserWithRole('Koordinator ITSM');
        $programmerNonPm = $this->createUserWithRole('Programmer', null, 'PRG_OTHER');
        $pmUser = $this->createUserWithRole('Programmer', null, 'PM_OWNER');

        // Unit check langsung pada Policy (termasuk bug role casing SPV Sales & argumen ke-2 hasRole)
        $projectPolicy = new ProjectPolicy();
        $taskPolicy = new ProjectTaskPolicy();

        $this->assertTrue($projectPolicy->manageAdministration($spvSales));
        $this->assertFalse($projectPolicy->manageAdministration($driver));
        $this->assertTrue($taskPolicy->validateTask($eduManager));
        $this->assertTrue($taskPolicy->validateTask($koorItsm));
        $this->assertFalse($taskPolicy->validateTask($driver));

        $clientId = DB::table('perusahaans')->insertGetId([
            'nama_perusahaan' => 'PT Project Test ' . uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $project = Project::create([
            'name' => 'Project Uji Policy',
            'client_id' => $clientId,
            'phase' => 'teknis',
        ]);

        ProjectAdministration::create([
            'project_id' => $project->id,
            'current_stage' => 'kak',
            'pm_id' => 'PM_OWNER',
        ]);

        $task = ProjectTask::create([
            'project_id' => $project->id,
            'title' => 'Task Uji Policy',
            'status' => 'to_do',
            'assignee_id' => 'PM_OWNER',
        ]);

        // Driver ditolak di administrasi & kanban & handover
        $this->asUser($driver)->get('/projects/administrasi')->assertStatus(403);
        $this->asUser($driver)->deleteJson('/projects/administrasi/' . $project->id)->assertStatus(403);
        $this->asUser($driver)->deleteJson('/projects/kanban/tasks/' . $task->id)->assertStatus(403);
        $this->asUser($driver)->postJson('/projects/kanban/' . $project->id . '/assign-team', ['employee_ids' => []])->assertStatus(403);
        $this->asUser($driver)->getJson('/projects/kanban/tasks/' . $task->id . '/activities')->assertStatus(403);
        $this->asUser($driver)->postJson('/projects/handovers/' . $project->id . '/upload-bast', [])->assertStatus(403);

        // Programmer yang bukan PM & bukan assignee ditolak hapus task dan lihat aktivitas task orang lain
        $this->asUser($programmerNonPm)->deleteJson('/projects/kanban/tasks/' . $task->id)->assertStatus(403);
        $this->asUser($programmerNonPm)->getJson('/projects/kanban/tasks/' . $task->id . '/activities')->assertStatus(403);

        // PM asli diizinkan lihat aktivitas dan hapus task miliknya
        $this->asUser($pmUser)->getJson('/projects/kanban/tasks/' . $task->id . '/activities')->assertStatus(200);
        $this->asUser($pmUser)->deleteJson('/projects/kanban/tasks/' . $task->id)->assertStatus(200);
    }

    public function test_mutating_get_routes_are_converted_to_post_and_csrf_hardened(): void
    {
        $postOnlyRoutes = [
            'forum.logout' => '/forum/logout',
            'telegram.setwebhook' => '/api/telegram/setwebhook',
            'sinkronDataKelasAnalisis' => '/sinkronDataKelasAnalisis/2026/1/3',
            'sinkronData' => '/sinkronData',
            'outstanding.singkronDataOutstanding' => '/singkronDataOutstandingRKM',
        ];

        $programmer = $this->createUserWithRole('Programmer');

        foreach ($postOnlyRoutes as $routeName => $uri) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route [{$routeName}] harus terdaftar.");
            $this->assertContains('POST', $route->methods(), "Route [{$routeName}] wajib POST.");
            $this->assertNotContains('GET', $route->methods(), "Route [{$routeName}] tidak boleh GET.");

            $this->asUser($programmer)->get($uri)->assertStatus(405);
        }

        // VerifyCsrfToken tidak lagi mengecualikan /pusher/auth maupun wildcard telegram/*
        $csrfMiddleware = new class(app(), app('encrypter')) extends VerifyCsrfToken {
            public function getExceptList(): array
            {
                return $this->except;
            }
        };
        $this->assertNotContains('/pusher/auth', $csrfMiddleware->getExceptList());
        $this->assertNotContains('telegram/*', $csrfMiddleware->getExceptList());

        // Route stateful API (/api/create/ticket) wajib menyertakan VerifyCsrfWhenStateful
        $ticketApiRoute = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'api/create/ticket' && in_array('POST', $r->methods(), true));
        $this->assertNotNull($ticketApiRoute);
        $this->assertContains(VerifyCsrfWhenStateful::class, $ticketApiRoute->gatherMiddleware());

        // Simulasi langsung VerifyCsrfWhenStateful: request stateful web-session tanpa token CSRF wajib ditolak
        $strictCsrf = new class(app(), app('encrypter')) extends VerifyCsrfToken {
            protected function runningUnitTests()
            {
                return false;
            }
        };
        $statefulCsrfMiddleware = new VerifyCsrfWhenStateful($strictCsrf);

        Auth::guard('web')->login($programmer);
        $session = app('session.store');
        $session->start();

        $statefulRequest = Request::create('/api/create/ticket', 'POST', ['detail_kendala' => 'CSRF test']);
        $statefulRequest->setLaravelSession($session);

        $thrown = false;
        try {
            $statefulCsrfMiddleware->handle($statefulRequest, fn () => new Response('OK', 200));
        } catch (TokenMismatchException $e) {
            $thrown = true;
        } finally {
            Auth::guard('web')->logout();
        }
        $this->assertTrue($thrown, 'Stateful API POST tanpa token CSRF harus ditolak TokenMismatchException.');

        // Simulasi stateless Sanctum Bearer token valid: lolos VerifyCsrfWhenStateful tanpa CSRF token
        $plainTextToken = $programmer->createToken('p2-test-token')->plainTextToken;
        $bearerRequest = Request::create('/api/create/ticket', 'POST', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $plainTextToken,
        ]);
        $bearerResponse = $statefulCsrfMiddleware->handle($bearerRequest, fn () => new Response('OK', 200));
        $this->assertSame(200, $bearerResponse->getStatusCode());
    }
}
