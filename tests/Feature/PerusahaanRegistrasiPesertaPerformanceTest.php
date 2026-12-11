<?php

namespace Tests\Feature;

use App\Http\Controllers\RegistrasiController;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

class PerusahaanRegistrasiPesertaPerformanceTest extends TestCase
{
    private function getActiveUserByJabatan(string $jabatan): User
    {
        $user = User::with('karyawan')
            ->where('status_akun', '1')
            ->where('username', '!=', '')
            ->where('jabatan', $jabatan)
            ->whereHas('karyawan', fn ($q) => $q->where('status_aktif', '1'))
            ->first();

        if (!$user) {
            $user = User::where('status_akun', '1')
                ->where('username', '!=', '')
                ->where('jabatan', $jabatan)
                ->first();
        }

        $this->assertNotNull($user, "User aktif dengan jabatan {$jabatan} tidak ditemukan.");

        return $user;
    }

    private function getGmUser(): User
    {
        $user = User::with('karyawan')
            ->where('username', 'hani')
            ->where('status_akun', '1')
            ->first();

        return $user ?? $this->getActiveUserByJabatan('GM');
    }

    private function authenticatedRequest(User $user)
    {
        return $this->actingAs($user)->withSession(['last_activity' => time()]);
    }

    public function test_performance_indexes_exist_in_mysql(): void
    {
        $expectedIndexes = [
            ['pesertas', 'idx_pesertas_perusahaan_key'],
            ['r_k_m_s', 'idx_rkms_perusahaan_deleted'],
            ['peluangs', 'idx_peluangs_id_contact'],
            ['souvenirpesertas', 'idx_souvenirpesertas_regist_souvenir'],
            ['souvenirpesertas', 'idx_souvenirpesertas_souvenir_regist'],
            ['registrasis', 'idx_registrasis_id_materi'],
            ['perusahaans', 'idx_perusahaans_nama'],
        ];

        $database = DB::getDatabaseName();
        foreach ($expectedIndexes as [$table, $indexName]) {
            $exists = DB::table('information_schema.statistics')
                ->where('table_schema', $database)
                ->where('table_name', $table)
                ->where('index_name', $indexName)
                ->exists();

            $this->assertTrue($exists, "Index {$table}.{$indexName} harus tersedia.");
        }
    }

