<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityInstruktur;
use App\Models\dbklien;
use App\Models\Inventaris;
use App\Models\jabatan;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\Nilaifeedback;
use App\Models\Perusahaan;
use App\Models\Peserta;
use App\Models\Registrasi;
use App\Models\RekomendasiLanjutan;
use App\Models\RKM;
use App\Models\User;
use App\Support\CacheRegistry;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class apiController extends Controller
{
    public function getFeedbacks()
    {
        $year = Carbon::now()->year;
        $sortedFeedbacks = Cache::remember("api:feedbacks:{$year}", now()->addMinutes(5), function () use ($year) {
            $yearStart = Carbon::create($year, 1, 1)->startOfYear();
            $yearEnd = $yearStart->copy()->endOfYear();

            $feedbacks = Nilaifeedback::with(['rkm.materi']) // Eager load materi sekaligus
                ->has('rkm') // Hanya ambil data yang relasi RKM-nya tidak null
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->get();

            $groupedFeedbacks = $feedbacks->groupBy(function ($feedback) {
                return
                    ($feedback->rkm->materi->nama_materi ?? '-') . '/' .
                    $feedback->rkm->tanggal_awal . '/' .
                    $feedback->rkm->instruktur_key;
            });

            $averageFeedbacks = [];

            foreach ($groupedFeedbacks as $feedbackGroup) {
                $first = $feedbackGroup->first();

                $materi_key     = $first->rkm->materi_key;
                $nama_materi    = $first->rkm->materi->nama_materi ?? '-';
                $instruktur_key = $first->rkm->instruktur_key;
                $sales_key      = $first->rkm->sales_key;
                $created_at     = $first->created_at;

                $tanggal_awal = Carbon::parse($first->rkm->tanggal_awal)->format('Y-m-d');
                $tanggal_akhir = $first->rkm->tanggal_akhir;

                $totalFeedbacks = $feedbackGroup->count();

                $groups = [
                    'M'   => ['M1', 'M2', 'M3', 'M4'],
                    'P'   => ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8'],
                    'F'   => ['F1', 'F2', 'F3', 'F4', 'F5'],
                    'I'   => ['I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8'],
                    'Ib'  => ['I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'],
                    'Ias' => ['I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'],
                ];

                $result = [];

                foreach ($groups as $groupName => $fields) {
                    $totalGroupScore = 0.0;
                    $totalGroupCount = 0;

                    foreach ($fields as $field) {
                        $validValues = $feedbackGroup
                            ->filter(fn ($item) => $field !== 'P8' || Nilaifeedback::supportsP8($item->rkm))
                            ->pluck($field)
                            ->filter(fn ($v) => !is_null($v) && $v !== '' && is_numeric($v))
                            ->map(fn ($v) => (float) $v);

                        $fieldCount = $validValues->count();
                        if ($fieldCount > 0) {
                            $fieldTotal = $validValues->sum();
                            $result["average{$field}"] = round($fieldTotal / $fieldCount, 2);

                            $totalGroupScore += $fieldTotal;
                            $totalGroupCount += $fieldCount;
                        }
                    }

                    $result["average{$groupName}"] = $totalGroupCount > 0
                        ? round($totalGroupScore / $totalGroupCount, 1)
                        : 0;
                }

                $averageFeedbacks[] = array_merge([
                    'nama_materi'    => $nama_materi,
                    'materi_key'     => $materi_key,
                    'instruktur_key' => $instruktur_key,
                    'sales_key'      => $sales_key,
                    'tanggal_awal'   => $tanggal_awal,
                    'tanggal_akhir'  => $tanggal_akhir,
                    'created_at'     => $created_at,
                ], $result);
            }

            return collect($averageFeedbacks)->sortByDesc('created_at')->values()->all();
        });

        return response()->json([
            'success' => true,
            'message' => 'List Feedbacks',
            'data' => $sortedFeedbacks,
        ]);
    }

    public function getMateri()
    {
        $materi = Materi::cachedAll();

        return response()->json([
            'success' => true,
            'message' => 'List Materi',
            'data' => $materi
        ]);
    }

    public function getMateriInix()
    {
        $groupMateri = Cache::remember(CacheRegistry::materiKey('inix_grouped'), now()->addMinutes(15), function () {
            $materi = Materi::whereIn('tipe_materi', ['Normal', 'Webinar/Workshop'])->get();

            $grouped = $materi->groupBy(fn($item) => $item->kategori_materi)->map(function ($group) {
                return $group->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'nama_materi' => $item->nama_materi,
                        'kategori_materi' => $item->kategori_materi,
                        'kode_materi' => $item->kode_materi ? $item->kode_materi : '-',
                        'vendor' => $item->vendor,
                        'durasi' => $item->durasi,
                        'tipe_materi' => $item->tipe_materi,
                        'status' => $item->status ? $item->status : 'Nonaktif',
                        'deskripsi' => 'test',
                        'harga' => '5000000',
                        'created_at' => $item->created_at,
                        'updated_at' => $item->updated_at,
                    ];
                });
            });

            return json_decode(json_encode($grouped), true);
        });

        return response()->json([
            'success' => true,
            'message' => 'List Materi',
            'data' => $groupMateri
        ]);
    }
    public function getMateriInixByID($id)
    {
        $materi = Materi::findOrFail($id);

        $materiData = [
            'id' => $materi->id,
            'nama_materi' => $materi->nama_materi,
            'kategori_materi' => $materi->kategori_materi,
            'kode_materi' => $materi->kode_materi ? $materi->kode_materi : '-',
            'vendor' => $materi->vendor,
            'durasi' => $materi->durasi,
            'status' => $materi->status ? $materi->status : 'Nonaktif',
            'deskripsi' => 'test',
            'harga' => '5000000',
            'created_at' => $materi->created_at,
            'updated_at' => $materi->updated_at,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Detail Materi',
            'data' => $materiData
        ]);
    }


    public function getMateris()
    {
        $perusahaans = Materi::where('nama_materi', 'LIKE', '%' . request('q') . '%')->where('status', 'Aktif')->paginate(20);
        return response()->json($perusahaans);
    }



    public function getJabatan()
    {
        $materi = jabatan::cachedAll();

        return response()->json([
            'success' => true,
            'message' => 'List Jabatan',
            'data' => $materi
        ]);
    }

    public function getPerusahaanall(Request $request)
    {
        $user = auth()->user();
        $baseQuery = Perusahaan::query()->select([
            'id',
            'nama_perusahaan',
            'kategori_perusahaan',
            'lokasi',
            'sales_key',
            'status',
        ]);

        if ($user) {
            $allowedFullAccessRoles = [
                'Customer Care',
                'Admin Holding',
                'Education Manager',
                'Office Manager',
                'SPV Sales',
                'GM',
                'Koordinator ITSM',
                'Koordinator Office',
                'Adm Sales',
            ];

            if ($user->id_sales !== 'VN' && !in_array($user->jabatan, $allowedFullAccessRoles, true)) {
                $baseQuery->where('sales_key', $user->id_sales);
            }
        }

        // Helper untuk melampirkan 4 count & status duplikat dalam batch GROUP BY (menghindari dependent subquery VARCHAR=BIGINT)
        $attachMetrics = function ($collection) {
            if ($collection->isEmpty()) {
                return $collection;
            }

            $ids = $collection->pluck('id')->all();
            $strIds = array_map('strval', $ids);

            $rkmCounts = DB::table('r_k_m_s')
                ->whereNull('deleted_at')
                ->whereIn('perusahaan_key', $strIds)
                ->select('perusahaan_key', DB::raw('COUNT(*) as cnt'))
                ->groupBy('perusahaan_key')
                ->pluck('cnt', 'perusahaan_key');

            $pesertaCounts = DB::table('pesertas')
                ->whereIn('perusahaan_key', $strIds)
                ->select('perusahaan_key', DB::raw('COUNT(*) as cnt'))
                ->groupBy('perusahaan_key')
                ->pluck('cnt', 'perusahaan_key');

            $contactCounts = DB::table('contacts')
                ->whereIn('id_perusahaan', $ids)
                ->select('id_perusahaan', DB::raw('COUNT(*) as cnt'))
                ->groupBy('id_perusahaan')
                ->pluck('cnt', 'id_perusahaan');

            $peluangCounts = DB::table('peluangs')
                ->whereIn('id_contact', $ids)
                ->select('id_contact', DB::raw('COUNT(*) as cnt'))
                ->groupBy('id_contact')
                ->pluck('cnt', 'id_contact');

            $names = $collection->pluck('nama_perusahaan')->filter()->unique()->values()->all();
            $duplicateLowerNames = [];
            if (!empty($names)) {
                $dupRows = DB::table('perusahaans')
                    ->whereNull('deleted_at')
                    ->whereIn('nama_perusahaan', $names)
                    ->selectRaw('LOWER(nama_perusahaan) as lname, COUNT(*) as cnt')
                    ->groupBy(DB::raw('LOWER(nama_perusahaan)'))
                    ->havingRaw('COUNT(*) > 1')
                    ->pluck('cnt', 'lname');

                foreach ($dupRows as $lname => $cnt) {
                    $duplicateLowerNames[(string) $lname] = true;
                }
            }

            return $collection->map(function ($item) use (
                $rkmCounts,
                $pesertaCounts,
                $contactCounts,
                $peluangCounts,
                $duplicateLowerNames
            ) {
                $idStr = (string) $item->id;
                $lowerName = mb_strtolower((string) $item->nama_perusahaan);

                return [
                    'id' => $item->id,
                    'nama_perusahaan' => $item->nama_perusahaan,
                    'kategori_perusahaan' => $item->kategori_perusahaan,
                    'lokasi' => $item->lokasi,
                    'sales_key' => $item->sales_key,
                    'status' => $item->status,
                    'rkms_count' => (int) ($rkmCounts[$idStr] ?? 0),
                    'peserta_count' => (int) ($pesertaCounts[$idStr] ?? 0),
                    'contacts_count' => (int) ($contactCounts[$item->id] ?? 0),
                    'peluang_count' => (int) ($peluangCounts[$item->id] ?? 0),
                    'isDuplicate' => isset($duplicateLowerNames[$lowerName]),
                ];
            })->values();
        };

        // Mode Select2 AJAX untuk modal Merge Duplikat (ringan, tidak render ribuan <option>)
        if ($request->input('mode') === 'merge') {
            $term = trim((string) $request->input('q', ''));
            $page = max(1, (int) $request->input('page', 1));
            $perPage = 30;
            $mergeQuery = clone $baseQuery;

            if ($term === '') {
                $dupNames = DB::table('perusahaans')
                    ->whereNull('deleted_at')
                    ->selectRaw('LOWER(nama_perusahaan) as lname')
                    ->groupBy(DB::raw('LOWER(nama_perusahaan)'))
                    ->havingRaw('COUNT(*) > 1')
                    ->pluck('lname')
                    ->all();

                if (empty($dupNames)) {
                    return response()->json(['results' => [], 'pagination' => ['more' => false]]);
                }

                $mergeQuery->whereIn(DB::raw('LOWER(nama_perusahaan)'), $dupNames);
            } else {
                $mergeQuery->where(function ($q) use ($term) {
                    $q->where('nama_perusahaan', 'like', "%{$term}%")
                        ->orWhere('lokasi', 'like', "%{$term}%")
                        ->orWhere('sales_key', 'like', "%{$term}%");
                });
            }

            $total = (clone $mergeQuery)->count();
            $rows = $mergeQuery
                ->orderBy('nama_perusahaan', 'asc')
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            $enriched = $attachMetrics($rows);
            $results = $enriched->map(function ($item) {
                $textLokasi = $item['lokasi'] ? ' - ' . $item['lokasi'] : '';
                $sales = $item['sales_key'] ?: '';
                $counts = sprintf(
                    ' (RKM: %d, Peserta: %d, Contact: %d, Peluang: %d)',
                    $item['rkms_count'],
                    $item['peserta_count'],
                    $item['contacts_count'],
                    $item['peluang_count']
                );

                return [
                    'id' => $item['id'],
                    'text' => $item['nama_perusahaan'] . ' - ' . $sales . $textLokasi . $counts,
                    'isDuplicate' => $item['isDuplicate'],
                ];
            })->values();

            return response()->json([
                'results' => $results,
                'pagination' => ['more' => ($page * $perPage) < $total],
            ]);
        }

        // Mode Server-Side DataTables (ketika parameter `draw` dikirim)
        if ($request->has('draw')) {
            $recordsTotal = (clone $baseQuery)->count();

            $filteredQuery = clone $baseQuery;
            $searchValue = trim((string) $request->input('search.value', ''));
            if ($searchValue !== '') {
                $filteredQuery->where(function ($q) use ($searchValue) {
                    $q->where('nama_perusahaan', 'like', "%{$searchValue}%")
                        ->orWhere('kategori_perusahaan', 'like', "%{$searchValue}%")
                        ->orWhere('lokasi', 'like', "%{$searchValue}%")
                        ->orWhere('sales_key', 'like', "%{$searchValue}%");
                });
                $recordsFiltered = (clone $filteredQuery)->count();
            } else {
                $recordsFiltered = $recordsTotal;
            }

            $sortableColumns = [
                1 => 'nama_perusahaan',
                2 => 'kategori_perusahaan',
                3 => 'lokasi',
                4 => 'sales_key',
            ];
            $orderColIdx = (int) $request->input('order.0.column', 1);
            $orderDir = strtolower((string) $request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
            $orderCol = $sortableColumns[$orderColIdx] ?? 'nama_perusahaan';
            $filteredQuery->orderBy($orderCol, $orderDir);

            $start = max(0, (int) $request->input('start', 0));
            $length = (int) $request->input('length', 25);
            if ($length > 0) {
                $filteredQuery->skip($start)->take(min($length, 500));
            }

            $rows = $filteredQuery->get();

            return response()->json([
                'draw' => (int) $request->input('draw', 1),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $attachMetrics($rows),
            ]);
        }

        // Fallback backward-compatible (tanpa parameter `draw`) tetap ringan tanpa PII dump & tanpa correlated subquery
        $rows = $baseQuery->orderBy('nama_perusahaan', 'asc')->get();

        return response()->json([
            'success' => true,
            'message' => 'List perusahaan',
            'data' => $attachMetrics($rows),
        ]);
    }


    public function getUserall()
    {
        $actor = auth()->user();
        abort_unless(
            $actor !== null && $actor->hasAnyPermission([
                'View DataKaryawan',
                'View RekapAbsensi',
                'View Tunjangan',
                'Create Tunjangan',
                'View HR',
                'Managament Gaji',
                'Akses Development',
            ]),
            403,
            'Anda tidak memiliki izin untuk mengakses daftar karyawan.'
        );

        $user = User::select(['id', 'username', 'jabatan', 'status_akun', 'karyawan_id', 'id_instruktur', 'id_sales'])
            ->with(['karyawan:id,nip,nama_lengkap,jabatan,divisi,kode_karyawan,cuti,status_aktif'])
            ->where('status_akun', '1')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List karyawan',
            'data' => $user,
        ]);
    }

    public function getUserProject()
    {
        $user = karyawan::select(['id', 'nama_lengkap', 'jabatan', 'divisi', 'kode_karyawan'])
            ->with(['user:id,username,jabatan,karyawan_id,status_akun'])
            ->whereIn('divisi', ['Education', 'IT Service Management'])
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List user project',
            'data' => $user,
        ]);
    }
    public function getRegistrasi(Request $request)
    {
        $id_rkm = $request->id_rkm;
        // $registrasi = Registrasi::with('rkm', 'peserta.perusahaan', 'materi')->get();
        $user = Registrasi::with('peserta')->where('id_rkm', $id_rkm)->get();

        return response()->json([
            'data' => $user
        ]);

    }
    public function UpcomingRKM(Request $request)
    {
        $today = Carbon::now();
        $startDate = $today->copy()->startOfMonth()->toDateString();
        $endDate = $today->copy()->addMonths(4)->endOfMonth()->toDateString();

        $result = CacheRegistry::rememberRkm("upcoming:{$startDate}:{$endDate}", 300, function () use ($startDate, $endDate) {
            $rows = RKM::with('materi')
                ->whereBetween('tanggal_awal', [$startDate, $endDate])
                ->get();

            $grouped = $rows->groupBy(fn($item) => ($item->materi->nama_materi ?? '-') . '|' . $item->tanggal_awal);

            $mapped = $grouped->map(function ($items, $key) {
                [$nama_materi, $tanggal_awal] = explode('|', $key);
                $tanggal_akhir = $items->first()->tanggal_akhir;

                return [
                    'nama_materi'   => $nama_materi,
                    'tanggal_awal'  => $tanggal_awal,
                    'tanggal_akhir' => $tanggal_akhir,
                    'jadwals'       => $items,
                ];
            })->values();

            return json_decode(json_encode($mapped), true);
        });

        return response()->json([
            'success' => true,
            'message' => 'Upcoming RKM',
            'data' => $result,
        ]);
    }

    public function jadwalRKM(Request $request)
    {
        $today = Carbon::now();
        $startDate = $today->copy()->startOfMonth()->toDateString();
        $endDate = $today->copy()->addMonths(4)->endOfMonth()->toDateString();

        $groupedByMonth = CacheRegistry::rememberRkm("jadwal_monthly:{$startDate}:{$endDate}", 300, function () use ($startDate, $endDate) {
            $rows = RKM::with('materi')
                ->whereBetween('tanggal_awal', [$startDate, $endDate])
                ->get();

            $grouped = $rows->groupBy(fn($item) => ($item->materi->nama_materi ?? '-') . '|' . $item->tanggal_awal);

            $result = $grouped->map(function ($items, $key) {
                [$nama_materi, $tanggal_awal] = explode('|', $key);
                $tanggal_akhir = $items->first()->tanggal_akhir;
                $bulan = Carbon::parse($tanggal_awal)->format('Y-m');

                return [
                    'nama_materi'   => $nama_materi,
                    'tanggal_awal'  => $tanggal_awal,
                    'tanggal_akhir' => $tanggal_akhir,
                    'bulan'         => $bulan,
                    'jadwals'       => $items,
                ];
            });

            return json_decode(json_encode($result->groupBy('bulan')->sortKeys()), true);
        });

        return response()->json([
            'success' => true,
            'message' => 'Upcoming RKM',
            'data' => $groupedByMonth,
        ]);
    }


    public function getInventaris(Request $request)
    {
        $data = Inventaris::all();

        return response()->json([
            'success' => true,
            'message' => 'List Inventaris Inixindo',
            'data' => $data
        ]);
    }

    public function CSATinstruktur(Request $request)
    {
        $response = $this->getFeedbacks();

        // Ambil data dari JsonResponse
        $data = collect($response->getData(true)['data']);

        $total = $data->sum('averageI');
        $count = $data->whereNotNull('averageI')->count();

        $rataRata = $count > 0 ? round($total / $count, 2) : 0;

        return response()->json([
            'success' => true,
            'message' => 'CSAT Instruktur',
            'total' => $total,
            'rata_rata' => $rataRata
        ]);
    }

    public function AktivitasInstruktur(Request $request)
    {
        $tahun = Carbon::now()->year;
        $counts = Cache::remember("api:aktivitas_instruktur:{$tahun}", now()->addMinutes(5), function () use ($tahun) {
            $yearStart = Carbon::create($tahun, 1, 1)->startOfYear();
            $yearEnd = $yearStart->copy()->endOfYear();

            $rows = ActivityInstruktur::whereIn('activity_type', [
                'Sharing Knowledge',
                'Pembuatan Materi',
                'Pembuatan Silabus',
            ])
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->select('activity_type', DB::raw('COUNT(*) as total'))
                ->groupBy('activity_type')
                ->pluck('total', 'activity_type');

            return [
                'sharingKnowledge' => (int) ($rows['Sharing Knowledge'] ?? 0),
                'pembuatanMateri'  => (int) ($rows['Pembuatan Materi'] ?? 0),
                'pembuatanSilabus' => (int) ($rows['Pembuatan Silabus'] ?? 0),
            ];
        });

        return response()->json([
            'success' => true,
            'sharingKnowledge' => $counts['sharingKnowledge'],
            'pembuatanMateri' => $counts['pembuatanMateri'],
            'pembuatanSilabus' => $counts['pembuatanSilabus'],
        ]);
    }

    public function RekomendasiMateri(Request $request)
    {
        $tahun = Carbon::now()->year;

        // total rekomendasi berdasarkan RKM tahun ini
        $total = RekomendasiLanjutan::whereHas('rkm', function ($q) use ($tahun) {
            $q->whereYear('tanggal_awal', $tahun);
        })->count();

        // filled = rekomendasi yang keterangannya terisi (bukan null / kosong)
        $filled = RekomendasiLanjutan::whereHas('rkm', function ($q) use ($tahun) {
            $q->whereYear('tanggal_awal', $tahun);
        })
        // ->whereNotNull('keterangan')
        // ->where('keterangan', '!=', '')
        ->count();

        $persen = $total > 0 ? round(($filled / $total) * 100) : 0;

        return response()->json([
            'success' => true,
            'persen' => $persen,
            'total' => $total,
            'filled' => $filled
        ]);
    }

    public function getDBKlien()
    {
        $data1 = DB::table('dbkliens')
            ->leftJoin(
                'perusahaans',
                'dbkliens.nama_perusahaan',
                '=',
                'perusahaans.id'
            )
            ->select(
                'dbkliens.nama',
                'dbkliens.jenis_kelamin',
                'dbkliens.email',
                'dbkliens.no_hp',
                'dbkliens.tanggal_lahir',
                'dbkliens.nama_perusahaan',
                'perusahaans.lokasi',
                'dbkliens.sales_key',
                'dbkliens.nama_materi',
                'dbkliens.created_at'
            );

        // ================= DATA 2
        $data2 = DB::table('registrasis')
            ->join('pesertas','registrasis.id_peserta','=','pesertas.id')
            ->join('materis','registrasis.id_materi','=','materis.id')
            ->leftJoin('perusahaans','pesertas.perusahaan_key','=','perusahaans.id')
            ->select(
                'pesertas.nama',
                'pesertas.jenis_kelamin',
                'pesertas.email',
                'pesertas.no_hp',
                'pesertas.tanggal_lahir',
                'perusahaans.nama_perusahaan',
                'perusahaans.lokasi',
                'perusahaans.sales_key',
                'materis.nama_materi',
                'registrasis.created_at'
            );

        // ================= UNION
        $union = $data1->unionAll($data2);

        // ================= GROUP PESERTA
        $data = DB::query()
            ->fromSub($union, 'x')
            ->get()
            ->groupBy(function($item){
                return
                    strtolower($item->nama).'|'.
                    strtolower($item->email).'|'.
                    strtolower($item->jenis_kelamin);
            })
            ->map(function($rows){

                $first = $rows->first();

                // FORMAT NAMA
                $first->nama_formatted =
                    \App\Models\Peserta::formatNama(
                        $first->nama
                    );

                // USIA
                $first->usia =
                    $first->tanggal_lahir
                    ? Carbon::parse(
                        $first->tanggal_lahir
                    )->age
                    : '';

                // LIST MATERI
                $first->materi_list =
                    $rows->pluck('nama_materi')
                        ->map(function($m){
                            return $m ?? '-'; // ganti null jadi "-"
                        })
                        ->unique()
                        ->values();


                return $first;
            })
            ->values();

        return response()->json([
            'data' => $data
        ]);
    }

    public function currentUser(Request $request)
    {
        return $request->user();
    }
}
