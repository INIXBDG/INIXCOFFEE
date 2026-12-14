<?php

namespace Tests\Feature;

use App\Models\DokumentasiExam;
use App\Models\eksam;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\PenilaianExam;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\registexam;
use App\Models\Registrasi;
use App\Models\RKM;
use App\Models\User;
use App\Services\KPI\Jabatan\TechnicalSupportKPIService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ExamFeedbackAndAssignFlowTest extends TestCase
{
    use DatabaseTransactions;

    private string $apiUser = 'latte_m2m_test';
    private string $apiPass = 'latte_m2m_secret';

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        config([
            'services.internal_api.username' => $this->apiUser,
            'services.internal_api.password' => $this->apiPass,
        ]);
    }

    private function createEmployeeUser(
        string $username,
        string $jabatan = 'Office Boy',
        ?string $roleName = null,
        array $permissions = []
    ): User {
        $emp = karyawan::create([
            'nama_lengkap' => 'Test ' . $username,
            'kode_karyawan' => strtoupper(substr(md5($username), 0, 8)),
            'jabatan' => $jabatan,
            'divisi' => 'Office',
            'status_aktif' => '1',
            'gaji' => 5000000,
            'cuti' => 10,
        ]);

        $user = User::create([
            'username' => $username,
            'jabatan' => $jabatan,
            'status_akun' => '1',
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

        return $user->fresh();
    }

    private function asUser(User $user): self
    {
        return $this->actingAs($user)->withSession(['last_activity' => time()]);
    }

    private function basicAuthHeaders(): array
    {
        return [
            'Authorization' => 'Basic ' . base64_encode($this->apiUser . ':' . $this->apiPass),
            'Accept' => 'application/json',
        ];
    }

    private function createRkmWithParticipants(int $rkmPax = 3, string $examFlag = '1'): array
    {
        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Uji Exam ' . uniqid(),
            'kategori_perusahaan' => 'Swasta',
            'lokasi' => 'Bandung',
            'sales_key' => 'SL1',
            'status' => 'Aktif',
            'npwp' => '01.999.888.7-123.000',
            'email' => 'finance@ptuji.test',
            'no_telp' => '081234567890',
        ]);

        $materi = Materi::create([
            'nama_materi' => 'Sertifikasi Cloud Security ' . uniqid(),
            'kode_materi' => 'CLD-' . random_int(100, 999),
            'kategori_materi' => 'Security',
            'vendor' => 'EC-Council',
            'durasi' => '3',
            'status' => 'Aktif',
        ]);

        $rkm = RKM::create([
            'sales_key' => 'SL1',
            'materi_key' => $materi->id,
            'perusahaan_key' => $perusahaan->id,
            'harga_jual' => 15000000,
            'pax' => $rkmPax,
            'isi_pax' => $rkmPax,
            'tanggal_awal' => now()->toDateString(),
            'tanggal_akhir' => now()->addDays(2)->toDateString(),
            'metode_kelas' => 'Offline',
            'event' => 'Kelas',
            'ruang' => 'A1',
            'status' => '0',
            'exam' => $examFlag,
        ]);

        $pesertas = [];
        for ($i = 1; $i <= $rkmPax; $i++) {
            $peserta = Peserta::create([
                'nama' => "Peserta Exam {$i}",
                'jenis_kelamin' => 'L',
                'email' => "peserta{$i}." . uniqid() . '@ptuji.test',
                'no_hp' => '0812000000' . $i,
                'perusahaan_key' => $perusahaan->id,
            ]);

            Registrasi::create([
                'id_rkm' => $rkm->id,
                'id_peserta' => $peserta->id,
                'id_materi' => $materi->id,
                'id_instruktur' => 'INS1',
                'id_sales' => 'SL1',
            ]);

            $pesertas[] = $peserta;
        }

        return compact('perusahaan', 'materi', 'rkm', 'pesertas');
    }

    private function createExam(RKM $rkm, Materi $materi, Perusahaan $perusahaan, array $overrides = []): eksam
    {
        return eksam::create(array_merge([
            'tanggal_pengajuan' => now()->toDateString(),
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'invoice' => 'INV-TEST-' . uniqid(),
            'id_rkm' => (string) $rkm->id,
            'materi' => $materi->nama_materi,
            'perusahaan' => $perusahaan->nama_perusahaan,
            'mata_uang' => 'Dollar',
            'harga' => 250,
            'kurs' => 16000,
            'biaya_admin' => 25,
            'kurs_dollar' => 16000,
            'harga_rupiah' => 4400000,
            'pax' => 1,
            'total_pax' => 1,
            'total' => 4400000,
            'kode_exam' => 'EX-TEST-01',
            'status' => '1',
        ], $overrides));
    }

    public function test_assign_peserta_exam_enforces_permissions_pax_limit_and_syncs_total_pax(): void
    {
        $fixture = $this->createRkmWithParticipants(3, '1');
        $exam = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'pax' => 1,
            'total_pax' => 1,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ]);

        $unauthorized = $this->createEmployeeUser('exam_unauth_' . uniqid(), 'Office Boy');
        $tsUser = $this->createEmployeeUser(
            'exam_ts_' . uniqid(),
            'Technical Support',
            null,
            ['Daftar Peserta Exam', 'Fitur Penilaian Exam']
        );

        // User tanpa permission ditolak 403 di seluruh endpoint terkait
        $this->asUser($unauthorized)->get('/exam-operasional')->assertForbidden();
        $this->asUser($unauthorized)->get('/exam-operasional/data')->assertForbidden();
        $this->asUser($unauthorized)->get("/daftar-peserta-exam/create/{$exam->id}")->assertForbidden();
        $this->asUser($unauthorized)->post('/daftar-peserta-exam/store', ['id_exam' => $exam->id])->assertForbidden();
        $this->asUser($unauthorized)->post("/exam/{$exam->id}/update-tanggal", [
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
        ])->assertForbidden();
        $this->asUser($unauthorized)->get('/rekap-penilaian-exam')->assertForbidden();
        $this->asUser($unauthorized)->get('/rekap-penilaian-exam/data')->assertForbidden();

        // TS dapat mengakses halaman Operasional Exam & Assign Peserta
        $this->asUser($tsUser)
            ->get('/exam-operasional')
            ->assertOk()
            ->assertSee('Operasional Exam');

        $this->asUser($tsUser)
            ->get("/daftar-peserta-exam/create/{$exam->id}")
            ->assertOk()
            ->assertSee($fixture['pesertas'][0]->email);

        // TS gagal assign 2 peserta karena kuota exam hanya 1 pax (walau RKM 3 pax)
        $this->asUser($tsUser)
            ->post('/daftar-peserta-exam/store', [
                'id_exam' => $exam->id,
                'peserta_id' => [$fixture['pesertas'][0]->id, $fixture['pesertas'][1]->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, registexam::where('id_exam', $exam->id)->count());

        // TS berhasil assign tepat 1 peserta sekaligus set tanggal mulai & selesai -> kembali ke /exam-operasional
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $this->asUser($tsUser)
            ->post('/daftar-peserta-exam/store', [
                'id_exam' => $exam->id,
                'peserta_id' => [$fixture['pesertas'][0]->id],
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $today,
            ])
            ->assertRedirect(route('exam.operasional'))
            ->assertSessionHas('success');

        $exam->refresh();
        $this->assertSame(0, (int) $exam->total_pax);
        $this->assertSame($today, $exam->tanggal_mulai->format('Y-m-d'));
        $this->assertSame($today, $exam->tanggal_selesai->format('Y-m-d'));
        $this->assertSame(1, registexam::where('id_exam', $exam->id)->count());

        // TS & Admin Holding dapat update tanggal via AJAX JSON dari /exam-operasional
        $tomorrow = Carbon::tomorrow('Asia/Jakarta')->toDateString();
        $this->asUser($tsUser)
            ->postJson("/exam/{$exam->id}/update-tanggal", [
                'tanggal_mulai' => $today,
                'tanggal_selesai' => $tomorrow,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tanggal_selesai', $tomorrow);

        $this->assertSame($tomorrow, $exam->fresh()->tanggal_selesai->format('Y-m-d'));

        // Verifikasi endpoint /exam-operasional/data memfilter status dengan benar
        $adminHolding = $this->createEmployeeUser(
            'exam_ah_' . uniqid(),
            'Admin Holding',
            null,
            ['Daftar Peserta Exam']
        );

        $examBelumSiap = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'kode_exam' => 'EX-BELUM-SET',
            'pax' => 1,
            'total_pax' => 1,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ]);

        $aktifData = $this->asUser($adminHolding)
            ->getJson('/exam-operasional/data?status_filter=aktif_hari_ini')
            ->assertOk()
            ->json('data');
        $aktifIds = collect($aktifData)->pluck('id')->all();
        $this->assertContains($exam->id, $aktifIds);
        $this->assertNotContains($examBelumSiap->id, $aktifIds);

        $belumJadwalData = $this->asUser($adminHolding)
            ->getJson('/exam-operasional/data?status_filter=belum_jadwal')
            ->assertOk()
            ->json('data');
        $belumJadwalIds = collect($belumJadwalData)->pluck('id')->all();
        $this->assertContains($examBelumSiap->id, $belumJadwalIds);
        $this->assertNotContains($exam->id, $belumJadwalIds);
    }

    public function test_m2m_api_verifies_assigned_participant_prevents_pii_leak_duplicates_and_locked_uncheck(): void
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();
        $fixture = $this->createRkmWithParticipants(3, '0'); // Exam Kondisional (exam = '0')
        $exam = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'pax' => 1,
            'total_pax' => 0,
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
        ]);

        $assignedPeserta = $fixture['pesertas'][0];
        $otherRkmPeserta = $fixture['pesertas'][1];

        $registExam = registexam::create([
            'id_exam' => $exam->id,
            'id_peserta' => $assignedPeserta->id,
            'email' => $assignedPeserta->email,
            'kode_exam' => $exam->kode_exam,
            'tanggal_exam' => $today,
            'pukul' => '09:00',
        ]);

        DokumentasiExam::create([
            'id_registrasi' => $registExam->id,
            'nama_exam' => $fixture['materi']->nama_materi,
            'tanggal_pelaksanaan' => $today,
        ]);

        // Tanpa Basic Auth ditolak 401
        $this->postJson('/api/penilaian-exam/cek-email', ['email' => $assignedPeserta->email])
            ->assertStatus(401);

        // Peserta lain di RKM yang sama tapi TIDAK di-assign exam ditolak 404
        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/cek-email', ['email' => $otherRkmPeserta->email])
            ->assertStatus(404)
            ->assertJsonPath('code', 'not_found');

        // Peserta yang di-assign berhasil dan response tidak membocorkan data sensitif (NPWP, harga, invoice)
        $cekResponse = $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/cek-email', ['email' => strtoupper($assignedPeserta->email)])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id_registexam', $registExam->id)
            ->assertJsonPath('data.0.id_exam', $exam->id)
            ->assertJsonPath('data.0.id_rkm', $fixture['rkm']->id);

        $firstItem = $cekResponse->json('data.0');
        $this->assertArrayNotHasKey('npwp', $firstItem);
        $this->assertArrayNotHasKey('harga_jual', $firstItem);
        $this->assertArrayNotHasKey('invoice', $firstItem);
        $this->assertArrayNotHasKey('total', $firstItem);
        $this->assertStringNotContainsString('01.999.888.7-123.000', $cekResponse->getContent());

        // Peserta lain mencoba memakai id_registexam milik peserta 1 -> ditolak 403 email_mismatch
        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/store', [
                'email' => $otherRkmPeserta->email,
                'id_registexam' => $registExam->id,
                'nilai_emote' => 1,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'email_mismatch');

        // Peserta 1 submit feedback berhasil
        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/store', [
                'email' => $assignedPeserta->email,
                'id_registexam' => $registExam->id,
                'nilai_emote' => 4,
                'komentar' => 'Proktor sangat membantu dan ruangan nyaman.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('penilaian_exams', [
            'id_rkm' => $fixture['rkm']->id,
            'id_exam' => $exam->id,
            'id_registexam' => $registExam->id,
            'nilai_emote' => 4,
            'komentar' => 'Proktor sangat membantu dan ruangan nyaman.',
        ]);

        // Submit kedua oleh peserta yang sama ditolak 409 already_submitted
        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/store', [
                'email' => $assignedPeserta->email,
                'id_registexam' => $registExam->id,
                'nilai_emote' => 3,
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'already_submitted');

        // Cek email ulang setelah submit -> 409 already_submitted
        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/cek-email', ['email' => $assignedPeserta->email])
            ->assertStatus(409)
            ->assertJsonPath('code', 'already_submitted');

        // TS tidak boleh uncheck peserta yang sudah mengisi feedback exam
        $tsUser = $this->createEmployeeUser('exam_ts_lock_' . uniqid(), 'Technical Support', null, ['Daftar Peserta Exam']);
        $this->asUser($tsUser)
            ->post('/daftar-peserta-exam/store', [
                'id_exam' => $exam->id,
                'peserta_id' => [],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('registexams', ['id' => $registExam->id]);
    }

    public function test_m2m_api_rejects_exam_outside_active_schedule(): void
    {
        $yesterday = Carbon::yesterday('Asia/Jakarta')->toDateString();
        $fixture = $this->createRkmWithParticipants(1, '1');
        $exam = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'pax' => 1,
            'tanggal_mulai' => $yesterday,
            'tanggal_selesai' => $yesterday,
        ]);

        $peserta = $fixture['pesertas'][0];
        $registExam = registexam::create([
            'id_exam' => $exam->id,
            'id_peserta' => $peserta->id,
            'email' => $peserta->email,
            'kode_exam' => $exam->kode_exam,
            'tanggal_exam' => $yesterday,
            'pukul' => '09:00',
        ]);

        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/cek-email', ['email' => $peserta->email])
            ->assertStatus(404)
            ->assertJsonPath('code', 'not_found');

        $this->withHeaders($this->basicAuthHeaders())
            ->postJson('/api/penilaian-exam/store', [
                'email' => $peserta->email,
                'id_registexam' => $registExam->id,
                'nilai_emote' => 4,
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'outside_schedule');
    }

    public function test_rekap_includes_conditional_exam_zero_respondents_and_multi_exam_rkm(): void
    {
        $today = Carbon::today('Asia/Jakarta');
        $fixture = $this->createRkmWithParticipants(3, '0'); // exam = '0' (Kondisional)

        // 1 RKM dengan 2 eksam berbeda di bulan ini
        $examA = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'kode_exam' => 'EX-MULTI-A',
            'pax' => 2,
            'tanggal_mulai' => $today->toDateString(),
            'tanggal_selesai' => $today->toDateString(),
        ]);

        $examB = $this->createExam($fixture['rkm'], $fixture['materi'], $fixture['perusahaan'], [
            'kode_exam' => 'EX-MULTI-B',
            'pax' => 1,
            'tanggal_mulai' => $today->toDateString(),
            'tanggal_selesai' => $today->toDateString(),
        ]);

        $regA = registexam::create([
            'id_exam' => $examA->id,
            'id_peserta' => $fixture['pesertas'][0]->id,
            'email' => $fixture['pesertas'][0]->email,
            'kode_exam' => $examA->kode_exam,
            'tanggal_exam' => $today->toDateString(),
            'pukul' => '10:00',
        ]);

        registexam::create([
            'id_exam' => $examB->id,
            'id_peserta' => $fixture['pesertas'][1]->id,
            'email' => $fixture['pesertas'][1]->email,
            'kode_exam' => $examB->kode_exam,
            'tanggal_exam' => $today->toDateString(),
            'pukul' => '11:00',
        ]);

        PenilaianExam::create([
            'id_rkm' => $fixture['rkm']->id,
            'id_exam' => $examA->id,
            'id_registexam' => $regA->id,
            'nilai_emote' => 4,
            'komentar' => 'Koneksi stabil dan ruangan tenang',
        ]);

        $gmUser = $this->createEmployeeUser('exam_gm_' . uniqid(), 'GM', null, ['Fitur Penilaian Exam']);

        $response = $this->asUser($gmUser)
            ->getJson('/rekap-penilaian-exam/data?tahun=' . $today->year . '&bulan=' . $today->month)
            ->assertOk();

        $rows = collect($response->json('data'))->keyBy('id');

        $this->assertTrue($rows->has($examA->id), 'Exam A (exam=0) harus tampil di Rekap');
        $this->assertTrue($rows->has($examB->id), 'Exam B (0 responden, multi-exam RKM) harus tampil di Rekap');

        $this->assertSame(1, $rows[$examA->id]['total_responden']);
        $this->assertSame(1, $rows[$examA->id]['peserta_diassign']);
        $this->assertEquals(4, $rows[$examA->id]['rata_rata']);
        $this->assertSame(
            'Koneksi stabil dan ruangan tenang',
            $rows[$examA->id]['detail']['komentar_list'][0]['komentar']
        );
        $this->assertArrayNotHasKey('nama_peserta', $rows[$examA->id]['detail']['komentar_list'][0]);

        $this->assertSame(0, $rows[$examB->id]['total_responden']);
        $this->assertSame(1, $rows[$examB->id]['peserta_diassign']);
        $this->assertEquals(0, $rows[$examB->id]['rata_rata']);
    }

    public function test_technical_support_kpi_detail_is_consistent_with_session_average_and_excludes_soft_deleted_rkm(): void
    {
        $testYear = now()->year + 2; // tahun terisolasi dari data historis lokal
        $sessionTime = Carbon::create($testYear, 6, 15, 10, 0, 0, 'Asia/Jakarta');

        $activeFixture = $this->createRkmWithParticipants(3, '1');
        $deletedFixture = $this->createRkmWithParticipants(1, '1');

        // Sesi aktif: nilai [4, 4, 3] => AVG = 3.67 >= 3.5 (100% qualified)
        foreach ([4, 4, 3] as $score) {
            $p = PenilaianExam::create([
                'id_rkm' => $activeFixture['rkm']->id,
                'nilai_emote' => $score,
            ]);
            $p->timestamps = false;
            $p->created_at = $sessionTime;
            $p->updated_at = $sessionTime;
            $p->save();
        }

        // Sesi RKM yang di-soft-delete: nilai [1] => harus diabaikan
        $pDel = PenilaianExam::create([
            'id_rkm' => $deletedFixture['rkm']->id,
            'nilai_emote' => 1,
        ]);
        $pDel->timestamps = false;
        $pDel->created_at = $sessionTime;
        $pDel->updated_at = $sessionTime;
        $pDel->save();
        $deletedFixture['rkm']->delete();

        $itemDetail = (object) [
            'id' => 999999,
            'detailTargetKPI' => collect([(object) [
                'nilai_target' => 90,
                'detail_jangka' => (string) $testYear,
            ]]),
        ];

        $service = new TechnicalSupportKPIService();
        $progress = $service->calculateKualitasLayananExam($itemDetail, null);
        $detail = $service->calculateKualitasLayananExamDetail($itemDetail, null);

        $this->assertEquals(100.0, $progress);
        $this->assertEquals(100.0, $detail['progress']);
        $this->assertSame(['above' => 1, 'below' => 0], $detail['pie_chart']);
        $this->assertEquals(100.0, $detail['monthly_data'][$testYear . '-06']);
        $this->assertEquals(100.0, $detail['daily_breakdown_per_month'][$testYear . '-06'][$testYear . '-06-15']);
    }
}
