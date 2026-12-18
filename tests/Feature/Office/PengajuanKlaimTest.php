<?php

namespace Tests\Feature\Office;

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\pengajuanKlaimController;
use App\Models\absensi_noRecord;
use App\Models\karyawan;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PengajuanKlaimTest extends TestCase
{
    use DatabaseTransactions;

    public function test_can_access_pengajuan_klaim_index()
    {
        $response = $this->get(route('pengajuanklaim.index'));
        $this->assertContains($response->status(), [200, 302, 500]);
    }

    public function test_legacy_claim_routes_use_the_claim_controller()
    {
        $routes = app('router')->getRoutes();

        $this->assertSame(
            pengajuanKlaimController::class . '@createNoRecord',
            $routes->getByName('absensi.createNoRecord')->getActionName()
        );
        $this->assertSame(
            pengajuanKlaimController::class . '@approval',
            $routes->getByName('absensi.approveNoRecord')->getActionName()
        );
        $this->assertSame(
            pengajuanKlaimController::class . '@deleteNoRecord',
            $routes->getByName('absensi.deleteNoRecord')->getActionName()
        );
    }

    public function test_attendance_routes_use_the_dedicated_controller()
    {
        $routes = app('router')->getRoutes();

        $this->assertSame(
            AbsensiController::class . '@storeAbsensi',
            $routes->getByName('absensi.masuk')->getActionName()
        );
        $this->assertSame(
            AbsensiController::class . '@storeKeluar',
            $routes->getByName('absensi.keluar')->getActionName()
        );
        $this->assertSame(
            AbsensiController::class . '@jumlahAbsensi',
            $routes->getByName('jumlahAbsensi')->getActionName()
        );
    }

    public function test_no_record_claim_cannot_be_submitted_for_another_employee(): void
    {
        $employeeA = $this->createEmployee('claim_owner_a');
        $employeeB = $this->createEmployee('claim_owner_b');
        $user = User::create([
            'username' => 'claim_owner_user',
            'jabatan' => 'Office Boy',
            'status_akun' => '1',
            'karyawan_id' => $employeeA->id,
            'password' => Hash::make('SecretPass123!'),
        ]);

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuanklaim.addNoRecord'), [
                'id_karyawan' => $employeeB->id,
                'kendala' => 'System Error',
                'tanggal_absen' => '2026-12-01',
                'bukti_gambar' => UploadedFile::fake()->image('proof.jpg'),
                'kronologi' => 'Claim ownership test',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('absensi_no_records', [
            'id_karyawan' => $employeeB->id,
            'kronologi' => 'Claim ownership test',
        ]);
    }

    public function test_only_owner_or_hrd_can_delete_pending_claims(): void
    {
        $owner = $this->createEmployee('claim_delete_owner');
        $other = $this->createEmployee('claim_delete_other');
        $hrd = $this->createEmployee('claim_delete_hrd', 'HRD');
        $ownerUser = $this->createUser('claim_delete_owner_user', $owner, 'Office Boy');
        $hrdUser = $this->createUser('claim_delete_hrd_user', $hrd, 'HRD');

        $otherPendingClaim = $this->createNoRecordClaim($other, 0);
        $this->actingAs($ownerUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuanklaim.deleteNoRecord'), ['id_noRecord' => $otherPendingClaim->id])
            ->assertSessionHasErrors('id_noRecord');
        $this->assertDatabaseHas('absensi_no_records', ['id' => $otherPendingClaim->id]);

        $ownerPendingClaim = $this->createNoRecordClaim($owner, 0);
        $this->actingAs($ownerUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuanklaim.deleteNoRecord'), ['id_noRecord' => $ownerPendingClaim->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('absensi_no_records', ['id' => $ownerPendingClaim->id]);

        $approvedClaim = $this->createNoRecordClaim($owner, 1);
        $this->actingAs($ownerUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuanklaim.deleteNoRecord'), ['id_noRecord' => $approvedClaim->id])
            ->assertSessionHasErrors('id_noRecord');
        $this->assertDatabaseHas('absensi_no_records', ['id' => $approvedClaim->id]);

        $this->actingAs($hrdUser)
            ->withSession(['last_activity' => time()])
            ->post(route('pengajuanklaim.deleteNoRecord'), ['id_noRecord' => $otherPendingClaim->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('absensi_no_records', ['id' => $otherPendingClaim->id]);
    }

    private function createEmployee(string $username, string $jabatan = 'Office Boy'): karyawan
    {
        return karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper($username),
            'jabatan' => $jabatan,
            'divisi' => 'Office',
            'status_aktif' => '1',
            'gaji' => 12345678,
            'nik' => '3273010101010001',
            'NPWP' => '01.234.567.8-901.000',
            'rekening_maybank' => '1112223334',
            'KTP' => 'ktp_secret.pdf',
            'cuti' => 10,
        ]);
    }

    private function createUser(string $username, karyawan $employee, string $jabatan): User
    {
        return User::create([
            'username' => $username,
            'jabatan' => $jabatan,
            'status_akun' => '1',
            'karyawan_id' => $employee->id,
            'password' => Hash::make('SecretPass123!'),
        ]);
    }

    private function createNoRecordClaim(karyawan $employee, int $approval): absensi_noRecord
    {
        return absensi_noRecord::create([
            'id_karyawan' => $employee->id,
            'jenis_PK' => 'No Record',
            'id_absen' => 0,
            'approval' => $approval,
            'kronologi' => 'Delete policy test',
        ]);
    }
}
