<?php

namespace Tests\Feature;

use App\Models\karyawan;
use App\Models\pengajuancuti;
use App\Models\User;
use App\Notifications\CutiExchangeNotification;
use App\Notifications\PengajuanCutiNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PengajuanCutiFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createEmployeeWithUser(
        string $username,
        string $jabatan,
        string $divisi,
        string $statusAktif = karyawan::STATUS_AKTIF,
        ?string $roleName = null,
        ?string $kode = null,
        int $cuti = 12
    ): array {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => $kode ?? strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => $divisi,
            'status_aktif' => $statusAktif,
            'awal_kontrak' => now()->subYear()->toDateString(),
            'cuti' => $cuti,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => $jabatan,
            'status_akun' => $statusAktif,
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

    public function test_gm_create_form_lists_active_backups_from_sales_marketing_and_office_only(): void
    {
        [$gmUser, $gmEmp] = $this->createEmployeeWithUser('gm_bkp_test', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMB1');
        [, $salesActive] = $this->createEmployeeWithUser('sls_act_bkp', 'Sales', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'Sales', 'SLA1');
        [, $salesInactive] = $this->createEmployeeWithUser('sls_inact_bkp', 'Sales', 'Sales & Marketing', karyawan::STATUS_NONAKTIF, 'Sales', 'SLI1');
        [, $officeActive] = $this->createEmployeeWithUser('off_act_bkp', 'Finance & Accounting', 'Office', karyawan::STATUS_AKTIF, 'Finance & Accounting', 'OFA1');
        [, $officeInactive] = $this->createEmployeeWithUser('off_inact_bkp', 'Admin Holding', 'Office', karyawan::STATUS_NONAKTIF, 'Admin Holding', 'OFI1');
        [, $eduActive] = $this->createEmployeeWithUser('edu_act_bkp', 'Instruktur', 'Education', karyawan::STATUS_AKTIF, 'Instruktur', 'EDA1');
        [, $itsmActive] = $this->createEmployeeWithUser('itsm_act_bkp', 'Programmer', 'IT Service Management', karyawan::STATUS_AKTIF, 'Programmer', 'ITA1');
        [, $direksiActive] = $this->createEmployeeWithUser('dir_act_bkp', 'Direktur Utama', 'Direksi', karyawan::STATUS_AKTIF, 'Direktur Utama', 'DRA1');

        $response = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.create'));

        $response->assertOk();
        $candidates = $response->viewData('karyawanall');
        $candidateIds = $candidates->pluck('id')->all();

        $this->assertContains($salesActive->id, $candidateIds);
        $this->assertContains($officeActive->id, $candidateIds);

        // Must exclude inactive employees (status_aktif = '0')
        $this->assertNotContains($salesInactive->id, $candidateIds);
        $this->assertNotContains($officeInactive->id, $candidateIds);

        // Must exclude self and other divisions
        $this->assertNotContains($gmEmp->id, $candidateIds);
        $this->assertNotContains($eduActive->id, $candidateIds);
        $this->assertNotContains($itsmActive->id, $candidateIds);
        $this->assertNotContains($direksiActive->id, $candidateIds);

        // Every returned candidate must have status_aktif === '1'
        $this->assertTrue($candidates->every(fn ($k) => (string) $k->status_aktif === karyawan::STATUS_AKTIF));
        $this->assertTrue($response->viewData('showBackupDivision'));
    }

    public function test_non_gm_create_form_lists_active_colleagues_in_same_division_only(): void
    {
        [$progUser, $progEmp] = $this->createEmployeeWithUser('itsm_self_1', 'Programmer', 'IT Service Management', karyawan::STATUS_AKTIF, 'Programmer', 'ITS1');
        [, $peerActive] = $this->createEmployeeWithUser('itsm_peer_act', 'Programmer', 'IT Service Management', karyawan::STATUS_AKTIF, 'Programmer', 'ITP1');
        [, $peerInactive] = $this->createEmployeeWithUser('itsm_peer_off', 'Programmer', 'IT Service Management', karyawan::STATUS_NONAKTIF, 'Programmer', 'ITP0');
        [, $officeActive] = $this->createEmployeeWithUser('off_other_1', 'HRD', 'Office', karyawan::STATUS_AKTIF, 'HRD', 'OFO1');

        $response = $this->actingAs($progUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.create'));

        $response->assertOk();
        $candidates = $response->viewData('karyawanall');
        $candidateIds = $candidates->pluck('id')->all();

        $this->assertContains($peerActive->id, $candidateIds);
        $this->assertNotContains($peerInactive->id, $candidateIds);
        $this->assertNotContains($progEmp->id, $candidateIds);
        $this->assertNotContains($officeActive->id, $candidateIds);
        $this->assertFalse($response->viewData('showBackupDivision'));
    }

    public function test_gm_can_submit_leave_with_active_office_and_sales_backups_and_rejects_invalid_backup(): void
    {
        Notification::fake();

        [$gmUser, $gmEmp] = $this->createEmployeeWithUser('gm_sub_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMS1');
        [$dirutUser] = $this->createEmployeeWithUser('dirut_sub_1', 'Direktur Utama', 'Direksi', karyawan::STATUS_AKTIF, 'Direktur Utama', 'DRS1');
        [$officeUser, $officeEmp] = $this->createEmployeeWithUser('off_sub_1', 'HRD', 'Office', karyawan::STATUS_AKTIF, 'HRD', 'OFS1');
        [$salesUser, $salesEmp] = $this->createEmployeeWithUser('sls_sub_1', 'SPV Sales', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'SPV Sales', 'SLS1');
        [, $inactiveOfficeEmp] = $this->createEmployeeWithUser('off_inact_sub', 'Admin Holding', 'Office', karyawan::STATUS_NONAKTIF, 'Admin Holding', 'OFS0');
        [, $eduEmp] = $this->createEmployeeWithUser('edu_sub_1', 'Instruktur', 'Education', karyawan::STATUS_AKTIF, 'Instruktur', 'EDS1');

        $basePayload = [
            'id_karyawan' => (string) $gmEmp->id,
            'tipe' => 'Cuti',
            'tanggal_awal' => now()->addDays(2)->toDateString(),
            'tanggal_akhir' => now()->addDays(2)->toDateString(),
            'durasi' => 1,
            'kontak' => '081234567890',
            'alasan' => 'Keperluan pribadi',
        ];

        // 1. Valid: active Office backup1 + active Sales & Marketing backup2
        $okResponse = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuancuti.store'), array_merge($basePayload, [
                'backup_karyawan1' => $officeEmp->kode_karyawan,
                'backup_karyawan2' => $salesEmp->kode_karyawan,
            ]));

        $okResponse->assertRedirect(route('pengajuancuti.index'));
        $okResponse->assertSessionHas('success');

        Notification::assertSentTo($dirutUser, PengajuanCutiNotification::class);
        Notification::assertSentTo($officeUser, CutiExchangeNotification::class);
        Notification::assertSentTo($salesUser, CutiExchangeNotification::class);

        // 2. Invalid: inactive Office backup
        $inactiveResponse = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuancuti.store'), array_merge($basePayload, [
                'backup_karyawan1' => $inactiveOfficeEmp->kode_karyawan,
                'backup_karyawan2' => '-',
            ]));

        $inactiveResponse->assertSessionHasErrors('backup_karyawan1');

        // 3. Invalid: Education backup (outside GM allowed divisions)
        $wrongDivResponse = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuancuti.store'), array_merge($basePayload, [
                'backup_karyawan1' => $eduEmp->kode_karyawan,
                'backup_karyawan2' => '-',
            ]));

        $wrongDivResponse->assertSessionHasErrors('backup_karyawan1');
    }

    public function test_backup_divisions_are_config_driven_without_controller_hardcoding(): void
    {
        config()->set('pengajuan_cuti.backup.divisions_by_jabatan.GM', ['Education']);

        [$gmUser] = $this->createEmployeeWithUser('gm_cfg_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMC1');
        [, $eduActive] = $this->createEmployeeWithUser('edu_cfg_1', 'Instruktur', 'Education', karyawan::STATUS_AKTIF, 'Instruktur', 'EDC1');
        [, $officeActive] = $this->createEmployeeWithUser('off_cfg_1', 'HRD', 'Office', karyawan::STATUS_AKTIF, 'HRD', 'OFC1');

        $response = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.create'));

        $response->assertOk();
        $candidateIds = $response->viewData('karyawanall')->pluck('id')->all();

        $this->assertContains($eduActive->id, $candidateIds);
        $this->assertNotContains($officeActive->id, $candidateIds);
    }

    public function test_gm_visibility_and_approval_flow_work_dynamically_without_hardcoded_ids(): void
    {
        [$gmUser, $gmEmp] = $this->createEmployeeWithUser('gm_flow_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMF1');
        [$dirutUser] = $this->createEmployeeWithUser('dirut_flow_1', 'Direktur Utama', 'Direksi', karyawan::STATUS_AKTIF, 'Direktur Utama', 'DRF1');
        [$spvSalesUser, $spvSalesEmp] = $this->createEmployeeWithUser('spv_flow_1', 'SPV Sales', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'SPV Sales', 'SVF1');
        [, $projAdminEmp] = $this->createEmployeeWithUser('pa_flow_1', 'Project Administrator & Business Support', 'IT Service Management', karyawan::STATUS_AKTIF, 'Project Administrator & Business Support', 'PAF1');
        [, $officeEmp] = $this->createEmployeeWithUser('off_flow_1', 'Admin Holding', 'Office', karyawan::STATUS_AKTIF, 'Admin Holding', 'OFF1');
        [, $salesStaffEmp] = $this->createEmployeeWithUser('sls_flow_1', 'Sales', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'Sales', 'SLF1');

        $makeCuti = function (karyawan $emp): pengajuancuti {
            return pengajuancuti::create([
                'id_karyawan' => $emp->id,
                'tipe' => 'Cuti',
                'tanggal_awal' => now()->addDays(5)->toDateString(),
                'tanggal_akhir' => now()->addDays(5)->toDateString(),
                'durasi' => 1,
                'kontak' => '081234567890',
                'alasan' => 'Test alur',
                'backup_karyawan1' => 'OFF1',
                'approval_manager' => pengajuancuti::STATUS_PENDING,
            ]);
        };

        $gmCuti = $makeCuti($gmEmp);
        $spvCuti = $makeCuti($spvSalesEmp);
        $paCuti = $makeCuti($projAdminEmp);
        $officeCuti = $makeCuti($officeEmp);
        $salesCuti = $makeCuti($salesStaffEmp);

        // GM sees Office, division heads (SPV Sales), direct report jabatan (Project Admin), and GM's OWN request
        $gmListRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('getPengajuanCuti'))
            ->assertOk();

        $gmRows = collect($gmListRes->json('data'))->keyBy('id');

        $this->assertTrue($gmRows->has($gmCuti->id), 'GM must be able to see own leave request');
        $this->assertTrue($gmRows->get($gmCuti->id)['can_approve'], 'GM can self-approve own leave request');

        $this->assertTrue($gmRows->has($spvCuti->id));
        $this->assertTrue($gmRows->get($spvCuti->id)['can_approve'], 'GM can approve SPV Sales');

        $this->assertTrue($gmRows->has($paCuti->id), 'GM sees Project Admin via jabatan config without hardcoded ID');
        $this->assertTrue($gmRows->get($paCuti->id)['can_approve']);

        $this->assertTrue($gmRows->has($officeCuti->id));
        $this->assertTrue($gmRows->get($officeCuti->id)['can_approve']);

        $this->assertFalse($gmRows->has($salesCuti->id), 'Regular Sales staff stay under SPV Sales on main leave table');

        // Non-GM managers (e.g. SPV Sales) STILL cannot self-approve their own leave
        $this->actingAs($spvSalesUser)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $spvCuti->id), [
                'approval' => pengajuancuti::STATUS_APPROVED,
                'alasan' => 'Coba self-approve SPV',
            ])
            ->assertForbidden();

        // SPV Sales MUST NOT be allowed to approve GM's leave request even though GM is in Sales & Marketing division
        $this->actingAs($spvSalesUser)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $gmCuti->id), [
                'approval' => pengajuancuti::STATUS_APPROVED,
                'alasan' => 'Coba approve GM',
            ])
            ->assertForbidden();

        // Direktur Utama also sees GM's leave with can_approve = true
        $dirutListRes = $this->actingAs($dirutUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('getPengajuanCuti'))
            ->assertOk();

        $dirutGmRow = collect($dirutListRes->json('data'))->firstWhere('id', $gmCuti->id);
        $this->assertNotNull($dirutGmRow);
        $this->assertTrue($dirutGmRow['can_approve']);

        // GM CAN self-approve own leave request, decrementing quota once and notifying active HRD
        [$hrdActive] = $this->createEmployeeWithUser('hrd_self_apr', 'HRD', 'Office', karyawan::STATUS_AKTIF, 'HRD', 'HSA1');
        Notification::fake();

        $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $gmCuti->id), [
                'approval' => pengajuancuti::STATUS_APPROVED,
                'alasan' => 'Disetujui GM sendiri',
            ])
            ->assertOk();

        $this->assertSame(pengajuancuti::STATUS_APPROVED, (string) $gmCuti->fresh()->approval_manager);
        $this->assertSame(11, (int) $gmEmp->fresh()->cuti);
        Notification::assertSentTo($hrdActive, \App\Notifications\ApprovalCutiNotification::class);
        Notification::assertNotSentTo($gmUser, \App\Notifications\ApprovalCutiNotification::class);

        // Repeated approval call must not double-decrement leave quota
        $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $gmCuti->id), [
                'approval' => pengajuancuti::STATUS_APPROVED,
                'alasan' => 'Disetujui ulang',
            ])
            ->assertOk();

        $this->assertSame(11, (int) $gmEmp->fresh()->cuti);

        // Once approved, can_approve becomes false in GM's table listing
        $gmAfterRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('getPengajuanCuti'))
            ->assertOk();
        $gmAfterRow = collect($gmAfterRes->json('data'))->firstWhere('id', $gmCuti->id);
        $this->assertFalse($gmAfterRow['can_approve']);

        // Direktur Utama can still approve another pending GM leave request
        $gmCuti2 = $makeCuti($gmEmp);
        $this->actingAs($dirutUser)
            ->withSession(['last_activity' => time()])
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->putJson(route('pengajuancuti.update', $gmCuti2->id), [
                'approval' => pengajuancuti::STATUS_APPROVED,
                'alasan' => 'Disetujui Direktur',
            ])
            ->assertOk();
        $this->assertSame(10, (int) $gmEmp->fresh()->cuti);
    }

    public function test_show_pdf_form_renders_dynamic_title_and_resolved_approver(): void
    {
        [$gmUser, $gmEmp] = $this->createEmployeeWithUser('gm_pdf_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMP1');
        [, $officeEmp] = $this->createEmployeeWithUser('off_pdf_1', 'Admin Holding', 'Office', karyawan::STATUS_AKTIF, 'Admin Holding', 'OFP1');

        $cuti = pengajuancuti::create([
            'id_karyawan' => $gmEmp->id,
            'tipe' => 'Hamil & Melahirkan',
            'tanggal_awal' => now()->addDays(1)->toDateString(),
            'tanggal_akhir' => now()->addDays(90)->toDateString(),
            'durasi' => 90,
            'kontak' => '081234567890',
            'alasan' => 'Melahirkan',
            'backup_karyawan1' => $officeEmp->kode_karyawan,
            'backup_karyawan2' => '-',
            'approval_manager' => pengajuancuti::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.show', $cuti->id));

        $response->assertOk();
        $response->assertSee('Maternity Leave Form');
        $response->assertSee($officeEmp->nama_lengkap);
    }

    public function test_pending_report_cuti_approval_uses_service_without_hardcoded_ids(): void
    {
        [$gmUser] = $this->createEmployeeWithUser('gm_rep_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMR1');
        [$koorItsm] = $this->createEmployeeWithUser('kitsm_rep_1', 'Koordinator ITSM', 'IT Service Management', karyawan::STATUS_AKTIF, 'Koordinator ITSM', 'KIR1');
        [, $projAdminEmp] = $this->createEmployeeWithUser('pa_rep_1', 'Project Administrator & Business Support', 'IT Service Management', karyawan::STATUS_AKTIF, 'Project Administrator & Business Support', 'PAR1');

        $cuti = pengajuancuti::create([
            'id_karyawan' => $projAdminEmp->id,
            'tipe' => 'Cuti',
            'tanggal_awal' => now()->addDays(2)->toDateString(),
            'tanggal_akhir' => now()->addDays(2)->toDateString(),
            'durasi' => 1,
            'kontak' => '081234567890',
            'alasan' => 'Test pending report',
            'backup_karyawan1' => 'KIR1',
            'approval_manager' => pengajuancuti::STATUS_PENDING,
        ]);

        $gmRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('laporan-pending.data-cuti'))
            ->assertOk();

        $gmRow = collect($gmRes->json('data'))->firstWhere('id', $cuti->id);
        $this->assertNotNull($gmRow);
        $this->assertTrue($gmRow['can_approve']);

        $itsmRes = $this->actingAs($koorItsm)
            ->withSession(['last_activity' => time()])
            ->getJson(route('laporan-pending.data-cuti'))
            ->assertOk();

        $itsmRow = collect($itsmRes->json('data'))->firstWhere('id', $cuti->id);
        $this->assertNotNull($itsmRow);
        $this->assertFalse($itsmRow['can_approve']);
    }

    public function test_index_and_rekap_views_render_cleanly_without_hardcoded_ids(): void
    {
        [$gmUser] = $this->createEmployeeWithUser('gm_view_1', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMV1');

        $indexRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.index'));

        $indexRes->assertOk();
        $indexRes->assertDontSee('[4, 14, 29]');
        $indexRes->assertDontSee('allowedIds');

        $rekapRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->get(route('pengajuancuti.rekap'));

        $rekapRes->assertOk();
    }

    public function test_gm_sees_and_can_approve_all_itsm_employees_in_pengajuan_cuti_and_rekap(): void
    {
        [$gmUser] = $this->createEmployeeWithUser('gm_itsm_vis', 'GM', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'GM', 'GMI1');
        [, $koorItsm] = $this->createEmployeeWithUser('koor_itsm_vis', 'Koordinator ITSM', 'IT Service Management', karyawan::STATUS_AKTIF, 'Koordinator ITSM', 'KII1');
        [, $projAdmin] = $this->createEmployeeWithUser('pa_itsm_vis', 'Project Administrator & Business Support', 'IT Service Management', karyawan::STATUS_AKTIF, 'Project Administrator & Business Support', 'PAI1');
        [, $programmer] = $this->createEmployeeWithUser('prog_itsm_vis', 'Programmer', 'IT Service Management', karyawan::STATUS_AKTIF, 'Programmer', 'PRI1');
        [, $techSupport] = $this->createEmployeeWithUser('ts_itsm_vis', 'Technical Support', 'IT Service Management', karyawan::STATUS_AKTIF, 'Technical Support', 'TSI1');
        [, $timDigital] = $this->createEmployeeWithUser('td_itsm_vis', 'Tim Digital', 'IT Service Management', karyawan::STATUS_AKTIF, 'Tim Digital', 'TDI1');
        [, $salesStaff] = $this->createEmployeeWithUser('sls_itsm_vis', 'Sales', 'Sales & Marketing', karyawan::STATUS_AKTIF, 'Sales', 'SLI9');

        $targetDate = now()->addDays(3);
        $makeCuti = function (karyawan $emp) use ($targetDate): pengajuancuti {
            return pengajuancuti::create([
                'id_karyawan' => $emp->id,
                'tipe' => 'Cuti',
                'tanggal_awal' => $targetDate->toDateString(),
                'tanggal_akhir' => $targetDate->toDateString(),
                'durasi' => 1,
                'kontak' => '081234567890',
                'alasan' => 'Test ITSM visibility',
                'backup_karyawan1' => 'KII1',
                'approval_manager' => pengajuancuti::STATUS_PENDING,
            ]);
        };

        $koorCuti = $makeCuti($koorItsm);
        $paCuti = $makeCuti($projAdmin);
        $progCuti = $makeCuti($programmer);
        $tsCuti = $makeCuti($techSupport);
        $tdCuti = $makeCuti($timDigital);
        $salesCuti = $makeCuti($salesStaff);

        $indexRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('getPengajuanCuti'))
            ->assertOk();

        $indexRows = collect($indexRes->json('data'))->keyBy('id');

        foreach ([$koorCuti, $paCuti, $progCuti, $tsCuti, $tdCuti] as $cuti) {
            $this->assertTrue($indexRows->has($cuti->id), "GM must see ITSM cuti #{$cuti->id}");
            $this->assertTrue($indexRows->get($cuti->id)['can_approve'], "GM must be able to approve ITSM cuti #{$cuti->id}");
        }

        $this->assertFalse($indexRows->has($salesCuti->id), 'Regular Sales staff should remain outside GM managed divisions');

        $rekapRes = $this->actingAs($gmUser)
            ->withSession(['last_activity' => time()])
            ->getJson(url('/getPengajuanCuti/' . $targetDate->month . '/' . $targetDate->year))
            ->assertOk();

        $rekapIds = collect($rekapRes->json('data'))->pluck('id')->all();

        foreach ([$koorCuti, $paCuti, $progCuti, $tsCuti, $tdCuti, $salesCuti] as $cuti) {
            $this->assertContains($cuti->id, $rekapIds, "Rekap must include cuti #{$cuti->id}");
        }
    }
}
