<?php

namespace App\Http\Controllers;

use App\Models\AbsensiKaryawan;
use App\Models\Nilaifeedback;
use App\Models\RKM;
use App\Support\CacheRegistry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ChartController extends Controller
{
    private function yearDateRange(int $year): array
    {
        return [
            sprintf('%04d-01-01', $year),
            sprintf('%04d-12-31', $year),
        ];
    }

    private function yearTimestampRange(int $year): array
    {
        return [
            sprintf('%04d-01-01 00:00:00', $year),
            sprintf('%04d-12-31 23:59:59', $year),
        ];
    }

    private function monthDateRange(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    private function monthTimestampRange(int $year, int $month): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return [$start->toDateTimeString(), $start->copy()->endOfMonth()->toDateTimeString()];
    }

    public function getPenjualanPerBulan($year)
    {
        $yearInt = (int) $year;
        $data = RKM::selectRaw('MONTH(tanggal_awal) as bulan, SUM(CAST(harga_jual AS UNSIGNED) * CAST(pax AS UNSIGNED)) as total_penjualan')
            ->whereBetween('tanggal_awal', $this->yearDateRange($yearInt))
            ->where('status', '0')
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get();

        $data = $data->map(function ($item) {
            $item->bulan = $this->getNamaBulan($item->bulan);

            return $item;
        });

        return response()->json([
            'success' => true,
            'message' => 'List Penjualan per Bulan',
            'data' => $data,
        ]);
    }

    private function getNamaBulan($bulan)
    {
        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $namaBulan[$bulan] ?? 'Tidak Diketahui';
    }

    public function getPerSalesPerTahun($year)
    {
        $yearInt = (int) $year;
        $data = RKM::selectRaw('sales_key, SUM(CAST(harga_jual AS UNSIGNED) * CAST(pax AS UNSIGNED)) as total_penjualan')
            ->whereBetween('tanggal_awal', $this->yearDateRange($yearInt))
            ->where('status', '0')
            ->groupBy('sales_key')
            ->orderBy('sales_key')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Total Penjualan per Sales untuk Tahun ' . $year,
            'data' => $data,
        ]);
    }

    public function getPerSalesPerQuartal($year)
    {
        $yearInt = (int) $year;
        $data = RKM::selectRaw('sales_key, quartal, SUM(CAST(harga_jual AS UNSIGNED) * CAST(pax AS UNSIGNED)) as total_penjualan')
            ->whereBetween('tanggal_awal', $this->yearDateRange($yearInt))
            ->where('status', '0')
            ->groupBy('sales_key', 'quartal')
            ->orderBy('sales_key')
            ->orderBy('quartal')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Total Penjualan per Sales per Triwulan untuk Tahun ' . $year,
            'data' => $data,
        ]);
    }

    public function getAnalisisMarginByYear($year)
    {
        Carbon::setLocale('id');
        $yearInt = (int) $year;

        // Filter tahun langsung di SQL agar tidak memuat seluruh histori RKM ke memori PHP
        $rkmFiltered = RKM::select(['id', 'tanggal_awal', 'status'])
            ->with([
                'analisisrkm:id,id_rkm',
                'analisisrkm.analisisrkmmingguan:id,id_kelasanalisis,fixcost,profit',
            ])
            ->where('status', '0')
            ->whereBetween('tanggal_awal', $this->yearDateRange($yearInt))
            ->get();

        $groupedByMonth = $rkmFiltered->groupBy(function ($item) {
            return Carbon::parse($item->tanggal_awal)->month;
        });

        $totalYearlyProfit = 0;
        $monthlyProfits = [];

        foreach (range(1, 12) as $month) {
            $monthData = $groupedByMonth->get($month, collect());

            if ($monthData->isEmpty()) {
                $monthlyProfits[] = [
                    'bulan' => $month,
                    'weeklyProfits' => collect(),
                    'totalMonthlyProfit' => 0,
                ];
                continue;
            }

            $firstDayOfMonth = Carbon::createFromDate($yearInt, $month, 1)->startOfMonth();
            $lastDayOfMonth = $firstDayOfMonth->copy()->endOfMonth();
            $totalWeeksInMonth = $lastDayOfMonth->weekOfMonth;

            $totalMonthlyProfit = 0;
            $firstFixCost = $monthData->pluck('analisisrkm.analisisrkmmingguan.*.fixcost')
                ->flatten()
                ->filter()
                ->first() ?? 0;

            $groupedByWeek = $monthData->groupBy(function ($item) {
                return Carbon::parse($item->tanggal_awal)->weekOfMonth;
            });

            $weeklyProfits = collect(range(1, $totalWeeksInMonth))->mapWithKeys(function ($weekNumber) use ($groupedByWeek, &$totalMonthlyProfit, $firstFixCost) {
                $weekItems = $groupedByWeek->get($weekNumber, collect());
                $profit = 0;

                if ($weekItems->isNotEmpty()) {
                    foreach ($weekItems as $item) {
                        $analisisRkmmingguanData = $item->analisisrkm->analisisrkmmingguan ?? null;
                        if ($analisisRkmmingguanData) {
                            foreach ($analisisRkmmingguanData as $data) {
                                $profit = (float) ($data['profit'] ?? '0');
                            }
                        }
                    }
                } else {
                    $profit = -abs((float) $firstFixCost);
                }

                $totalMonthlyProfit += $profit;

                return ['Minggu ' . $weekNumber => $profit];
            });

            $monthlyProfits[] = [
                'bulan' => $month,
                'weeklyProfits' => $weeklyProfits,
                'totalMonthlyProfit' => $totalMonthlyProfit,
            ];

            $totalYearlyProfit += $totalMonthlyProfit;
        }

        return response()->json([
            'success' => true,
            'message' => "Data Profit Tahunan untuk Tahun $year",
            'data' => [
                'tahun' => $year,
                'monthlyProfits' => $monthlyProfits,
                'totalYearlyProfit' => $totalYearlyProfit,
            ],
        ]);
    }

    public function getAbsensiYearly($year)
    {
        $yearInt = (int) $year;
        $leaderboard = AbsensiKaryawan::select(
            'id_karyawan',
            DB::raw('SUM(TIME_TO_SEC(waktu_keterlambatan) / 60) as total_keterlambatan'),
        )
            ->with(['karyawan:id,kode_karyawan,nama_lengkap'])
            ->whereBetween('tanggal', $this->yearDateRange($yearInt))
            ->groupBy('id_karyawan')
            ->havingRaw('SUM(TIME_TO_SEC(waktu_keterlambatan)) > 0')
            ->orderByDesc('total_keterlambatan')
            ->get()
            ->values();

        return response()->json([
            'success' => true,
            'message' => "Data Absen Tahunan (Dalam Menit) untuk Tahun $year ",
            'data' => $leaderboard,
        ]);
    }

    public function getTabInix($year)
    {
        $yearInt = (int) $year;
        $cacheKey = CacheRegistry::rkmKey("dashboard:tab_inix:{$yearInt}");

        $payload = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($yearInt, $year) {
            [$yearStart, $yearEnd] = $this->yearDateRange($yearInt);
            [$yearStartTs, $yearEndTs] = $this->yearTimestampRange($yearInt);

            // 1. Gabungkan 3 count query RKM (total, offline, virtual) menjadi 1 query
            $rkmStats = DB::table('r_k_m_s')
                ->whereNull('deleted_at')
                ->where('status', '0')
                ->whereBetween('tanggal_awal', [$yearStart, $yearEnd])
                ->selectRaw("
                    COUNT(*) as total_kelas,
                    COALESCE(SUM(CASE WHEN metode_kelas = 'Offline' THEN 1 ELSE 0 END), 0) as offline,
                    COALESCE(SUM(CASE WHEN metode_kelas = 'Virtual' THEN 1 ELSE 0 END), 0) as virtual_count
                ")
                ->first();

            $total_kelas = (int) ($rkmStats->total_kelas ?? 0);
            $offline = (int) ($rkmStats->offline ?? 0);
            $virtual = (int) ($rkmStats->virtual_count ?? 0);

            // 2. Gabungkan total peserta & rata-rata peserta per bulan menjadi 1 query
            $regMonthly = DB::table('registrasis')
                ->whereBetween('created_at', [$yearStartTs, $yearEndTs])
                ->selectRaw('MONTH(created_at) as bulan, COUNT(*) as jumlah_data')
                ->groupBy(DB::raw('MONTH(created_at)'))
                ->get();

            $jumlah_peserta = (int) $regMonthly->sum('jumlah_data');
            $jumlah_peserta_perbulan = $regMonthly->isNotEmpty()
                ? (float) $regMonthly->avg('jumlah_data')
                : 0;

            // 3. Rata-rata kelas per bulan
            $rkmMonthly = DB::table('r_k_m_s')
                ->whereNull('deleted_at')
                ->where('status', '0')
                ->whereBetween('created_at', [$yearStartTs, $yearEndTs])
                ->selectRaw('MONTH(tanggal_awal) as bulan, COUNT(*) as jumlah_data')
                ->groupBy(DB::raw('MONTH(tanggal_awal)'))
                ->get();

            $ratarata_kelas_perbulan = $rkmMonthly->isNotEmpty()
                ? (float) $rkmMonthly->avg('jumlah_data')
                : 0;

            // 4. Satu pass lightweight query untuk rata-rata feedback & tie-breaker instruktur terbaik
            $feedbackRows = DB::table('nilaifeedbacks as nf')
                ->leftJoin('r_k_m_s as r', function ($join) {
                    $join->on('r.id', '=', 'nf.id_rkm')
                        ->whereNull('r.deleted_at');
                })
                ->leftJoin('karyawans as k', 'k.kode_karyawan', '=', 'r.instruktur_key')
                ->whereBetween('nf.created_at', [$yearStartTs, $yearEndTs])
                ->select([
                    'nf.M1', 'nf.M2', 'nf.M3', 'nf.M4',
                    'nf.P1', 'nf.P2', 'nf.P3', 'nf.P4', 'nf.P5', 'nf.P6', 'nf.P7', 'nf.P8',
                    'nf.F1', 'nf.F2', 'nf.F3', 'nf.F4', 'nf.F5',
                    'nf.I1', 'nf.I2', 'nf.I3', 'nf.I4', 'nf.I5', 'nf.I6', 'nf.I7', 'nf.I8',
                    'r.event as rkm_event',
                    'r.metode_kelas as rkm_metode_kelas',
                    'r.instruktur_key as rkm_instruktur_key',
                    'k.jabatan as instruktur_jabatan',
                ])
                ->get();

            $materiSum = 0.0;
            $materiCnt = 0;
            $pelayananSum = 0.0;
            $pelayananCnt = 0;
            $fasilitasSum = 0.0;
            $fasilitasCnt = 0;
            $instrukturSum = 0.0;
            $instrukturCnt = 0;
            $instFeedbackStats = [];

            foreach ($feedbackRows as $row) {
                $avgM = Nilaifeedback::averageNumeric([$row->M1, $row->M2, $row->M3, $row->M4], 4);
                if ($avgM !== null) {
                    $materiSum += $avgM;
                    $materiCnt++;
                }

                $pValues = [$row->P1, $row->P2, $row->P3, $row->P4, $row->P5, $row->P6, $row->P7];
                $supportsP8 = $row->rkm_event !== null
                    && strtolower(trim((string) $row->rkm_event)) === 'kelas'
                    && strtolower(trim((string) $row->rkm_metode_kelas)) === 'offline';
                if ($supportsP8) {
                    $pValues[] = $row->P8;
                }
                $avgP = Nilaifeedback::averageNumeric($pValues, 4);
                if ($avgP !== null) {
                    $pelayananSum += $avgP;
                    $pelayananCnt++;
                }

                $avgF = Nilaifeedback::averageNumeric([$row->F1, $row->F2, $row->F3, $row->F4, $row->F5], 4);
                if ($avgF !== null) {
                    $fasilitasSum += $avgF;
                    $fasilitasCnt++;
                }

                $avgI = Nilaifeedback::averageNumeric([
                    $row->I1, $row->I2, $row->I3, $row->I4,
                    $row->I5, $row->I6, $row->I7, $row->I8,
                ], 4);
                if ($avgI !== null) {
                    $instrukturSum += $avgI;
                    $instrukturCnt++;
                }

                if ($row->instruktur_jabatan !== null && $row->instruktur_jabatan !== 'Education Manager') {
                    $instKey = $row->rkm_instruktur_key ?? 'unknown';
                    $rowScore = (
                        (float) $row->I1 + (float) $row->I2 + (float) $row->I3 + (float) $row->I4 +
                        (float) $row->I5 + (float) $row->I6 + (float) $row->I7 + (float) $row->I8
                    ) / 8;

                    if (!isset($instFeedbackStats[$instKey])) {
                        $instFeedbackStats[$instKey] = ['sum' => 0.0, 'count' => 0];
                    }
                    $instFeedbackStats[$instKey]['sum'] += $rowScore;
                    $instFeedbackStats[$instKey]['count']++;
                }
            }

            $ratarata_feedback = [
                'materi' => $materiCnt > 0 ? round($materiSum / $materiCnt, 1) : 0,
                'pelayanan' => $pelayananCnt > 0 ? round($pelayananSum / $pelayananCnt, 1) : 0,
                'fasilitas' => $fasilitasCnt > 0 ? round($fasilitasSum / $fasilitasCnt, 1) : 0,
                'instruktur' => $instrukturCnt > 0 ? round($instrukturSum / $instrukturCnt, 1) : 0,
            ];

            $rata_rata_inst = [];
            foreach ($instFeedbackStats as $instKey => $stat) {
                $rata_rata_inst[$instKey] = $stat['count'] > 0 ? ($stat['sum'] / $stat['count']) : 0;
            }

            // 5. Sales terbaik: agregasi di r_k_m_s dulu (pakai idx_rkms_status_tgl) agar tidak nested-loop 75x1500
            $salesAgg = DB::table('r_k_m_s')
                ->whereNull('deleted_at')
                ->where('status', '0')
                ->whereBetween('tanggal_awal', [$yearStart, $yearEnd])
                ->whereNotNull('sales_key')
                ->select([
                    'sales_key',
                    DB::raw('SUM(harga_jual) as total_penjualan'),
                ])
                ->groupBy('sales_key')
                ->orderByDesc('total_penjualan')
                ->get();

            $salesMap = $salesAgg->isNotEmpty()
                ? DB::table('karyawans')
                    ->select(['id', 'kode_karyawan', 'nama_lengkap', 'foto', 'jabatan'])
                    ->whereIn('kode_karyawan', $salesAgg->pluck('sales_key')->all())
                    ->where('jabatan', '!=', 'SPV Sales')
                    ->get()
                    ->keyBy('kode_karyawan')
                : collect();

            $salesRow = $salesAgg->first(fn ($row) => $salesMap->has($row->sales_key));
            $salesKaryawan = $salesRow ? $salesMap->get($salesRow->sales_key) : null;

            $sales_terbaik = ($salesRow && $salesKaryawan) ? [
                'sales_key' => $salesRow->sales_key,
                'total_penjualan' => (float) $salesRow->total_penjualan,
                'sales' => [
                    'id' => $salesKaryawan->id,
                    'kode_karyawan' => $salesRow->sales_key,
                    'nama_lengkap' => $salesKaryawan->nama_lengkap,
                    'foto' => $salesKaryawan->foto,
                ],
            ] : ['sales_key' => 'Tidak tersedia', 'total_penjualan' => 0];

            // 6. Instruktur terbaik
            $instrukturRows = DB::table('r_k_m_s as r')
                ->join('karyawans as k', 'k.kode_karyawan', '=', 'r.instruktur_key')
                ->whereNull('r.deleted_at')
                ->where('r.status', '0')
                ->whereBetween('r.tanggal_awal', [$yearStart, $yearEnd])
                ->where('k.jabatan', '!=', 'Education Manager')
                ->select([
                    'r.instruktur_key',
                    DB::raw('COUNT(r.id) as total_mengajar'),
                    DB::raw('MAX(k.nama_lengkap) as nama_lengkap'),
                    DB::raw('MAX(k.foto) as foto'),
                ])
                ->groupBy('r.instruktur_key')
                ->orderByDesc('total_mengajar')
                ->get();

            $max_total_mengajar = (int) ($instrukturRows->first()->total_mengajar ?? 0);
            $top_instruktur = $instrukturRows->filter(fn ($row) => (int) $row->total_mengajar === $max_total_mengajar);
            $selected_instruktur = $top_instruktur
                ->sortByDesc(fn ($row) => $rata_rata_inst[$row->instruktur_key] ?? 0)
                ->first();

            $in = $selected_instruktur->instruktur_key ?? 0;
            $instruktur_key = $selected_instruktur->instruktur_key ?? 'Tidak tersedia';
            $total_mengajar = (int) ($selected_instruktur->total_mengajar ?? 0);
            $feedback = $rata_rata_inst[$in] ?? 0;
            $nama_lengkap = $selected_instruktur->nama_lengkap ?? 'Tidak tersedia';
            $foto = $selected_instruktur->foto ?? 'Tidak tersedia';

            // 7. Top 3 keterlambatan (tanpa N+1 query dan tanpa dump PII karyawan)
            $leaderboardRows = DB::table('absensi_karyawans as a')
                ->join('karyawans as k', 'k.id', '=', 'a.id_karyawan')
                ->whereBetween('a.tanggal', [$yearStart, $yearEnd])
                ->whereNotIn('k.jabatan', ['Office boy', 'Driver'])
                ->select([
                    'a.id_karyawan',
                    'k.id as karyawan_id',
                    'k.nama_lengkap',
                    'k.kode_karyawan',
                    DB::raw('SUM(TIME_TO_SEC(a.waktu_keterlambatan)) as total_keterlambatan_sec'),
                    DB::raw('MAX(TIME_TO_SEC(a.waktu_keterlambatan)) as highest_keterlambatan_sec'),
                ])
                ->groupBy('a.id_karyawan', 'k.id', 'k.nama_lengkap', 'k.kode_karyawan')
                ->havingRaw('SUM(TIME_TO_SEC(a.waktu_keterlambatan)) > 0 OR MAX(TIME_TO_SEC(a.waktu_keterlambatan)) > 0')
                ->orderByDesc('total_keterlambatan_sec')
                ->limit(3)
                ->get();

            $photoMap = [];
            if ($leaderboardRows->isNotEmpty()) {
                $photoRows = DB::table('absensi_karyawans')
                    ->select(['id_karyawan', 'tanggal', 'foto'])
                    ->whereBetween('tanggal', [$yearStart, $yearEnd])
                    ->where(function ($query) use ($leaderboardRows) {
                        foreach ($leaderboardRows as $row) {
                            $query->orWhere(function ($sub) use ($row) {
                                $sub->where('id_karyawan', $row->id_karyawan)
                                    ->whereRaw('TIME_TO_SEC(waktu_keterlambatan) = ?', [(int) $row->highest_keterlambatan_sec]);
                            });
                        }
                    })
                    ->orderBy('tanggal', 'asc')
                    ->get();

                foreach ($photoRows as $photoRow) {
                    if (!array_key_exists($photoRow->id_karyawan, $photoMap)) {
                        $photoMap[$photoRow->id_karyawan] = $photoRow->foto;
                    }
                }
            }

            $formatSeconds = static function (int $seconds): string {
                $hours = intdiv($seconds, 3600);
                $minutes = intdiv($seconds % 3600, 60);
                $secs = $seconds % 60;

                return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
            };

            $leaderboard = $leaderboardRows->map(function ($item) use ($photoMap, $formatSeconds) {
                $totalSec = (int) ($item->total_keterlambatan_sec ?? 0);
                $highestSec = (int) ($item->highest_keterlambatan_sec ?? 0);

                return [
                    'id_karyawan' => (string) $item->id_karyawan,
                    'total_keterlambatan' => $formatSeconds($totalSec),
                    'highest_keterlambatan' => $formatSeconds($highestSec),
                    'foto' => $photoMap[$item->id_karyawan] ?? null,
                    'karyawan' => [
                        'id' => $item->karyawan_id,
                        'kode_karyawan' => $item->kode_karyawan,
                        'nama_lengkap' => $item->nama_lengkap,
                    ],
                ];
            })->values()->all();

            $itsm_nama = 'Static ITSM';
            $itsm_foto = 'itsm.jpg';
            $office_nama = 'Static Office';
            $office_foto = 'office.jpg';

            // 8. Top 5 kelas paling banyak diambil
            $top_kelas = DB::table('r_k_m_s as r')
                ->leftJoin('materis as m', 'm.id', '=', 'r.materi_key')
                ->whereNull('r.deleted_at')
                ->where('r.status', '0')
                ->whereBetween('r.tanggal_awal', [$yearStart, $yearEnd])
                ->whereNotNull('r.materi_key')
                ->select([
                    'r.materi_key',
                    DB::raw('COUNT(r.id) as total_diambil'),
                    DB::raw('MAX(m.nama_materi) as nama_materi'),
                    DB::raw('MAX(m.kode_materi) as kode_materi'),
                    DB::raw('MAX(m.kategori_materi) as kategori_materi'),
                ])
                ->groupBy('r.materi_key')
                ->orderByDesc('total_diambil')
                ->limit(5)
                ->get()
                ->values()
                ->map(function ($item, $index) {
                    return [
                        'rank' => $index + 1,
                        'nama_materi' => $item->nama_materi ?? 'Materi Tidak Diketahui',
                        'kode_materi' => $item->kode_materi ?? '-',
                        'kategori' => $item->kategori_materi ?? '-',
                        'total' => (int) $item->total_diambil,
                    ];
                })
                ->all();

            return [
                'tahun' => $year,
                'total_kelas' => $total_kelas,
                'jumlah_peserta' => $jumlah_peserta,
                'offline' => $offline,
                'virtual' => $virtual,
                'ratarata_kelas_perbulan' => round($ratarata_kelas_perbulan, 1),
                'jumlah_peserta_perbulan' => round($jumlah_peserta_perbulan, 1),
                'ratarata_feedback' => $ratarata_feedback,
                'sales_terbaik' => $sales_terbaik,
                'instruktur_terbaik' => [
                    'instruktur_key' => $instruktur_key,
                    'total_mengajar' => $total_mengajar,
                    'feedback' => round($feedback, 1),
                    'instruktur' => [
                        'nama_lengkap' => $nama_lengkap,
                        'foto' => $foto,
                    ],
                ],
                'itsm_terbaik' => [
                    'itsm_key' => 'static',
                    'total_mengajar' => 99,
                    'feedback' => 4.9,
                    'itsm' => [
                        'nama_lengkap' => $itsm_nama,
                        'foto' => $itsm_foto,
                    ],
                ],
                'office_terbaik' => [
                    'office_key' => 'static',
                    'total_mengajar' => 88,
                    'feedback' => 4.8,
                    'office' => [
                        'nama_lengkap' => $office_nama,
                        'foto' => $office_foto,
                    ],
                ],
                'keterlambatan' => $leaderboard,
                'top_kelas' => $top_kelas,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => "Data Inixindo dalam angka Tahun $year",
            'data' => $payload,
        ]);
    }

    public function getSouvenirYearly($year)
    {
        $yearInt = (int) $year;
        $data = DB::table('souvenirpesertas as sp')
            ->leftJoin('souvenirs as s', function ($join) {
                $join->on('s.id', '=', 'sp.id_souvenir')
                    ->whereNull('s.deleted_at');
            })
            ->whereBetween('sp.created_at', $this->yearTimestampRange($yearInt))
            ->selectRaw("sp.id_souvenir, COALESCE(s.nama_souvenir, 'Unknown') as nama_souvenir, COUNT(*) as count")
            ->groupBy('sp.id_souvenir', 's.nama_souvenir')
            ->get()
            ->map(fn ($row) => [
                'nama_souvenir' => $row->nama_souvenir,
                'count' => (int) $row->count,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'List Souvenir',
            'data' => $data,
        ], 200);
    }

    public function getTotalFeedbackPerbulan($year, $month)
    {
        $yearInt = (int) $year;
        $monthInt = (int) $month;

        $data = Nilaifeedback::select([
            'id', 'id_rkm',
            'I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8',
            'I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b',
            'I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as',
        ])
            ->with(['rkm:id,instruktur_key', 'rkm.instruktur:kode_karyawan'])
            ->whereBetween('created_at', $this->monthTimestampRange($yearInt, $monthInt))
            ->get();

        $result = [];

        foreach ($data as $item) {
            $instruktur1 = collect([
                $item->I1, $item->I2, $item->I3, $item->I4,
                $item->I5, $item->I6, $item->I7, $item->I8,
            ])->filter()->map(fn ($value) => (float) $value);

            $instruktur2 = collect([
                $item->I1b, $item->I2b, $item->I3b, $item->I4b,
                $item->I5b, $item->I6b, $item->I7b, $item->I8b,
            ])->filter()->map(fn ($value) => (float) $value);

            $asisten = collect([
                $item->I1as, $item->I2as, $item->I3as, $item->I4as,
                $item->I5as, $item->I6as, $item->I7as, $item->I8as,
            ])->filter()->map(fn ($value) => (float) $value);

            $instruktur1_avg = $instruktur1->isNotEmpty() ? $instruktur1->avg() : null;
            $instruktur2_avg = $instruktur2->isNotEmpty() ? $instruktur2->avg() : null;
            $asisten_avg = $asisten->isNotEmpty() ? $asisten->avg() : null;

            $kode_karyawan = optional(optional($item->rkm)->instruktur)->kode_karyawan ?? 'Unknown';

            if ($kode_karyawan !== 'Unknown') {
                $combinedAverage = collect([$instruktur1_avg, $instruktur2_avg, $asisten_avg])
                    ->filter(fn ($value) => !is_null($value))
                    ->avg();

                if (!is_null($combinedAverage)) {
                    if (isset($result[$kode_karyawan])) {
                        $result[$kode_karyawan]['nilairatarata'] += $combinedAverage;
                        $result[$kode_karyawan]['count'] += 1;
                    } else {
                        $result[$kode_karyawan] = [
                            'instruktur_key' => $kode_karyawan,
                            'nilairatarata' => $combinedAverage,
                            'count' => 1,
                        ];
                    }
                }
            }
        }

        foreach ($result as $instruktur_key => $entry) {
            $result[$instruktur_key]['nilairatarata'] = round($entry['nilairatarata'] / $entry['count'], 2);
            unset($result[$instruktur_key]['count']);
        }

        return response()->json([
            'success' => true,
            'message' => 'List Feedback dengan rata-rata dan pengelompokan per bulan ' . $month,
            'data' => array_values($result),
        ], 200);
    }

    public function getTotalMengajarPerbulan($year, $month)
    {
        $yearInt = (int) $year;
        $monthInt = (int) $month;

        $data = RKM::where('status', '0')
            ->whereBetween('tanggal_awal', $this->monthDateRange($yearInt, $monthInt))
            ->select('instruktur_key', DB::raw('count(id) as total_mengajar'))
            ->groupBy('instruktur_key')
            ->orderByDesc('total_mengajar')
            ->get();

        if ($data->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang tersedia',
                'data' => [],
            ], 200);
        }

        return response()->json([
            'success' => true,
            'message' => 'List Total Mengajar per bulan ' . $month,
            'data' => $data,
        ], 200);
    }

    public function getTotalMateriPerbulan($year, $month)
    {
        $yearInt = (int) $year;
        $range = $month === 'All'
            ? $this->yearDateRange($yearInt)
            : $this->monthDateRange($yearInt, (int) $month);

        $data = RKM::where('r_k_m_s.status', '0')
            ->whereBetween('r_k_m_s.tanggal_awal', $range)
            ->join('materis', 'materis.id', '=', 'r_k_m_s.materi_key')
            ->selectRaw('r_k_m_s.instruktur_key, materis.kategori_materi, count(r_k_m_s.id) as total_mengajar')
            ->groupBy('r_k_m_s.instruktur_key', 'materis.kategori_materi')
            ->orderByDesc('total_mengajar')
            ->get();

        $message = $month === 'All'
            ? 'List Kategori Materi per tahun'
            : 'List Kategori Materi per bulan ' . $month;

        if ($data->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang tersedia',
                'data' => [],
            ], 200);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], 200);
    }

    public function getTotalMengajarPerJenisMateriPerTahun($year, $month)
    {
        $yearInt = (int) $year;

        if ($month === 'All') {
            $data = RKM::where('r_k_m_s.status', '0')
                ->whereBetween('r_k_m_s.tanggal_awal', $this->yearDateRange($yearInt))
                ->join('materis', 'materis.id', '=', 'r_k_m_s.materi_key')
                ->select('r_k_m_s.instruktur_key', 'materis.kategori_materi', DB::raw('count(r_k_m_s.id) as total_mengajar'))
                ->groupBy('r_k_m_s.instruktur_key', 'materis.kategori_materi')
                ->orderByDesc('total_mengajar')
                ->get();

            $groupedData = $data->groupBy('kategori_materi')->map(function ($items) {
                return $items->map(function ($item) {
                    return [
                        'instruktur_key' => $item->instruktur_key,
                        'total_mengajar' => $item->total_mengajar,
                    ];
                });
            });

            return response()->json([
                'success' => true,
                'message' => 'List Total Mengajar Per Jenis Materi per tahun',
                'data' => $groupedData,
            ]);
        }

        $data = RKM::where('r_k_m_s.status', '0')
            ->whereBetween('r_k_m_s.tanggal_awal', $this->monthDateRange($yearInt, (int) $month))
            ->join('materis', 'materis.id', '=', 'r_k_m_s.materi_key')
            ->select('r_k_m_s.instruktur_key', 'materis.kategori_materi', DB::raw('count(r_k_m_s.id) as total_mengajar'))
            ->groupBy('r_k_m_s.instruktur_key', 'materis.kategori_materi')
            ->orderByDesc('total_mengajar')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'List Kategori Materi Per bulan ' . $month,
            'data' => $data,
        ], 200);
    }

    public function getAbsenPerbulan($year, $month)
    {
        $yearInt = (int) $year;
        $range = $month === 'All'
            ? $this->yearDateRange($yearInt)
            : $this->monthDateRange($yearInt, (int) $month);

        $latenessArray = AbsensiKaryawan::query()
            ->select('id_karyawan', DB::raw('COUNT(*) as total_keterlambatan'))
            ->with(['karyawan:id,kode_karyawan,nama_lengkap'])
            ->whereBetween('tanggal', $range)
            ->whereNotNull('waktu_keterlambatan')
            ->whereRaw('TIME_TO_SEC(waktu_keterlambatan) > 60')
            ->groupBy('id_karyawan')
            ->get()
            ->map(function ($item) {
                return [
                    'id_karyawan' => $item->id_karyawan,
                    'karyawan' => $item->karyawan,
                    'total_keterlambatan' => (int) $item->total_keterlambatan,
                ];
            })
            ->values()
            ->all();

        if (empty($latenessArray)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada data yang tersedia',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $month === 'All'
                ? 'Total Absen Keterlambatan Per Tahun'
                : 'Total Absen Keterlambatan Per bulan ' . $month,
            'data' => $latenessArray,
        ], 200);
    }
}
