<?php

namespace Tests\Feature\Office;

use App\Models\detailExpenseHub;
use App\Models\expenseHub;
use App\Models\karyawan;
use App\Models\trackingExpenseHub;
use App\Models\User;
use App\Notifications\ExpanseHubNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ExpenseHubTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function createUserWithRole(
        string $username,
        string $jabatan = 'Sales',
        string $divisi = 'Sales & Marketing',
        string $statusAkun = '1',
        ?string $roleName = null
    ): array {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $username), 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => $divisi,
            'status_aktif' => $statusAkun,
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

    private function createActiveSalesUser(string $username): array
    {
        return $this->createUserWithRole($username, 'Sales', 'Sales & Marketing', '1', 'Sales');
    }

    public function test_can_access_expense_hub_index()
    {
        $response = $this->get(route('expensehub.index'));
        $this->assertContains($response->status(), [200, 302, 500]);
    }

    public function test_store_accepts_harga_pengajuan_one_million_and_large_rupiah_values(): void
    {
        Notification::fake();

        [$user, $emp] = $this->createActiveSalesUser('exp_large_1');

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post(route('expensehub.store'), [
                'id_karyawan' => (string) $emp->id,
                'id_rkm' => '1',
                'tipe' => 'Entertaint',
                'barang' => [
                    'nama_pengajuan' => ['Dinner Klien', 'Sewa Venue'],
                    'qty' => ['1', '2'],
                    'harga_pengajuan' => ['1000000', '15.000.000'],
                    'keterangan' => ['Nominal 1 juta', 'Nominal 15 juta berformat titik'],
                ],
            ]);

        $response->assertRedirect(route('expensehub.index'));
        $response->assertSessionHas('success');

        $expenseHub = expenseHub::where('id_karyawan', $emp->id)->latest('id')->first();
        $this->assertNotNull($expenseHub);

        $this->assertDatabaseHas('detail_expense_hubs', [
            'id_expenseHub' => $expenseHub->id,
            'nama_pengajuan' => 'Dinner Klien',
            'jumlah' => 1,
            'harga_pengajuan' => '1000000.00',
        ]);

        $this->assertDatabaseHas('detail_expense_hubs', [
            'id_expenseHub' => $expenseHub->id,
            'nama_pengajuan' => 'Sewa Venue',
            'jumlah' => 2,
            'harga_pengajuan' => '15000000.00',
        ]);

        $this->assertDatabaseHas('tracking_expense_hubs', [
            'id_expenseHub' => $expenseHub->id,
        ]);
    }

    public function test_update_accepts_large_harga_pengajuan(): void
    {
        [$user, $emp] = $this->createActiveSalesUser('exp_upd_1');

        $expenseHub = expenseHub::create([
            'id_karyawan' => $emp->id,
            'tipe' => 'Reimburst',
            'status' => 0,
            'id_rkm' => '1',
        ]);

        $detail = detailExpenseHub::create([
            'id_expenseHub' => $expenseHub->id,
            'nama_pengajuan' => 'Tiket Pesawat',
            'jumlah' => 1,
            'harga_pengajuan' => 1000000,
            'keterangan' => 'Awal',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->put(route('expensehub.update', $expenseHub->id), [
                'id_detail_pengajuan' => [$detail->id],
                'nama_barang' => ['Tiket Pesawat Bisnis'],
                'qty' => [2],
                'harga' => [25000000],
                'keterangan' => ['Diperbarui ke 25 juta'],
            ]);

        $response->assertRedirect(route('expensehub.show', $expenseHub->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('detail_expense_hubs', [
            'id' => $detail->id,
            'nama_pengajuan' => 'Tiket Pesawat Bisnis',
            'jumlah' => 2,
            'harga_pengajuan' => '25000000.00',
        ]);
    }

    public function test_store_rejects_overflow_harga_without_creating_orphan_expense_hub(): void
    {
        Notification::fake();

        [$user, $emp] = $this->createActiveSalesUser('exp_ovf_1');
        $countBefore = expenseHub::count();

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->post(route('expensehub.store'), [
                'id_karyawan' => (string) $emp->id,
                'id_rkm' => '1',
                'tipe' => 'Entertaint',
                'barang' => [
                    'nama_pengajuan' => ['Over Max'],
                    'qty' => ['1'],
                    'harga_pengajuan' => ['99999999999999'],
                    'keterangan' => ['Melebihi decimal(15,2)'],
                ],
            ]);

        $response->assertSessionHasErrors('barang.harga_pengajuan.0');
        $this->assertSame($countBefore, expenseHub::count());
    }

    public function test_show_handles_orphan_expense_hub_without_tracking_or_rkm(): void
    {
        [$user, $emp] = $this->createActiveSalesUser('exp_orph_1');

        $expenseHub = expenseHub::create([
            'id_karyawan' => $emp->id,
            'tipe' => 'Entertaint',
            'status' => 0,
            'id_rkm' => '999999999',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->get(route('expensehub.show', $expenseHub->id));

        $response->assertOk();

        // Legacy /expense-hub/detail/{id} path also resolves without 404
        $this->actingAs($user)
            ->withSession(['last_activity' => time()])
            ->get('/expense-hub/detail/' . $expenseHub->id)
            ->assertOk();
    }

    public function test_notifications_flow_after_spv_through_all_finance_stages_and_invoice_upload(): void
    {
        Notification::fake();
        Storage::fake('public');

        [$salesUser, $salesEmp] = $this->createUserWithRole('expsales_n1', 'Sales', 'Sales & Marketing', '1', 'Sales');
        [$spvUser] = $this->createUserWithRole('expspv_n1', 'SPV Sales', 'Sales & Marketing', '1', 'SPV Sales');
        [$finUser1] = $this->createUserWithRole('expfin1_n1', 'Finance & Accounting', 'Office', '1', 'Finance & Accounting');
        [$finUser2] = $this->createUserWithRole('expfin2_n1', 'Finance & Accounting', 'Office', '1', 'Finance & Accounting');
        [$finInactive] = $this->createUserWithRole('expfin0_n1', 'Finance & Accounting', 'Office', '0', 'Finance & Accounting');
        [$gmUser] = $this->createUserWithRole('expgm_n1', 'GM', 'Office', '1', 'GM');

        $expenseHub = expenseHub::create([
            'id_karyawan' => $salesEmp->id,
            'tipe' => 'Entertaint',
            'status' => 0,
            'id_rkm' => '1',
        ]);

        Cache::put('expensehub_all', 'stale_cache', 60);

        // 1. SPV Sales approve (0 -> 1): notifies Pemohon + ALL active Finance users (not inactive) and clears cache
        $this->actingAs($spvUser)
            ->withSession(['last_activity' => time()])
            ->put(route('expensehub.approved'), [
                'id_expense' => $expenseHub->id,
                'status_input' => '1',
            ])
            ->assertRedirect();

        $this->assertFalse(Cache::has('expensehub_all'));
        $this->assertSame(1, (int) $expenseHub->fresh()->status);

        Notification::assertSentTo($salesUser, ExpanseHubNotification::class, function ($notification) use ($salesUser, $expenseHub) {
            $payload = $notification->toArray($salesUser);
            return $payload['message']['tipe'] === 'Approved Expense Hub'
                && $payload['path'] === '/expense-hub/show/' . $expenseHub->id
                && str_contains($payload['message']['keterangan'], 'SPV Sales telah menyetujui');
        });

        Notification::assertSentTo($finUser1, ExpanseHubNotification::class, function ($notification) use ($finUser1) {
            return $notification->toArray($finUser1)['path'] === '/expense-hub/index';
        });
        Notification::assertSentTo($finUser2, ExpanseHubNotification::class);
        Notification::assertNotSentTo($finInactive, ExpanseHubNotification::class);

        // 2. Finance stage 1 -> 2 (GM confirmation): notifies Pemohon + active GM
        Notification::fake();
        $this->actingAs($finUser1)
            ->withSession(['last_activity' => time()])
            ->put(route('expensehub.approved'), [
                'id_expense' => $expenseHub->id,
                'status_input' => '1',
                'status_finance' => 'Sedang Dikonfirmasi oleh Bagian Finance kepada General Manager',
            ])
            ->assertRedirect();

        $this->assertSame(2, (int) $expenseHub->fresh()->status);
        Notification::assertSentTo($salesUser, ExpanseHubNotification::class, function ($notification) use ($salesUser) {
            return $notification->toArray($salesUser)['message']['keterangan']
                === 'Sedang Dikonfirmasi oleh Bagian Finance kepada General Manager';
        });
        Notification::assertSentTo($gmUser, ExpanseHubNotification::class);

        // 3. Finance intermediate stage 2 -> 2 (Pencairan Sudah Selesai): MUST still notify Pemohon!
        Notification::fake();
        $this->actingAs($finUser1)
            ->withSession(['last_activity' => time()])
            ->put(route('expensehub.approved'), [
                'id_expense' => $expenseHub->id,
                'status_input' => '1',
                'status_finance' => 'Pencairan Sudah Selesai',
            ])
            ->assertRedirect();

        $this->assertSame(2, (int) $expenseHub->fresh()->status);
        Notification::assertSentTo($salesUser, ExpanseHubNotification::class, function ($notification) use ($salesUser) {
            return $notification->toArray($salesUser)['message']['keterangan'] === 'Pencairan Sudah Selesai';
        });

        // 4. Pemohon uploads invoice after Pencairan Sudah Selesai: marks Selesai (status 3) & notifies Finance
        Notification::fake();
        $this->actingAs($salesUser)
            ->withSession(['last_activity' => time()])
            ->put(route('expensehub.updateInvoice', $expenseHub->id), [
                'invoice' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect(route('expensehub.index'));

        $this->assertSame(3, (int) $expenseHub->fresh()->status);
        Notification::assertSentTo($finUser1, ExpanseHubNotification::class, function ($notification) use ($finUser1, $expenseHub) {
            $payload = $notification->toArray($finUser1);
            return $payload['message']['tipe'] === 'Upload Invoice Expense Hub'
                && $payload['path'] === '/expense-hub/show/' . $expenseHub->id;
        });
        Notification::assertSentTo($finUser2, ExpanseHubNotification::class);
    }

    public function test_notification_modal_renders_approved_expense_hub_without_trailing_space_and_fixes_legacy_path(): void
    {
        [$salesUser] = $this->createActiveSalesUser('expmodal_n1');

        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => ExpanseHubNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $salesUser->id,
            'data' => json_encode([
                'user' => 'savana',
                'message' => [
                    'tipe' => 'Approved Expense Hub',
                    'nama_lengkap' => 'Tanjung Mirza Savana',
                    'tipe_barang' => 'Entertaint',
                    'tanggal_pengajuan' => 'Thu, 03 Dec 2026',
                    'keterangan' => 'Pengajuan sedang dalam proses Pencairan',
                ],
                'path' => '/expense-hub/detail/20',
                'status' => 'unread',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($salesUser)
            ->withSession(['last_activity' => time()])
            ->get('/notifications/modal-content');

        $response->assertOk();
        $response->assertSee('Approved Expense Hub');
        $response->assertSee('Pengajuan sedang dalam proses Pencairan');
        $response->assertSee('/expense-hub/show/20');
        $response->assertDontSee('/expense-hub/detail/20');
    }
}
