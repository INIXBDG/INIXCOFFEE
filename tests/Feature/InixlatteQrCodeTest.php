<?php

namespace Tests\Feature;

use App\Models\eksam;
use App\Models\karyawan;
use App\Models\listexam;
use App\Models\Materi;
use App\Models\Perusahaan;
use App\Models\RKM;
use App\Models\User;
use App\Services\InixlatteQrService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class InixlatteQrCodeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        config([
            'services.inixlatte.url' => 'https://latte.inixindobdg.co.id',
        ]);
    }

    private function createUserWithPermissions(string $username, array $permissions = []): User
    {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(md5($username . uniqid()), 0, 8)),
            'jabatan' => 'Technical Support',
            'divisi' => 'Office',
            'status_aktif' => '1',
            'gaji' => 5000000,
            'cuti' => 10,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => 'Technical Support',
            'status_akun' => '1',
            'karyawan_id' => $emp->id,
            'password' => Hash::make('SecretPass123!'),
        ]);

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            $user->givePermissionTo($perm);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    private function createFixture(string $metode = 'Inhouse Luar Bandung', string $examFlag = '1'): array
    {
        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Uji QR ' . uniqid(),
            'kategori_perusahaan' => 'Swasta',
            'lokasi' => 'Bandung',
            'sales_key' => 'SL1',
            'status' => 'Aktif',
            'npwp' => '01.999.888.7-123.000',
            'email' => 'qr@ptuji.test',
            'no_telp' => '081234567890',
        ]);

        $materi = Materi::create([
            'nama_materi' => 'Laravel Enterprise Architecture',
            'kode_materi' => 'LRV-' . random_int(100, 999),
            'kategori_materi' => 'Programming',
            'vendor' => 'Inixindo',
            'durasi' => '3',
            'status' => 'Aktif',
        ]);

        $rkm = RKM::create([
            'sales_key' => 'SL1',
            'materi_key' => $materi->id,
            'perusahaan_key' => $perusahaan->id,
            'harga_jual' => 15000000,
            'pax' => 5,
            'isi_pax' => 5,
            'tanggal_awal' => '2026-12-14',
            'tanggal_akhir' => '2026-12-16',
            'metode_kelas' => $metode,
            'event' => 'Kelas',
            'ruang' => 'A1',
            'status' => '0',
            'exam' => $examFlag,
        ]);

        $kodeExam = 'EX-QR-' . random_int(1000, 9999);
        listexam::create([
            'provider' => 'Pearson VUE',
            'kode_exam' => $kodeExam,
            'nama_exam' => 'CompTIA Cybersecurity Analyst (CySA+)',
            'vendor' => 'CompTIA',
        ]);

        $exam = eksam::create([
            'tanggal_pengajuan' => '2026-12-10',
            'tanggal_mulai' => '2026-12-16',
            'tanggal_selesai' => '2026-12-16',
            'invoice' => 'INV-QR-' . uniqid(),
            'id_rkm' => (string) $rkm->id,
            'materi' => $materi->nama_materi,
            'perusahaan' => $perusahaan->nama_perusahaan,
            'mata_uang' => 'Dollar',
            'harga' => 200,
            'kurs' => 16000,
            'biaya_admin' => 25,
            'kurs_dollar' => 16000,
            'harga_rupiah' => 3600000,
            'pax' => 5,
            'total_pax' => 5,
            'total' => 3600000,
            'kode_exam' => $kodeExam,
            'status' => '1',
        ]);

        return compact('perusahaan', 'materi', 'rkm', 'exam');
    }

    public function test_service_builds_canonical_inixlatte_urls_with_rkm_and_materi(): void
    {
        $fixture = $this->createFixture('Inhouse Luar Bandung', '1');
        $service = app(InixlatteQrService::class);

        $rkmPayload = $service->buildForRkm($fixture['rkm'], true, $fixture['exam']);
        $expectedIdBaru = $fixture['materi']->id . 'ib14ie2026ie12iminhouseluarbandung';
        $expectedMateriEnc = rawurlencode('Laravel Enterprise Architecture');
        $expectedExamNameEnc = rawurlencode('CompTIA Cybersecurity Analyst (CySA+)');

        $this->assertSame((int) $fixture['rkm']->id, $rkmPayload['id_rkm']);
        $this->assertSame('registrasi', $rkmPayload['default_type']);
        $this->assertArrayHasKey('registrasi', $rkmPayload['items']);
        $this->assertArrayHasKey('feedback', $rkmPayload['items']);
        $this->assertArrayHasKey('penilaian_exam', $rkmPayload['items']);
        $this->assertArrayHasKey('registexam', $rkmPayload['items']);

        $this->assertSame(
            "https://latte.inixindobdg.co.id/cek-peserta/{$expectedIdBaru}?rkm={$fixture['rkm']->id}&materi={$expectedMateriEnc}",
            $rkmPayload['items']['registrasi']['url']
        );
        $this->assertSame(
            "https://latte.inixindobdg.co.id/feedback?rkm={$fixture['rkm']->id}&materi={$expectedMateriEnc}",
            $rkmPayload['items']['feedback']['url']
        );
        $this->assertSame(
            "https://latte.inixindobdg.co.id/penilaian-exam?rkm={$fixture['rkm']->id}&nama_exam={$expectedExamNameEnc}&exam={$fixture['exam']->id}",
            $rkmPayload['items']['penilaian_exam']['url']
        );
        $this->assertSame(
            'CompTIA Cybersecurity Analyst (CySA+)',
            $rkmPayload['items']['penilaian_exam']['display_name']
        );
        $this->assertSame(
            "https://latte.inixindobdg.co.id/registexam?rkm={$fixture['rkm']->id}&materi={$expectedMateriEnc}&exam={$fixture['exam']->id}",
            $rkmPayload['items']['registexam']['url']
        );
    }

    public function test_exam_only_rkm_only_exposes_exam_qr_links(): void
    {
        $fixture = $this->createFixture('Exam Only', '1');
        $service = app(InixlatteQrService::class);

        $payload = $service->buildForExam($fixture['exam']);

        $this->assertSame('penilaian_exam', $payload['default_type']);
        $this->assertArrayNotHasKey('registrasi', $payload['items']);
        $this->assertArrayNotHasKey('feedback', $payload['items']);
        $this->assertArrayHasKey('penilaian_exam', $payload['items']);
        $this->assertArrayHasKey('registexam', $payload['items']);
    }

    public function test_projector_routes_enforce_auth_permissions_and_render_qr_page(): void
    {
        $fixture = $this->createFixture('Offline', '1');

        // Guest dialihkan ke login
        $this->get(route('inixlatte.qr.rkm', ['rkm' => $fixture['rkm']->id, 'type' => 'feedback']))
            ->assertRedirect(route('login'));

        // User tanpa izin View RKM / Exam ditolak 403
        $noPermUser = $this->createUserWithPermissions('qr_noperm_' . uniqid(), []);
        $this->actingAs($noPermUser)
            ->withSession(['last_activity' => time()])
            ->get(route('inixlatte.qr.rkm', ['rkm' => $fixture['rkm']->id, 'type' => 'feedback']))
            ->assertForbidden();

        // User berizin dapat membuka Mode Proyektor RKM & Exam tanpa menampilkan ID RKM
        $authorizedUser = $this->createUserWithPermissions('qr_auth_' . uniqid(), ['View RKM', 'Daftar Peserta Exam']);
        $this->actingAs($authorizedUser)
            ->withSession(['last_activity' => time()])
            ->get(route('inixlatte.qr.rkm', ['rkm' => $fixture['rkm']->id, 'type' => 'feedback']))
            ->assertOk()
            ->assertSee('Laravel Enterprise Architecture')
            ->assertDontSee('RKM #' . $fixture['rkm']->id);

        $this->actingAs($authorizedUser)
            ->withSession(['last_activity' => time()])
            ->get(route('inixlatte.qr.exam', ['exam' => $fixture['exam']->id, 'type' => 'penilaian_exam']))
            ->assertOk()
            ->assertSee('CompTIA Cybersecurity Analyst (CySA+)')
            ->assertSee($fixture['exam']->kode_exam)
            ->assertDontSee('RKM #' . $fixture['rkm']->id);

        // Endpoint on-demand dropdown Index RKM mendukung grup multi-RKM
        $rkm2 = RKM::create([
            'sales_key' => 'SL2',
            'materi_key' => $fixture['materi']->id,
            'perusahaan_key' => $fixture['perusahaan']->id,
            'harga_jual' => 15000000,
            'pax' => 3,
            'isi_pax' => 3,
            'tanggal_awal' => '2026-12-14',
            'tanggal_akhir' => '2026-12-16',
            'metode_kelas' => 'Offline',
            'event' => 'Kelas',
            'ruang' => 'A1',
            'status' => '0',
            'exam' => '0',
        ]);

        $groupResponse = $this->actingAs($authorizedUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('inixlatte.qr.rkm-group', ['ids' => "{$fixture['rkm']->id},{$rkm2->id}"]));

        $groupResponse->assertOk()->assertJsonPath('success', true);
        $this->assertStringContainsString(
            rawurlencode("{$fixture['rkm']->id},{$rkm2->id}"),
            $groupResponse->json('data.items.feedback.url')
        );

        // Tipe QR tidak valid mengembalikan 404
        $this->actingAs($authorizedUser)
            ->withSession(['last_activity' => time()])
            ->get(route('inixlatte.qr.rkm', ['rkm' => $fixture['rkm']->id, 'type' => 'invalid_type']))
            ->assertNotFound();
    }

    public function test_cek_peserta_api_returns_plain_ymd_tanggal_awal_and_tanggal_akhir(): void
    {
        $fixture = $this->createFixture('Offline', '0');
        $fixture['rkm']->update([
            'tanggal_awal' => '2026-12-07',
            'tanggal_akhir' => '2026-12-10',
        ]);

        config([
            'services.internal_api.username' => 'latte_test',
            'services.internal_api.password' => 'latte_secret',
        ]);

        $idBaru = app(InixlatteQrService::class)->buildRegistrationClassId($fixture['rkm']->fresh());
        $response = $this->withHeaders([
            'Authorization' => 'Basic ' . base64_encode('latte_test:latte_secret'),
            'Accept' => 'application/json',
        ])->getJson('/api/cek-peserta/' . $idBaru);

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.kelas.tanggal_awal', '2026-12-07')
            ->assertJsonPath('data.kelas.tanggal_akhir', '2026-12-10');
    }

    public function test_operasional_exam_endpoint_includes_qr_payload(): void
    {
        $fixture = $this->createFixture('Offline', '1');
        $tsUser = $this->createUserWithPermissions('qr_ts_' . uniqid(), ['Daftar Peserta Exam']);

        $response = $this->actingAs($tsUser)
            ->withSession(['last_activity' => time()])
            ->getJson(route('exam.operasional.data'));

        $response->assertOk()->assertJsonPath('success', true);

        $rows = collect($response->json('data'));
        $matched = $rows->firstWhere('id', $fixture['exam']->id);

        $this->assertNotNull($matched);
        $this->assertArrayHasKey('qr_payload', $matched);
        $this->assertSame((int) $fixture['rkm']->id, $matched['qr_payload']['id_rkm']);
        $this->assertStringContainsString('/penilaian-exam?', $matched['qr_payload']['items']['penilaian_exam']['url']);
    }
}