    public function test_perusahaan_index_and_server_side_datatable_and_merge_ajax(): void
    {
        $gm = $this->getGmUser();

        // 1. /perusahaan view tidak menjalankan query Perusahaan yang mubazir
        DB::flushQueryLog();
        DB::enableQueryLog();
        $viewResponse = $this->authenticatedRequest($gm)->get('/perusahaan');
        $viewQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $viewResponse->assertOk();
        $html = $viewResponse->getContent();
        $this->assertStringContainsString('"serverSide": true', $html);
        $this->assertStringContainsString("mode: 'merge'", $html);

        $perusahaanQueries = array_filter(
            $viewQueries,
            fn ($q) => stripos($q['query'], 'from `perusahaans`') !== false
        );
        $this->assertCount(0, $perusahaanQueries, 'PerusahaanController::index() tidak boleh query tabel perusahaans.');

        // 2. Server-side DataTable page 1 (tanpa PII karyawan)
        $apiResponse = $this->authenticatedRequest($gm)->getJson('/getPerusahaanall?draw=1&start=0&length=25');
        $apiResponse->assertOk()
            ->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data' => [
                    '*' => [
                        'id',
                        'nama_perusahaan',
                        'kategori_perusahaan',
                        'lokasi',
                        'sales_key',
                        'status',
                        'rkms_count',
                        'peserta_count',
                        'contacts_count',
                        'peluang_count',
                        'isDuplicate',
                    ],
                ],
            ]);

        $payload = $apiResponse->json();
        $this->assertLessThanOrEqual(25, count($payload['data']));
        $this->assertGreaterThan(0, $payload['recordsTotal']);

        $firstRow = $payload['data'][0] ?? [];
        $this->assertArrayNotHasKey('karyawan', $firstRow, 'Payload perusahaan tidak boleh membuang PII karyawan.');
        $this->assertStringNotContainsString('alamat_lengkap', $apiResponse->getContent());

        // 3. Server-side search
        $searchResponse = $this->authenticatedRequest($gm)
            ->getJson('/getPerusahaanall?draw=2&start=0&length=25&search[value]=bank');
        $searchResponse->assertOk();
        $this->assertGreaterThan(0, $searchResponse->json('recordsFiltered'));
        $this->assertLessThan($payload['recordsTotal'], $searchResponse->json('recordsFiltered'));

        // 4. Select2 AJAX merge mode
        $mergeResponse = $this->authenticatedRequest($gm)
            ->getJson('/getPerusahaanall?mode=merge&q=bank&page=1');
        $mergeResponse->assertOk()
            ->assertJsonStructure([
                'results' => ['*' => ['id', 'text']],
                'pagination' => ['more'],
            ]);
    }

    public function test_perusahaan_datas_eliminates_n_plus_one_and_sop_uses_cache(): void
    {
        $gm = $this->getGmUser();

        // 1. /datarkm/2026/08 harus bebas N+1 (dulu 161 query, sekarang <= 12 termasuk auth/session)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $datasResponse = $this->authenticatedRequest($gm)->getJson('/datarkm/2026/08');
        $datasQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $datasResponse->assertOk()
            ->assertJsonStructure(['data']);
        $this->assertLessThanOrEqual(15, count($datasQueries), 'Endpoint /datarkm tidak boleh mengalami N+1 query.');

        // 2. sop.perusahaan.index menggunakan cache untuk opsi filter
        Cache::forget('perusahaan:sop_filter_options');
        $coldResponse = $this->authenticatedRequest($gm)->get(route('sop.perusahaan.index'));
        $coldResponse->assertOk();
        $this->assertTrue(Cache::has('perusahaan:sop_filter_options'));

        // 3. /perusahaan/{id} tetap render normal
        $firstPerusahaanId = Perusahaan::value('id');
        $this->assertNotNull($firstPerusahaanId);
        $showResponse = $this->authenticatedRequest($gm)->get("/perusahaan/{$firstPerusahaanId}");
        $showResponse->assertOk();
    }

    public function test_registrasi_index_search_and_export_query_without_blob_or_n_plus_one(): void
    {
        $gm = $this->getGmUser();

        // 1. /registrasi renders cleanly
        $this->authenticatedRequest($gm)->get('/registrasi')->assertOk();

        // 2. /getRegistrasiall search fast & bounded query count
        DB::flushQueryLog();
        DB::enableQueryLog();
        $searchResponse = $this->authenticatedRequest($gm)
            ->getJson('/getRegistrasiall?draw=2&start=0&length=25&search[value]=bank');
        $searchQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $searchResponse->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $this->assertGreaterThan(0, $searchResponse->json('recordsFiltered'));
        $this->assertLessThanOrEqual(22, count($searchQueries));
        $this->assertStringNotContainsString('blob_foto', $searchResponse->getContent());

        // 3. Registrasi export query + formatting bebas N+1 dan tidak memuat MEDIUMBLOB blob_foto
        $controller = new RegistrasiController();
        $buildMethod = new ReflectionMethod(RegistrasiController::class, 'buildExportQuery');
        $buildMethod->setAccessible(true);
        $formatMethod = new ReflectionMethod(RegistrasiController::class, 'formatExportRows');
        $formatMethod->setAccessible(true);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $rows = $buildMethod->invoke($controller, null)->get();
        $formatted = $formatMethod->invoke($controller, $rows);
        $exportQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(12, count($exportQueries), 'Export registrasi tidak boleh mengalami N+1 query.');
        $this->assertSame($rows->count(), count($formatted));

        foreach ($rows as $row) {
            if ($row->souvenirpeserta && $row->souvenirpeserta->souvenir) {
                $this->assertArrayNotHasKey(
                    'blob_foto',
                    $row->souvenirpeserta->souvenir->getAttributes(),
                    'Export registrasi tidak boleh mengambil kolom blob_foto.'
                );
                break;
            }
        }

        // 4. PDF Blade template bebas CDN eksternal dan aman untuk relasi null
        $pdfHtml = view('exports.registrasi-pdf', ['registrasi' => $rows->take(5)])->render();
        $this->assertStringNotContainsString('stackpath.bootstrapcdn.com', $pdfHtml);
        $this->assertStringContainsString('Data Registrasi', $pdfHtml);
    }

    public function test_peserta_index_create_server_side_scoping_and_detail_contract(): void
    {
        $gm = $this->getGmUser();

        // 1. /peserta & /peserta/create tidak menjalankan query penuh yang tidak dipakai
        DB::flushQueryLog();
        DB::enableQueryLog();
        $indexResponse = $this->authenticatedRequest($gm)->get('/peserta');
        $indexQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $indexResponse->assertOk();
        $this->assertStringContainsString('"serverSide": true', $indexResponse->getContent());
        $pesertaIndexQueries = array_filter(
            $indexQueries,
            fn ($q) => stripos($q['query'], 'from `pesertas`') !== false
        );
        $this->assertCount(0, $pesertaIndexQueries, 'PesertaController::index() tidak boleh query tabel pesertas.');

        $pesertaCreator = User::permission('Create Peserta')
            ->where('status_akun', '1')
            ->where('username', '!=', '')
            ->first() ?? $gm;

        DB::flushQueryLog();
        DB::enableQueryLog();
        $createResponse = $this->authenticatedRequest($pesertaCreator)->get('/peserta/create');
        $createQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $createResponse->assertOk();
        $perusahaanCreateQueries = array_filter(
            $createQueries,
            fn ($q) => stripos($q['query'], 'from `perusahaans`') !== false
        );
        $this->assertCount(0, $perusahaanCreateQueries, 'PesertaController::create() tidak boleh memuat Perusahaan::all().');

        // 2. GM server-side DataTable
        $gmResponse = $this->authenticatedRequest($gm)->getJson('/getPesertaall?draw=1&start=0&length=25');
        $gmResponse->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        $gmTotal = $gmResponse->json('recordsTotal');
        $this->assertGreaterThan(0, $gmTotal);
        $this->assertLessThanOrEqual(25, count($gmResponse->json('data')));

        // 3. Sales server-side scoping
        $sales = User::where('jabatan', 'Sales')
            ->where('status_akun', '1')
            ->where('username', '!=', '')
            ->whereNotNull('id_sales')
            ->first();

        if ($sales) {
            $salesResponse = $this->authenticatedRequest($sales)->getJson('/getPesertaall?draw=1&start=0&length=25');
            $salesResponse->assertOk();
            $this->assertLessThan($gmTotal, $salesResponse->json('recordsTotal'));
            foreach ($salesResponse->json('data') as $row) {
                $this->assertSame($sales->id_sales, $row['perusahaan']['sales_key'] ?? null);
            }
        }

        // 4. Instruktur server-side scoping
        $instruktur = User::where('jabatan', 'Instruktur')
            ->where('status_akun', '1')
            ->where('username', '!=', '')
            ->whereNotNull('id_instruktur')
            ->first();

        if ($instruktur) {
            $instResponse = $this->authenticatedRequest($instruktur)->getJson('/getPesertaall?draw=1&start=0&length=25');
            $instResponse->assertOk();
            $this->assertLessThan($gmTotal, $instResponse->json('recordsTotal'));
        }

        // 5. Role non-whitelist tidak menjalankan query pesertas sama sekali
        $nonAllowed = User::whereNotIn('jabatan', [
            'GM', 'Sales', 'Instruktur', 'Office Manager', 'Koordinator Office',
            'Finance & Accounting', 'Customer Care', 'Customer Service',
            'Education Manager', 'SPV Sales', 'HRD', 'Programmer',
            'Adm Sales', 'Direktur Utama', 'Direktur',
        ])->where('status_akun', '1')->where('username', '!=', '')->first();

        if ($nonAllowed) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $unauthResponse = $this->authenticatedRequest($nonAllowed)->getJson('/getPesertaall?draw=1&start=0&length=25');
            $unauthQueries = DB::getQueryLog();
            DB::disableQueryLog();

            $unauthResponse->assertOk()
                ->assertJsonPath('recordsTotal', 0)
                ->assertJsonPath('data', []);
            $pesertaQueries = array_filter(
                $unauthQueries,
                fn ($q) => stripos($q['query'], 'from `pesertas`') !== false
            );
            $this->assertCount(0, $pesertaQueries);
        }

        // 6. getPesertaById tetap menyertakan kategori_perusahaan & lokasi untuk modal registexam
        $pesertaWithPerusahaan = Peserta::whereHas('perusahaan')->first();
        if ($pesertaWithPerusahaan) {
            $detailResponse = $this->authenticatedRequest($gm)
                ->getJson("/getPesertaById/{$pesertaWithPerusahaan->id}");
            $detailResponse->assertOk()
                ->assertJsonStructure([
                    'success',
                    'data' => [
                        'id',
                        'nama',
                        'perusahaan' => ['id', 'nama_perusahaan', 'kategori_perusahaan', 'lokasi'],
                    ],
                ]);
        }

        // 7. Peserta PDF Blade template bebas CDN eksternal & aman untuk relasi null
        $samplePesertas = Peserta::with('perusahaan:id,nama_perusahaan')->take(5)->get();
        $pdfHtml = view('exports.peserta-pdf', ['dataPeserta' => $samplePesertas])->render();
        $this->assertStringNotContainsString('stackpath.bootstrapcdn.com', $pdfHtml);
        $this->assertStringContainsString('Data Peserta', $pdfHtml);
    }
}
