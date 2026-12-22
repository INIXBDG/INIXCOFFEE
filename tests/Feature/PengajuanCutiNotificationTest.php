<?php

namespace Tests\Feature;

use App\Models\karyawan;
use App\Models\pengajuancuti;
use App\Models\User;
use App\Notifications\ApprovalCutiNotification;
use App\Notifications\CutiExchangeNotification;
use App\Notifications\PengajuanCutiNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PengajuanCutiNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createKaryawanUser(
        string $username,
        string $jabatan,
        string $divisi,
        string $statusAkun = '1',
        ?string $roleName = null,
        ?string $kode = null
    ): array {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => $kode ?? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => $divisi,
            'status_aktif' => $statusAkun,
            'awal_kontrak' => now()->subYear()->toDateString(),
            'cuti' => 12,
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
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return [$user->fresh(), $emp->fresh()];
    }

    private function submitCuti(User $actor, karyawan $emp, karyawan $backup): void
    {
        $response = $this->actingAs($actor)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuancuti.store'), [
                'id_karyawan' => (string) $emp->id,
                'backup_karyawan1' => $backup->kode_karyawan,
                'backup_karyawan2' => '-',
                'tipe' => 'Cuti',
                'tanggal_awal' => now()->addDays(3)->toDateString(),
                'tanggal_akhir' => now()->addDays(3)->toDateString(),
                'durasi' => 1,
                'cuti' => 12,
                'kontak' => '081234567890',
                'alasan' => 'Keperluan keluarga',
            ]);

        $response->assertRedirect(route('pengajuancuti.index'));
        $response->assertSessionHas('success');
    }

    public function test_programmer_and_itsm_cuti_notifies_koordinator_itsm_and_backup(): void
    {
        Notification::fake();

        [$programmer, $progEmp] = $this->createKaryawanUser('cuti_prog_1', 'Programmer', 'IT Service Management', '1', 'Programmer', 'CPG1');
        [$backupUser, $backupEmp] = $this->createKaryawanUser('cuti_bkp_1', 'Programmer', 'IT Service Management', '1', 'Programmer', 'CBK1');
        [$koorItsm] = $this->createKaryawanUser('cuti_kitsm_1', 'Koordinator ITSM', 'IT Service Management', '1', 'Koordinator ITSM', 'CKI1');

        $this->submitCuti($programmer, $progEmp, $backupEmp);

        Notification::assertSentTo($koorItsm, PengajuanCutiNotification::class, function ($notif) use ($koorItsm, $progEmp) {
            $payload = $notif->toArray($koorItsm);
            return $payload['message']['tipe'] === 'Mengajukan Cuti'
                && $payload['message']['nama_lengkap'] === $progEmp->nama_lengkap
                && $payload['path'] === '/pengajuancuti';
        });

        Notification::assertSentTo($backupUser, CutiExchangeNotification::class);
    }

    public function test_each_division_and_manager_routes_cuti_notification_to_proper_active_approver(): void
    {
        [$koorItsm, $koorItsmEmp] = $this->createKaryawanUser('cuti_m_itsm', 'Koordinator ITSM', 'IT Service Management', '1', 'Koordinator ITSM', 'CMI1');
        [$eduMan] = $this->createKaryawanUser('cuti_m_edu', 'Education Manager', 'Education', '1', 'Education Manager', 'CME1');
        [$spvSales] = $this->createKaryawanUser('cuti_m_spv', 'SPV Sales', 'Sales & Marketing', '1', 'SPV Sales', 'CMS1');
        [$gmUser, $gmEmp] = $this->createKaryawanUser('cuti_m_gm', 'GM', 'Sales & Marketing', '1', 'GM', 'CMG1');
        [$dirutUser] = $this->createKaryawanUser('cuti_m_dir', 'Direktur Utama', 'Direksi', '1', 'Direktur Utama', 'CMD1');
        [$inactiveKoorOff] = $this->createKaryawanUser('cuti_m_koff0', 'Koordinator Office', 'Office', '0', 'Koordinator Office', 'CMK0');

        [, $backupEmp] = $this->createKaryawanUser('cuti_bkp_all', 'Sales', 'Sales & Marketing', '1', 'Sales', 'CBKA');

        // 1. Education -> Education Manager
        Notification::fake();
        [$instr, $instrEmp] = $this->createKaryawanUser('cuti_edu_1', 'Instruktur', 'Education', '1', 'Instruktur', 'CED1');
        $this->submitCuti($instr, $instrEmp, $backupEmp);
        Notification::assertSentTo($eduMan, PengajuanCutiNotification::class);

        // 2. Sales & Marketing -> SPV Sales
        Notification::fake();
        [$sales, $salesEmp] = $this->createKaryawanUser('cuti_sls_1', 'Sales', 'Sales & Marketing', '1', 'Sales', 'CSL1');
        $this->submitCuti($sales, $salesEmp, $backupEmp);
        Notification::assertSentTo($spvSales, PengajuanCutiNotification::class);

        // 3. Office -> active GM (and NOT inactive Koordinator Office)
        Notification::fake();
        [$driver, $driverEmp] = $this->createKaryawanUser('cuti_off_1', 'Driver', 'Office', '1', 'Driver', 'COF1');
        $this->submitCuti($driver, $driverEmp, $backupEmp);
        Notification::assertSentTo($gmUser, PengajuanCutiNotification::class);
        Notification::assertNotSentTo($inactiveKoorOff, PengajuanCutiNotification::class);

        // 4. Koordinator ITSM -> active GM (and NOT self)
        Notification::fake();
        $this->submitCuti($koorItsm, $koorItsmEmp, $backupEmp);
        Notification::assertSentTo($gmUser, PengajuanCutiNotification::class);
        Notification::assertNotSentTo($koorItsm, PengajuanCutiNotification::class);

        // 5. GM -> active Direktur Utama (and NOT SPV Sales)
        Notification::fake();
        $this->submitCuti($gmUser, $gmEmp, $backupEmp);
        Notification::assertSentTo($dirutUser, PengajuanCutiNotification::class);
        Notification::assertNotSentTo($spvSales, PengajuanCutiNotification::class);
    }

    public function test_cuti_approval_notifies_requester_and_active_hrd_only(): void
    {
        Notification::fake();

        [$programmer, $progEmp] = $this->createKaryawanUser('cuti_apr_p', 'Programmer', 'IT Service Management', '1', 'Programmer', 'CAP1');
        [$koorItsm] = $this->createKaryawanUser('cuti_apr_k', 'Koordinator ITSM', 'IT Service Management', '1', 'Koordinator ITSM', 'CAK1');
        [$hrdInactive] = $this->createKaryawanUser('cuti_hrd_0', 'HRD', 'Office', '0', 'HRD', 'CH00');
        [$hrdActive] = $this->createKaryawanUser('cuti_hrd_1', 'HRD', 'Office', '1', 'HRD', 'CH01');

        $cuti = pengajuancuti::create([
            'id_karyawan' => $progEmp->id,
            'tipe' => 'Cuti',
            'tanggal_awal' => now()->addDays(4)->toDateString(),
            'tanggal_akhir' => now()->addDays(4)->toDateString(),
            'durasi' => 1,
            'kontak' => '081234567890',
            'alasan' => 'Istirahat',
            'backup_karyawan1' => 'CBK1',
            'approval_manager' => '0',
        ]);

        $response = $this->actingAs($koorItsm)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $cuti->id), [
                'approval' => '1',
                'alasan' => 'Disetujui',
            ]);

        $response->assertOk();

        Notification::assertSentTo($programmer, ApprovalCutiNotification::class);
        Notification::assertSentTo($hrdActive, ApprovalCutiNotification::class);
        Notification::assertNotSentTo($hrdInactive, ApprovalCutiNotification::class);
    }

    public function test_notification_modal_renders_cuti_duration_without_duplicate_hari(): void
    {
        [$koorItsm] = $this->createKaryawanUser('cuti_mdl_1', 'Koordinator ITSM', 'IT Service Management', '1', 'Koordinator ITSM', 'CML1');

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => PengajuanCutiNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $koorItsm->id,
            'data' => json_encode([
                'user' => 'stephan',
                'message' => [
                    'tipe' => 'Mengajukan Cuti',
                    'nama_lengkap' => 'Stepanus Berkat Sinaga',
                    'tanggal_awal' => '2026-12-10',
                    'tanggal_akhir' => '2026-12-10',
                    'jenis_cuti' => 'Cuti',
                    'durasi' => '1 hari',
                ],
                'path' => '/pengajuancuti',
                'status' => 'unread',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($koorItsm)
            ->withSession(['last_activity' => time()])
            ->get('/notifications/modal-content');

        $response->assertOk();
        $response->assertSee('Mengajukan Cuti');
        $response->assertSee('1 hari Pada Tanggal');
        $response->assertDontSee('1 hari hari');
    }
}
