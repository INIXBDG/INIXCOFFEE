<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CacheRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardPerformanceAndModalTest extends TestCase
{
    private function getTestUser(): User
    {
        $user = User::with('karyawan')
            ->where('status_akun', '1')
            ->where('username', '!=', '')
            ->whereHas('karyawan', fn ($q) => $q->where('status_aktif', '1'))
            ->first();
        $this->assertNotNull($user, 'Harus ada minimal satu user aktif dengan relasi karyawan aktif di database.');

        return $user;
    }

    private function authenticatedRequest(User $user)
    {
        return $this->actingAs($user)->withSession(['last_activity' => time()]);
    }

    public function test_home_page_lazy_loads_dashboard_partial_and_configures_loading_modal(): void
    {
        $user = $this->getTestUser();

        $response = $this->authenticatedRequest($user)->get('/home');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('id="loadingModal"', $html);
        $this->assertStringContainsString('data-bs-backdrop="static"', $html);
        $this->assertStringContainsString('id="dashboard-content"', $html);
        $this->assertStringNotContainsString('id="totalSalesDisplay"', $html, 'Dashboard partial tidak boleh di-render eager di /home.');
    }

    public function test_dashboard_partial_has_valid_unique_ids_and_default_active_tab(): void
    {
        $user = $this->getTestUser();

        $response = $this->authenticatedRequest($user)->get('/partials/dashboard');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('id="totalSalesDisplay"', $html);
        $this->assertStringContainsString('id="totalProjectDisplay"', $html);
        $this->assertStringContainsString('class="nav-link active" id="inix-tab"', $html);
        $this->assertStringContainsString('class="tab-pane fade show active" id="inix-tab-pane"', $html);

        // Pastikan tidak ada duplikasi ID yang merusak Bootstrap Tabs & Chart.js
        $this->assertSame(1, substr_count($html, 'id="pills-totalMateri"'));
        $this->assertSame(1, substr_count($html, 'id="totalMateriChart"'));
        $this->assertSame(1, substr_count($html, 'id="sla-digital-container"'));
        $this->assertSame(1, substr_count($html, 'id="uptime-presentase-container"'));
        $this->assertSame(0, substr_count($html, 'id="pills-tab"'));
        $this->assertStringNotContainsString('position-relatived-flex', $html);
    }

    public function test_chart_controller_endpoints_return_expected_shapes_without_pii_leaks(): void
    {
        $user = $this->getTestUser();
        $year = now()->year;
        Cache::forget(CacheRegistry::rkmKey("dashboard:tab_inix:{$year}"));

        DB::flushQueryLog();
        DB::enableQueryLog();

        $tabInix = $this->authenticatedRequest($user)->getJson("/getTabInix/{$year}");
        $queriesUsed = count(DB::getQueryLog());

        $tabInix->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'tahun',
                    'total_kelas',
                    'jumlah_peserta',
                    'offline',
                    'virtual',
                    'ratarata_kelas_perbulan',
                    'jumlah_peserta_perbulan',
                    'ratarata_feedback' => ['materi', 'pelayanan', 'fasilitas', 'instruktur'],
                    'sales_terbaik',
                    'instruktur_terbaik',
                    'keterlambatan',
                    'top_kelas',
                ],
            ]);

        $this->assertLessThanOrEqual(16, $queriesUsed, "getTabInix cold query count terlalu tinggi: {$queriesUsed}");

        // Pastikan PII sensitif karyawan tidak bocor di payload dashboard
        $inixJson = $tabInix->getContent();
        $this->assertStringNotContainsString('"alamat_lengkap"', $inixJson);
        $this->assertStringNotContainsString('"tanggal_lahir"', $inixJson);
        $this->assertStringNotContainsString('"whatsapp"', $inixJson);

        // Verifikasi endpoint ChartController lainnya
        $this->authenticatedRequest($user)->getJson("/getPerSalesPerTahun/{$year}")->assertOk()->assertJsonPath('success', true);
        $this->authenticatedRequest($user)->getJson("/getPerSalesPerQuartal/{$year}")->assertOk()->assertJsonPath('success', true);
        $this->authenticatedRequest($user)->getJson("/getAnalisisMarginByYear/{$year}")->assertOk()->assertJsonPath('success', true);
        $this->authenticatedRequest($user)->getJson("/getSouvenirYearly/{$year}")->assertOk()->assertJsonPath('success', true);

        $absensiYearly = $this->authenticatedRequest($user)->getJson("/getAbsensiYearly/{$year}");
        $absensiYearly->assertOk()->assertJsonPath('success', true);
        $this->assertStringNotContainsString('"alamat_lengkap"', $absensiYearly->getContent());

        $absenPerbulan = $this->authenticatedRequest($user)->getJson("/getAbsenPerbulan/{$year}/All");
        $absenPerbulan->assertOk();
        $this->assertStringNotContainsString('"alamat_lengkap"', $absenPerbulan->getContent());

        $this->authenticatedRequest($user)->getJson("/getTotalMengajarPerbulan/{$year}/1")->assertOk();
        $this->authenticatedRequest($user)->getJson("/getTotalMateriPerbulan/{$year}/All")->assertOk();
        $this->authenticatedRequest($user)->getJson("/getTotalMengajarPerJenisMateriPerTahun/{$year}/All")->assertOk();
    }

    public function test_itsm_dashboard_endpoints_support_both_numeric_and_year_month_filters(): void
    {
        $user = $this->getTestUser();
        $year = now()->year;

        $this->authenticatedRequest($user)->getJson('/list-bulan')->assertOk();
        $this->authenticatedRequest($user)->getJson('/jumlah-pic')->assertOk()->assertJsonStructure(['labels', 'values']);
        $this->authenticatedRequest($user)->getJson('/ticketing-data')->assertOk()->assertJsonStructure(['labels', 'values']);
        $this->authenticatedRequest($user)->getJson('/rerata-durasi-data')->assertOk()->assertJsonStructure(['labels', 'values']);
        $this->authenticatedRequest($user)
            ->getJson("/rerata-ketepatan-response-data?tahun={$year}&filterMonthKetepatan={$year}-01")
            ->assertOk()
            ->assertJsonStructure(['labels', 'values', 'tahun', 'bulan']);
    }
}
