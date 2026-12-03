<?php

namespace Tests\Feature;

use App\Models\expenseHub;
use App\Models\karyawan;
use App\Models\Pelatihan;
use App\Models\pengajuancuti;
use App\Models\Sertifikasi;
use App\Models\SuratPerjalanan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
use Vinkla\Hashids\Facades\Hashids;

class SecurityPhaseOneFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createEmployeeUser(
        string $username,
        string $jabatan = 'Office Boy',
        string $statusAkun = '1',
        ?string $roleName = null,
        array $permissions = []
    ): array {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr($username, 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => 'Office',
            'status_aktif' => $statusAkun,
            'gaji' => 12345678,
            'nik' => '3273010101010001',
            'NPWP' => '01.234.567.8-901.000',
            'rekening_maybank' => '1112223334',
            'KTP' => 'ktp_secret.pdf',
            'cuti' => 10,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => $jabatan,
            'status_akun' => $statusAkun,
            'karyawan_id' => $emp->id,
            'password' => Hash::make('SecretPass123!'),
        ]);

        if ($roleName !== null) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user->assignRole($role);
        }

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $user->givePermissionTo($perm);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [$user->fresh(), $emp->fresh()];
    }

    private function asUser(User $user): self
    {
        return $this->actingAs($user)->withSession(['last_activity' => time()]);
    }

    public function test_cleaning_database_requires_post_and_dev_permission(): void
    {
        $route = Route::getRoutes()->getByName('kpi.cleaningDatabase');
        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertNotContains('GET', $route->methods());
        $this->assertContains('permission:Akses Development', $route->gatherMiddleware());

        [$regularUser] = $this->createEmployeeUser('sec_clean_reg');

        $this->asUser($regularUser)
            ->get('/kpi-data/cleaning-database')
            ->assertStatus(405);

        $this->asUser($regularUser)
            ->post('/kpi-data/cleaning-database')
            ->assertForbidden();
    }

    public function test_inactive_account_cannot_login_or_continue_active_session(): void
    {
        [$inactiveUser] = $this->createEmployeeUser('sec_inactive_u', 'Sales', '0');

        // Login harus ditolak karena status_akun !== '1'
        $response = $this->post('/login', [
            'username' => 'sec_inactive_u',
            'password' => 'SecretPass123!',
        ]);
        $response->assertSessionHasErrors();
        $this->assertGuest();

        // Sesi yang sudah terlanjur aktif juga harus langsung di-logout oleh EnsureAccountIsActive
        $this->asUser($inactiveUser)
            ->getJson('/home')
            ->assertStatus(401);
        $this->assertGuest();
    }

    public function test_komisi_and_approval_pendapatan_unlock_blocks_login_bypass_and_enforces_spatie_and_throttle(): void
    {
        foreach ([
            'komisiSales.unlock',
            'komisiSales.setup-lock',
            'komisiSales.change-lock-password',
            'approvalPendapatan.unlock',
            'approvalPendapatan.setup-lock',
            'approvalPendapatan.change-lock-password',
            'HR.master_karyawan.unlock',
        ] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Route [$routeName] harus ada.");
            $this->assertContains('throttle:5,1', $route->gatherMiddleware(), "Route [$routeName] wajib memiliki throttle:5,1.");
        }

        // User biasa tanpa permission View ApprovalPendapatan ditolak 403
        [$regularUser] = $this->createEmployeeUser('sec_lock_reg');
        $this->asUser($regularUser)
            ->postJson(route('komisiSales.unlock'), ['type' => 'login', 'password' => 'SecretPass123!'])
            ->assertForbidden();

        $this->asUser($regularUser)
            ->postJson(route('approvalPendapatan.unlock'), ['type' => 'login', 'password' => 'SecretPass123!'])
            ->assertForbidden();

        // User GM yang hanya punya View ApprovalPendapatan (tanpa Update ApprovalPendapatan / role Finance & Accounting)
        // tetap tidak boleh bypass menggunakan type=login dengan password login sendiri
        [$gmViewOnly] = $this->createEmployeeUser('sec_lock_gm', 'GM', '1', 'GM', ['View ApprovalPendapatan']);

        $this->asUser($gmViewOnly)
            ->postJson(route('komisiSales.unlock'), ['type' => 'login', 'password' => 'SecretPass123!'])
            ->assertForbidden();

        $this->asUser($gmViewOnly)
            ->postJson(route('approvalPendapatan.unlock'), ['type' => 'login', 'password' => 'SecretPass123!'])
            ->assertForbidden();
    }

    public function test_hr_payroll_bonus_thr_income_statement_and_jabatan_enforce_spatie_permissions(): void
    {
        [$regularUser] = $this->createEmployeeUser('sec_hr_reg');

        $protectedGetEndpoints = [
            '/HR-dashboard/data',
            '/HR-dashboard/payroll/dashboard',
            '/HR-dashboard/bonus-tahunan/data',
            '/HR-dashboard/thr/periods',
            '/HR-dashboard/employee/data',
            '/HR-dashboard/hire/data',
            '/HR-dashboard/master-data-karyawan/data',
            '/HR-dashboard/legalitas/data',
            '/HR-dashboard/data-password/data',
            '/income-statement',
            '/jabatan',
        ];

        foreach ($protectedGetEndpoints as $uri) {
            $this->asUser($regularUser)
                ->getJson($uri)
                ->assertForbidden();
        }

        $this->asUser($regularUser)
            ->postJson('/HR-dashboard/unlock', ['password' => 'anything'])
            ->assertForbidden();

        $this->asUser($regularUser)
            ->postJson('/jabatan', ['nama_jabatan' => 'FakeRole'])
            ->assertForbidden();

        // HR user yang mencoba reset master vault tanpa account_password valid harus ditolak 422
        [$hrUser] = $this->createEmployeeUser('sec_hr_lupa', 'HRD', '1', 'HRD', ['View HR']);
        $this->asUser($hrUser)
            ->postJson(route('HR.lupa'), [
                'account_password' => 'WrongAccountPass!',
                'npwp' => '123',
                'nib' => '456',
                'tgl_akta' => '2020-01-01',
                'direktur' => 'Direktur Test',
                'alasan' => 'Alasan pemulihan uji coba keamanan',
                'konfirmasi' => '1',
                'password' => 'NewMaster123!',
                'password_confirmation' => 'NewMaster123!',
            ])
            ->assertStatus(422);
    }

    public function test_karyawan_model_hides_sensitive_pii_and_user_list_endpoints_enforce_spatie(): void
    {
        [$regularUser, $emp] = $this->createEmployeeUser('sec_pii_reg');

        $serialized = $emp->toArray();
        foreach (['gaji', 'tunjangan_jabatan', 'nik', 'NPWP', 'rekening_maybank', 'rekening_bca', 'KTP', 'KK', 'skema_gaji'] as $hiddenField) {
            $this->assertArrayNotHasKey($hiddenField, $serialized, "Field sensitif [$hiddenField] tidak boleh terserialisasi.");
        }

        // User tanpa permission View DataKaryawan ditolak
        $this->asUser($regularUser)->getJson('/datas')->assertForbidden();
        $this->asUser($regularUser)->getJson('/get-users')->assertForbidden();
        $this->asUser($regularUser)->getJson('/api/getUserall')->assertForbidden();

        // User dengan permission View DataKaryawan tetap mendapat data non-sensitif
        [$hrViewer] = $this->createEmployeeUser('sec_pii_hr', 'HRD', '1', 'HRD', ['View DataKaryawan']);
        $res = $this->asUser($hrViewer)->getJson('/datas')->assertOk();
        $first = collect($res->json())->firstWhere('username', 'sec_pii_reg');
        $this->assertNotNull($first);
        $this->assertArrayHasKey('nama_lengkap', $first['karyawan']);
        $this->assertArrayNotHasKey('gaji', $first['karyawan']);
        $this->assertArrayNotHasKey('nik', $first['karyawan']);
        $this->assertArrayNotHasKey('KTP', $first['karyawan']);
    }

    public function test_tunjangan_blocks_idor_and_unauthorized_approval(): void
    {
        [$userA, $empA] = $this->createEmployeeUser('sec_tunj_a');
        [, $empB] = $this->createEmployeeUser('sec_tunj_b');

        // Pemilik boleh akses data tunjangan dirinya sendiri
        $this->asUser($userA)
            ->getJson("/getTunjanganSaya/{$empA->id}/6/2026")
            ->assertOk();

        // IDOR ke karyawan lain ditolak 403
        $this->asUser($userA)
            ->getJson("/getTunjanganSaya/{$empB->id}/6/2026")
            ->assertForbidden();

        $this->asUser($userA)
            ->getJson("/getDataBPJS/{$empB->id}")
            ->assertForbidden();

        $this->asUser($userA)
            ->get("/generate-tunjangan-pdf/{$empB->id}/6/2026")
            ->assertForbidden();

        // Self-approval / bulk approval oleh user biasa ditolak 403
        $this->asUser($userA)
            ->postJson('/approveTunjangan', [
                'id_karyawan' => $empA->id,
                'bulan' => 5,
                'tahun' => 2026,
                'type' => 'all',
            ])
            ->assertForbidden();

        $this->asUser($userA)
            ->postJson('/bulkApproveTunjangan', ['bulan' => 5, 'tahun' => 2026])
            ->assertForbidden();
    }

    public function test_approval_forgery_blocked_for_netsales_spj_expensehub_and_instructor_mass_assignment(): void
    {
        [$userA, $empA] = $this->createEmployeeUser('sec_apv_a', 'Sales');
        [, $empB] = $this->createEmployeeUser('sec_apv_b', 'Sales');

        // 1. Payment Advance / NetSales approval forgery ditolak
        $this->asUser($userA)
            ->postJson(route('netsales.approved'), ['id_rkm' => 1])
            ->assertForbidden();

        // 2. SPJ self-approval, Direksi forgery, rate update, dan delete milik orang lain ditolak
        $spjA = SuratPerjalanan::create([
            'id_karyawan' => $empA->id,
            'tipe' => 'Domestik',
            'tujuan' => 'Jakarta',
            'tanggal_berangkat' => '2026-12-01',
            'tanggal_pulang' => '2026-12-02',
            'durasi' => '2',
            'approval_manager' => '0',
            'approval_hrd' => '0',
            'approval_gm' => '0',
            'approval_direksi' => '0',
        ]);

        $spjB = SuratPerjalanan::create([
            'id_karyawan' => $empB->id,
            'tipe' => 'Domestik',
            'tujuan' => 'Surabaya',
            'tanggal_berangkat' => '2026-12-01',
            'tanggal_pulang' => '2026-12-02',
            'durasi' => '2',
            'approval_manager' => '0',
            'approval_hrd' => '0',
            'approval_gm' => '0',
            'approval_direksi' => '0',
        ]);

        $this->asUser($userA)
            ->put(route('suratperjalanan.approval', $spjA->id), ['approval_manager' => '1'])
            ->assertForbidden();

        $this->asUser($userA)
            ->put(route('suratperjalanan.approve.direksi', ['id' => $spjA->id, 'status' => '1']))
            ->assertForbidden();

        $this->asUser($userA)
            ->put(route('suratperjalanan.update', $spjA->id), [
                'id_karyawan' => (string) $empA->id,
                'approval_hrd' => '1',
                'durasi' => '2',
                'total' => 9999999,
            ])
            ->assertForbidden();

        $this->asUser($userA)
            ->delete(route('suratperjalanan.destroy', $spjB->id))
            ->assertForbidden();

        // 3. ExpenseHub approval forgery, IDOR, dan upload file berbahaya (.php) ditolak
        $expOwn = expenseHub::create([
            'id_karyawan' => $empA->id,
            'tipe' => 'Reimburst',
            'status' => 0,
            'id_rkm' => '1',
        ]);
        $expOther = expenseHub::create([
            'id_karyawan' => $empB->id,
            'tipe' => 'Reimburst',
            'status' => 0,
            'id_rkm' => '1',
        ]);

        $this->asUser($userA)
            ->put(route('expensehub.approved'), [
                'id_expense' => $expOwn->id,
                'status_input' => '1',
            ])
            ->assertForbidden();

        $this->asUser($userA)
            ->put(route('expensehub.updateInvoice', $expOther->id), [
                'invoice' => UploadedFile::fake()->create('valid.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->asUser($userA)
            ->put(route('expensehub.updateInvoice', $expOwn->id), [
                'invoice' => UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php'),
            ])
            ->assertSessionHasErrors('invoice');

        // 4. InstructorDevelopment mass assignment tidak bisa mengubah status_approval menjadi approved
        $pelatihan = Pelatihan::create([
            'user_id' => $userA->id,
            'nama_pelatihan' => 'Laravel Security',
            'vendor' => 'Vendor A',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'harga' => 1000000,
            'status_approval' => 'pending',
        ]);

        $this->asUser($userA)
            ->put(route('pelatihan.update', $pelatihan->id), [
                'nama_pelatihan' => 'Laravel Security Updated',
                'vendor' => 'Vendor A',
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-02',
                'harga' => 1000000,
                'status_approval' => 'approved',
                'approved_by' => 999,
            ]);

        $this->assertSame('pending', $pelatihan->fresh()->status_approval);
        $this->assertNull($pelatihan->fresh()->approved_by);

        $sertifikasi = Sertifikasi::create([
            'user_id' => $userA->id,
            'nama_sertifikat' => 'AWS Security',
            'vendor' => 'AWS',
            'tanggal_ujian' => '2026-12-05',
            'harga' => 2000000,
            'status_approval' => 'pending',
        ]);

        $this->asUser($userA)
            ->put(route('sertifikasi.update', $sertifikasi->id), [
                'nama_sertifikat' => 'AWS Security Updated',
                'vendor' => 'AWS',
                'tanggal_ujian' => '2026-12-05',
                'harga' => 2000000,
                'status_approval' => 'approved',
                'approved_by' => 999,
            ]);

        $this->assertSame('pending', $sertifikasi->fresh()->status_approval);
        $this->assertNull($sertifikasi->fresh()->approved_by);
    }

    public function test_karyawan_self_update_cannot_forge_resign_and_cuti_blocks_idor(): void
    {
        [$userA, $empA] = $this->createEmployeeUser('sec_self_a', 'Sales');
        [, $empB] = $this->createEmployeeUser('sec_self_b', 'Sales');

        $this->asUser($userA)
            ->put(route('karyawan.update', Hashids::encode($empA->id)), [
                'nama_lengkap' => 'Test sec_self_a',
                'status_aktif' => '0',
                'is_resign' => true,
                'alasan_resign' => 'Injected resign reason',
            ]);

        $empA->refresh();
        $this->assertNull($empA->resigned_at);
        $this->assertNull($empA->alasan_resign);

        $cutiB = pengajuancuti::create([
            'id_karyawan' => $empB->id,
            'tipe' => 'Cuti',
            'tanggal_awal' => '2026-12-10',
            'tanggal_akhir' => '2026-12-11',
            'durasi' => 2,
            'alasan' => 'Liburan',
            'approval_manager' => '0',
        ]);

        $this->asUser($userA)
            ->put(route('pengajuancuti.update', $cutiB->id), [
                'jenis_update' => 'edit_data',
                'tipe' => 'Sakit',
                'tanggal_awal' => '2026-12-10',
                'tanggal_akhir' => '2026-12-11',
                'durasi' => 2,
                'alasan' => 'Diubah orang lain',
            ])
            ->assertForbidden();

        $this->asUser($userA)
            ->delete(route('pengajuancuti.destroy', $cutiB->id))
            ->assertForbidden();
    }
}
