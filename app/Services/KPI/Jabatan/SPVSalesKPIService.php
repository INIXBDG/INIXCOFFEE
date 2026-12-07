<?php

namespace App\Services\KPI\Jabatan;

use App\Models\Aktivitas;
use App\Models\ApprovalPendapatanSales;
use App\Models\detailPersonKPI;
use App\Models\karyawan;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use App\Models\LeadProject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SPVSalesKPIService
{
    use KPIDefaultResponseTrait;

    public function calculateMeningkatkanRevenuePerusahaan($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();

        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");
            return 0;
        }

        $progress = (float) (ApprovalPendapatanSales::where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun)
            ->sum('total_penjualan_sales') ?? 0);

        return round($progress);
    }

    public function calculateMeningkatkanRevenuePerusahaanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = $this->getDefaultDetailResponse();

        if (!$detail || !$detail->detail_jangka) {
            return $emptyResponse;
        }

        $tahun = (int) $detail->detail_jangka;
        $nilaiTarget = (float) $detail->nilai_target;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $approvals = ApprovalPendapatanSales::with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
            ->where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun)
            ->get();

        $dbValid = ApprovalPendapatanSales::where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun)
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total_penjualan_sales), 0) as bersih, COALESCE(SUM(harga_net * pax), 0) as kotor')
            ->first();

        $dbBelumValid = ApprovalPendapatanSales::where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
            ->whereYear('tanggal_mulai', $tahun)
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total_penjualan_sales), 0) as bersih')
            ->first();

        $statusLain = ApprovalPendapatanSales::where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
            ->whereYear('tanggal_mulai', $tahun)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->get()
            ->map(fn($r) => ['status' => $r->status, 'jumlah' => (int) $r->jumlah])
            ->values()
            ->all();

        $totalSemua = ApprovalPendapatanSales::count();
        $totalTahun = ApprovalPendapatanSales::whereYear('tanggal_mulai', $tahun)->count();
        $tanpaTanggal = ApprovalPendapatanSales::whereNull('tanggal_mulai')->count();

        $progress = 0;
        $totalKotor = 0;
        $nilaiBersihNol = 0;
        $dailyBreakdownPerMonth = [];
        $perBulan = [];
        $perSales = [];
        $perMateri = [];
        $perPerusahaan = [];
        $rows = [];
        $anomali = [];
        $cnt = [
            'bersih_nol' => 0,
            'bersih_negatif' => 0,
            'bersih_lebih_kotor' => 0,
            'bersih_lebih_formula' => 0,
            'kotor_nol' => 0,
            'tanpa_sales' => 0,
            'tanpa_materi' => 0,
            'tanpa_perusahaan' => 0,
        ];

        foreach ($approvals as $row) {
            $kotor = (float) $row->harga_net * (int) $row->pax;
            $bersih = (float) $row->total_penjualan_sales;
            $biaya = (float) $row->total_pa + (float) $row->oleh_oleh + (float) $row->entertainment
                + (float) $row->total_cashback + (float) $row->total_uang_saku
                + (float) $row->total_akomodasi + (float) $row->biaya_transport;
            $date = Carbon::parse($row->tanggal_mulai);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $progress += $bersih;
            $totalKotor += $kotor;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = ($dailyBreakdownPerMonth[$monthKey][$dayKey] ?? 0) + $bersih;
            $perBulan[$monthKey] ??= ['kotor' => 0, 'bersih' => 0, 'transaksi' => 0];
            $perBulan[$monthKey]['kotor'] += $kotor;
            $perBulan[$monthKey]['bersih'] += $bersih;
            $perBulan[$monthKey]['transaksi']++;

            $salesKey = $row->rkm?->sales_key ?? '-';
            $namaSales = $row->rkm?->sales?->nama_lengkap ?? $salesKey;
            $perSales[$salesKey] ??= ['nama' => $namaSales, 'kode' => $salesKey, 'kotor' => 0, 'bersih' => 0, 'transaksi' => 0];
            $perSales[$salesKey]['kotor'] += $kotor;
            $perSales[$salesKey]['bersih'] += $bersih;
            $perSales[$salesKey]['transaksi']++;

            $namaMateri = $row->dataMateri?->nama_materi ?? 'Materi tidak diketahui';
            $perMateri[$namaMateri] ??= ['nama' => $namaMateri, 'bersih' => 0, 'transaksi' => 0];
            $perMateri[$namaMateri]['bersih'] += $bersih;
            $perMateri[$namaMateri]['transaksi']++;

            $namaPerusahaan = $row->dataPerusahaan?->nama_perusahaan ?? 'Perusahaan tidak diketahui';
            $perPerusahaan[$namaPerusahaan] ??= ['nama' => $namaPerusahaan, 'bersih' => 0, 'transaksi' => 0];
            $perPerusahaan[$namaPerusahaan]['bersih'] += $bersih;
            $perPerusahaan[$namaPerusahaan]['transaksi']++;

            $alasan = [];
            if ($kotor > 0 && $bersih <= 0) {
                $alasan[] = 'bersih_nol';
                $nilaiBersihNol += $kotor;
            }
            if ($bersih < 0) {
                $alasan[] = 'bersih_negatif';
            }
            if ($kotor > 0 && $bersih > $kotor) {
                $alasan[] = 'bersih_lebih_kotor';
            }
            if ($kotor > 0 && $biaya > 0 && $bersih > ($kotor - $biaya) + 1) {
                $alasan[] = 'bersih_lebih_formula';
            }
            if ($kotor <= 0) {
                $alasan[] = 'kotor_nol';
            }
            if (!$row->rkm || !$row->rkm->sales_key) {
                $alasan[] = 'tanpa_sales';
            }
            if (!$row->dataMateri) {
                $alasan[] = 'tanpa_materi';
            }
            if (!$row->dataPerusahaan) {
                $alasan[] = 'tanpa_perusahaan';
            }
            foreach ($alasan as $k) {
                $cnt[$k]++;
            }

            $item = [
                'id' => $row->id,
                'tanggal' => $dayKey,
                'sales' => $namaSales,
                'perusahaan' => $row->dataPerusahaan?->nama_perusahaan,
                'materi' => $row->dataMateri?->nama_materi,
                'pax' => (int) $row->pax,
                'harga' => (float) $row->harga_net,
                'kotor' => $kotor,
                'biaya' => $biaya,
                'bersih' => $bersih,
            ];
            $rows[] = $item;
            if (!empty($alasan)) {
                $anomali[] = array_merge($item, ['alasan' => $alasan]);
            }
        }

        ksort($dailyBreakdownPerMonth);
        ksort($perBulan);

        $monthlyData = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            $totalMonth = array_sum($days);
            $monthlyData[$month] = $totalMonth;
            $monthlyProgress[$month] = $totalMonth;
            foreach ($days as $day => $value) {
                $dailyProgressPerMonth[$month][$day] = $value;
            }
        }

        $gap = min(0, $progress - $nilaiTarget);
        $bulanBerjalan = $tahun < now()->year ? 12 : ($tahun == now()->year ? now()->month : 0);

        $karyawanData = $personId !== null ? karyawan::find($personId) : null;
        $kodeKaryawan = $karyawanData?->kode_karyawan;

        $person = null;
        if ($personId !== null) {
            $ada = (bool) ($kodeKaryawan && isset($perSales[$kodeKaryawan]));
            $person = [
                'nama' => $karyawanData?->nama_lengkap ?? '-',
                'ada' => $ada,
                'bersih' => $ada ? $perSales[$kodeKaryawan]['bersih'] : 0,
                'transaksi' => $ada ? $perSales[$kodeKaryawan]['transaksi'] : 0,
            ];
        }

        $kontrol = [
            ['kunci' => 'bersih_db', 'a' => $progress, 'b' => (float) $dbValid->bersih],
            ['kunci' => 'bersih_bulan', 'a' => $progress, 'b' => array_sum(array_column($perBulan, 'bersih'))],
            ['kunci' => 'bersih_sales', 'a' => $progress, 'b' => array_sum(array_column($perSales, 'bersih'))],
            ['kunci' => 'kotor_db', 'a' => $totalKotor, 'b' => (float) $dbValid->kotor],
            ['kunci' => 'jumlah_db', 'a' => $approvals->count(), 'b' => (int) $dbValid->jumlah],
            ['kunci' => 'jumlah_bulan', 'a' => $approvals->count(), 'b' => array_sum(array_column($perBulan, 'transaksi'))],
            ['kunci' => 'jumlah_sales', 'a' => $approvals->count(), 'b' => array_sum(array_column($perSales, 'transaksi'))],
            ['kunci' => 'kpi_dibulatkan', 'a' => round($progress), 'b' => round((float) $dbValid->bersih)],
        ];

        $cek = [];
        foreach ($cnt as $k => $v) {
            $cek[] = ['kunci' => $k, 'jumlah' => $v, 'nilai' => $k === 'bersih_nol' ? $nilaiBersihNol : null];
        }
        $cek[] = ['kunci' => 'belum_valid', 'jumlah' => (int) $dbBelumValid->jumlah, 'nilai' => (float) $dbBelumValid->bersih];
        $cek[] = ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal, 'nilai' => null];

        uasort($perSales, fn($a, $b) => $b['bersih'] <=> $a['bersih']);
        uasort($perPerusahaan, fn($a, $b) => $b['bersih'] <=> $a['bersih']);
        uasort($perMateri, fn($a, $b) => $b['bersih'] <=> $a['bersih']);
        usort($rows, fn($a, $b) => $b['bersih'] <=> $a['bersih']);
        usort($anomali, fn($a, $b) => [count($b['alasan']), $b['kotor']] <=> [count($a['alasan']), $a['kotor']]);

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => round($progress),
            'gap' => $gap,
            'pie_chart' => [
                'above' => min($progress, $nilaiTarget),
                'below' => max(0, $nilaiTarget - $progress),
            ],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'revenue_perusahaan',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'kotor' => $totalKotor,
                    'bulan_berjalan' => $bulanBerjalan,
                    'jumlah_valid' => $approvals->count(),
                    'sumber' => [
                        'total_semua' => $totalSemua,
                        'total_tahun' => $totalTahun,
                        'tahun_lain' => max(0, $totalSemua - $totalTahun - $tanpaTanggal),
                        'tanpa_tanggal' => $tanpaTanggal,
                        'valid' => $approvals->count(),
                        'belum_valid' => [
                            'jumlah' => (int) $dbBelumValid->jumlah,
                            'bersih' => (float) $dbBelumValid->bersih,
                            'status' => $statusLain,
                        ],
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'per_bulan' => $perBulan,
                    'per_sales' => array_values($perSales),
                    'per_perusahaan' => array_slice(array_values($perPerusahaan), 0, 10),
                    'per_materi' => array_slice(array_values($perMateri), 0, 10),
                    'rows' => array_slice($rows, 0, 100),
                    'anomali' => array_slice($anomali, 0, 25),
                    'total_anomali' => count($anomali),
                    'person' => $person,
                ],
            ],
        ]);
    }

    public function calculateCustomerAcquisitionCost($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("calculateCustomerAcquisitionCost: Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $data = ApprovalPendapatanSales::where('status', 'valid')->whereYear('tanggal_mulai', $tahun)->get();

        if ($data->isEmpty()) return 0;

        $achieve = 0;
        foreach ($data as $row) {
            $kotor = (float) $row->harga_net * (int) $row->pax;
            $biaya = (float) ($row->total_pa + $row->oleh_oleh + $row->entertainment + $row->total_cashback + $row->total_uang_saku + $row->total_akomodasi + $row->biaya_transport);
            if ($biaya <= 0 || ($kotor > 0 && ($biaya / $kotor) * 100 <= 10)) {
                $achieve++;
            }
        }

        return round(($achieve / $data->count()) * 100, 2);
    }

    public function calculateCustomerAcquisitionCostDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $batas = 10;

        $data = ApprovalPendapatanSales::with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
            ->where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun)
            ->get();

        $dbBelumValid = ApprovalPendapatanSales::where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
            ->whereYear('tanggal_mulai', $tahun)
            ->count();
        $totalSemua = ApprovalPendapatanSales::count();
        $totalTahun = ApprovalPendapatanSales::whereYear('tanggal_mulai', $tahun)->count();
        $tanpaTanggal = ApprovalPendapatanSales::whereNull('tanggal_mulai')->count();

        $lolosDb = null;
        try {
            $biayaSql = '(COALESCE(total_pa,0)+COALESCE(oleh_oleh,0)+COALESCE(entertainment,0)+COALESCE(total_cashback,0)+COALESCE(total_uang_saku,0)+COALESCE(total_akomodasi,0)+COALESCE(biaya_transport,0))';
            $kotorSql = '(COALESCE(harga_net,0)*COALESCE(pax,0))';
            $lolosDb = ApprovalPendapatanSales::where('status', 'valid')
                ->whereYear('tanggal_mulai', $tahun)
                ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN {$biayaSql} <= 0 OR ({$kotorSql} > 0 AND ({$biayaSql} / {$kotorSql}) * 100 <= ?) THEN 1 ELSE 0 END), 0) as lolos", [$batas])
                ->first();
        } catch (\Throwable $e) {
            $lolosDb = null;
        }

        $totalCount = $data->count();
        $achieve = 0;
        $sumKotor = 0;
        $sumBiaya = 0;
        $totalKomp = [];
        $totalPerMonth = [];
        $achievedPerMonth = [];
        $totalPerDay = [];
        $achievedPerDay = [];
        $perSales = [];
        $melewati = [];
        $kosongList = [];
        $status = ['lolos_kosong' => 0, 'lolos_batas' => 0, 'lewat' => 0, 'kotor_nol' => 0];
        $distribusi = ['kosong' => 0, '0_5' => 0, '5_10' => 0, '10_15' => 0, '15_20' => 0, 'lebih_20' => 0, 'kotor_nol' => 0];
        $tanpaSales = 0;

        foreach ($data as $row) {
            $date = Carbon::parse($row->tanggal_mulai);
            $dateKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');

            $kotor = (float) $row->harga_net * (int) $row->pax;
            $komp = [
                'total_pa' => (float) $row->total_pa,
                'oleh_oleh' => (float) $row->oleh_oleh,
                'entertainment' => (float) $row->entertainment,
                'cashback' => (float) $row->total_cashback,
                'uang_saku' => (float) $row->total_uang_saku,
                'akomodasi' => (float) $row->total_akomodasi,
                'transportasi' => (float) $row->biaya_transport,
            ];
            $biaya = array_sum($komp);
            foreach ($komp as $nama => $v) {
                $totalKomp[$nama] = ($totalKomp[$nama] ?? 0) + $v;
            }

            $persen = $kotor > 0 ? ($biaya / $kotor) * 100 : 0;

            if ($biaya <= 0) {
                $st = 'lolos_kosong';
                $isLolos = true;
                $distribusi['kosong']++;
            } elseif ($kotor <= 0) {
                $st = 'kotor_nol';
                $isLolos = false;
                $distribusi['kotor_nol']++;
            } elseif ($persen <= $batas) {
                $st = 'lolos_batas';
                $isLolos = true;
                $distribusi[$persen <= 5 ? '0_5' : '5_10']++;
            } else {
                $st = 'lewat';
                $isLolos = false;
                $distribusi[$persen <= 15 ? '10_15' : ($persen <= 20 ? '15_20' : 'lebih_20')]++;
            }
            $status[$st]++;

            $sumKotor += $kotor;
            $sumBiaya += $biaya;

            $totalPerMonth[$monthKey] = ($totalPerMonth[$monthKey] ?? 0) + 1;
            $totalPerDay[$monthKey][$dateKey] = ($totalPerDay[$monthKey][$dateKey] ?? 0) + 1;
            $achievedPerMonth[$monthKey] = $achievedPerMonth[$monthKey] ?? 0;
            $achievedPerDay[$monthKey][$dateKey] = $achievedPerDay[$monthKey][$dateKey] ?? 0;

            $salesKey = $row->rkm?->sales_key ?? '-';
            if ($salesKey === '-') {
                $tanpaSales++;
            }
            $namaSales = $row->rkm?->sales?->nama_lengkap ?? $salesKey;
            $perSales[$salesKey] ??= ['nama' => $namaSales, 'kode' => $salesKey, 'transaksi' => 0, 'lolos' => 0, 'kosong' => 0, 'kotor' => 0, 'biaya' => 0];
            $perSales[$salesKey]['transaksi']++;
            $perSales[$salesKey]['kotor'] += $kotor;
            $perSales[$salesKey]['biaya'] += $biaya;
            if ($st === 'lolos_kosong') {
                $perSales[$salesKey]['kosong']++;
            }

            $item = [
                'id' => $row->id,
                'tanggal' => $dateKey,
                'materi' => $row->dataMateri?->nama_materi,
                'perusahaan' => $row->dataPerusahaan?->nama_perusahaan,
                'sales' => $namaSales,
                'kotor' => $kotor,
                'biaya' => $biaya,
                'persen' => $kotor > 0 ? $persen : 100,
            ];

            if ($isLolos) {
                $achieve++;
                $achievedPerMonth[$monthKey]++;
                $achievedPerDay[$monthKey][$dateKey]++;
                $perSales[$salesKey]['lolos']++;
                if ($st === 'lolos_kosong' && $kotor > 0) {
                    $kosongList[] = $item;
                }
            } else {
                $urut = $komp;
                arsort($urut);
                $komponenTerbesar = array_key_first($urut);
                $melewati[] = array_merge($item, [
                    'penyebab' => $kotor > 0 ? $komponenTerbesar : null,
                    'penyebab_nilai' => $kotor > 0 ? $komp[$komponenTerbesar] : 0,
                ]);
            }
        }

        $progress = $totalCount > 0 ? round(($achieve / $totalCount) * 100, 2) : 0;
        $jumlahMelewati = $totalCount - $achieve;

        $monthlyData = [];
        $monthlyProgress = [];
        foreach ($totalPerMonth as $month => $total) {
            $monthlyData[$month] = $achievedPerMonth[$month];
            $monthlyProgress[$month] = $total > 0 ? round(($achievedPerMonth[$month] / $total) * 100, 2) : 0;
        }
        ksort($monthlyData);
        ksort($monthlyProgress);

        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        foreach ($totalPerDay as $month => $days) {
            foreach ($days as $date => $total) {
                $dailyBreakdownPerMonth[$month][$date] = $achievedPerDay[$month][$date];
                $dailyProgressPerMonth[$month][$date] = $total > 0 ? round(($achievedPerDay[$month][$date] / $total) * 100, 2) : 0;
            }
        }
        ksort($dailyBreakdownPerMonth);

        $gapRaw = ($progress > $nilaiTarget) ? 0 : ($progress - $nilaiTarget);
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        $gap = $gap === '' || $gap === '-' ? '0' : $gap;

        $karyawanData = $personId !== null ? karyawan::find($personId) : null;
        $kodeKaryawan = $karyawanData?->kode_karyawan;

        $person = null;
        if ($personId !== null) {
            $ada = (bool) ($kodeKaryawan && isset($perSales[$kodeKaryawan]));
            $person = [
                'nama' => $karyawanData?->nama_lengkap ?? '-',
                'ada' => $ada,
                'transaksi' => $ada ? $perSales[$kodeKaryawan]['transaksi'] : 0,
                'lolos' => $ada ? $perSales[$kodeKaryawan]['lolos'] : 0,
                'kotor' => $ada ? $perSales[$kodeKaryawan]['kotor'] : 0,
                'biaya' => $ada ? $perSales[$kodeKaryawan]['biaya'] : 0,
            ];
        }

        $perBulan = [];
        foreach ($totalPerMonth as $month => $total) {
            $perBulan[$month] = ['total' => $total, 'lolos' => $achievedPerMonth[$month]];
        }
        ksort($perBulan);

        $kontrol = [
            ['kunci' => 'lolos_db', 'a' => $achieve, 'b' => $lolosDb ? (int) $lolosDb->lolos : null],
            ['kunci' => 'total_db', 'a' => $totalCount, 'b' => $lolosDb ? (int) $lolosDb->total : null],
            ['kunci' => 'lolos_status', 'a' => $achieve, 'b' => $status['lolos_kosong'] + $status['lolos_batas']],
            ['kunci' => 'lolos_bulan', 'a' => $achieve, 'b' => array_sum(array_column($perBulan, 'lolos'))],
            ['kunci' => 'lolos_sales', 'a' => $achieve, 'b' => array_sum(array_column($perSales, 'lolos'))],
            ['kunci' => 'total_bulan', 'a' => $totalCount, 'b' => array_sum(array_column($perBulan, 'total'))],
            ['kunci' => 'total_sales', 'a' => $totalCount, 'b' => array_sum(array_column($perSales, 'transaksi'))],
            ['kunci' => 'total_status', 'a' => $totalCount, 'b' => array_sum($status)],
        ];

        $cek = [
            ['kunci' => 'lolos_kosong', 'jumlah' => $status['lolos_kosong']],
            ['kunci' => 'kotor_nol', 'jumlah' => $status['kotor_nol']],
            ['kunci' => 'tanpa_sales', 'jumlah' => $tanpaSales],
            ['kunci' => 'belum_valid', 'jumlah' => $dbBelumValid],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal],
        ];

        usort($melewati, fn($a, $b) => $b['persen'] <=> $a['persen']);
        usort($kosongList, fn($a, $b) => $b['kotor'] <=> $a['kotor']);
        uasort($perSales, fn($a, $b) => ($b['kotor'] > 0 ? $b['biaya'] / $b['kotor'] : 0) <=> ($a['kotor'] > 0 ? $a['biaya'] / $a['kotor'] : 0));

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => round($progress, 1),
            'gap' => $gap,
            'pie_chart' => ['above' => $achieve, 'below' => max(0, $jumlahMelewati)],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'cac',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'batas' => $batas,
                    'progress' => $progress,
                    'total' => $totalCount,
                    'berhasil' => $achieve,
                    'melewati' => $jumlahMelewati,
                    'sum_kotor' => $sumKotor,
                    'sum_biaya' => $sumBiaya,
                    'sumber' => [
                        'total_semua' => $totalSemua,
                        'total_tahun' => $totalTahun,
                        'tahun_lain' => max(0, $totalSemua - $totalTahun - $tanpaTanggal),
                        'tanpa_tanggal' => $tanpaTanggal,
                        'valid' => $totalCount,
                        'belum_valid' => $dbBelumValid,
                    ],
                    'status' => $status,
                    'distribusi' => $distribusi,
                    'komponen' => $totalKomp,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'per_bulan' => $perBulan,
                    'per_sales' => array_values($perSales),
                    'melewati_list' => array_slice($melewati, 0, 20),
                    'kosong_list' => array_slice($kosongList, 0, 20),
                    'person' => $person,
                ],
            ],
        ]);
    }

    public function calculateEvaluasiKinerjaSales($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");
            return 0;
        }

        $Saless = karyawan::select('id', 'kode_karyawan')
            ->where('status_aktif', '1')
            ->whereNot('jabatan', 'Outsource')
            ->where('kode_karyawan', 'NOT LIKE', 'OL%')
            ->whereNot('jabatan', 'Pilih Jabatan')
            ->whereNotNull('nip')
            ->whereNot('divisi', 'Direksi')
            ->where('jabatan', 'Sales')
            ->get();

        if ($Saless->isEmpty()) {
            return 0;
        }

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = min(Carbon::create($tahun, 12, 31), now());

        if ($startDate > $endDate) {
            return 0;
        }

        $period = CarbonPeriod::create($startDate, $endDate);

        $activities = Aktivitas::select('id_sales', 'created_at')
            ->whereYear('created_at', $tahun)
            ->whereIn('id_sales', $Saless->pluck('kode_karyawan'))
            ->get()
            ->groupBy(function ($item) {
                return $item->id_sales . '_' . Carbon::parse($item->created_at)->format('Y-m-d');
            });

        $totalHariKerja = 0;
        $totalAktif = 0;

        foreach ($period as $date) {
            if ($date->isWeekend()) {
                continue;
            }

            $totalHariKerja++;
            $dateKey = $date->format('Y-m-d');

            foreach ($Saless as $sales) {
                $key = $sales->kode_karyawan . '_' . $dateKey;
                if (isset($activities[$key])) {
                    $totalAktif++;
                }
            }
        }

        $totalKemungkinan = $totalHariKerja * $Saless->count();

        if ($totalKemungkinan == 0) {
            return 0;
        }

        $progress = ($totalAktif / $totalKemungkinan) * 100;

        return round($progress, 2);
    }

    public function calculateEvaluasiKinerjaSalesDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        $emptyResponse = [
            'progress' => 0,
            'gap' => 0,
            'pie_chart' => ['above' => 0, 'below' => 0],
            'monthly_data' => [],
            'daily_breakdown_per_month' => [],
            'monthly_progress' => [],
            'daily_progress_per_month' => [],
        ];

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $Saless = karyawan::select('id', 'kode_karyawan', 'nama_lengkap')
            ->where('Divisi', '!=', 'Direksi')
            ->where('status_aktif', '1')
            ->whereNot('jabatan', 'Outsource')
            ->where('kode_karyawan', 'NOT LIKE', 'OL%')
            ->whereNot('jabatan', 'Pilih Jabatan')
            ->whereNotNull('nip')
            ->where('jabatan', 'Sales')
            ->get();

        if ($Saless->isEmpty()) {
            return $emptyResponse;
        }

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = min(Carbon::create($tahun, 12, 31), now());

        if ($startDate > $endDate) {
            return $emptyResponse;
        }

        $period = CarbonPeriod::create($startDate, $endDate);

        $kodeAktif = array_flip($Saless->pluck('kode_karyawan')->filter()->all());
        $aktivitasTahun = Aktivitas::select('id_sales', 'created_at')->whereYear('created_at', $tahun)->get();

        $hitungHarian = [];
        $totalPerKode = [];
        $diluarSales = 0;
        $tanpaSales = 0;
        $akhirPekan = 0;

        foreach ($aktivitasTahun as $act) {
            $tgl = Carbon::parse($act->created_at);
            $key = $act->id_sales . '_' . $tgl->format('Y-m-d');
            $hitungHarian[$key] = ($hitungHarian[$key] ?? 0) + 1;

            if ($act->id_sales === null || $act->id_sales === '') {
                $tanpaSales++;
            } elseif (!isset($kodeAktif[$act->id_sales])) {
                $diluarSales++;
            } else {
                $totalPerKode[$act->id_sales] = ($totalPerKode[$act->id_sales] ?? 0) + 1;
                if ($tgl->isWeekend()) {
                    $akhirPekan++;
                }
            }
        }

        $perSales = [];
        foreach ($Saless as $s) {
            $perSales[$s->kode_karyawan] = [
                'kode' => $s->kode_karyawan,
                'nama' => $s->nama_lengkap ?? $s->kode_karyawan,
                'hari_aktif' => 0,
                'aktivitas' => 0,
                'aktivitas_total' => $totalPerKode[$s->kode_karyawan] ?? 0,
            ];
        }

        $totalHariKerja = 0;
        $totalAktif = 0;
        $dailyValues = [];
        $perBulan = [];
        $matriks = [];
        $jumlahSales = $Saless->count();

        foreach ($period as $date) {
            if ($date->isWeekend()) {
                continue;
            }

            $totalHariKerja++;
            $dateKey = $date->format('Y-m-d');
            $bk = $date->format('Y-m');
            $aktifHariIni = 0;

            $perBulan[$bk] ??= ['hari_kerja' => 0, 'kemungkinan' => 0, 'aktif' => 0];
            $perBulan[$bk]['hari_kerja']++;
            $perBulan[$bk]['kemungkinan'] += $jumlahSales;

            foreach ($Saless as $sales) {
                $key = $sales->kode_karyawan . '_' . $dateKey;

                if (isset($hitungHarian[$key])) {
                    $totalAktif++;
                    $aktifHariIni++;
                    $perBulan[$bk]['aktif']++;
                    $perSales[$sales->kode_karyawan]['hari_aktif']++;
                    $perSales[$sales->kode_karyawan]['aktivitas'] += $hitungHarian[$key];
                    $matriks[$sales->kode_karyawan][$bk] = ($matriks[$sales->kode_karyawan][$bk] ?? 0) + 1;
                }
            }

            $dailyValues[$dateKey] = $aktifHariIni;
        }

        $totalKemungkinan = $totalHariKerja * $jumlahSales;

        if ($totalKemungkinan == 0) {
            return $emptyResponse;
        }

        $persentase = ($totalAktif / $totalKemungkinan) * 100;
        $progress = round($persentase, 2);

        $gapRaw = $progress - 100;
        $gap = rtrim(rtrim(sprintf('%.2f', $gapRaw), '0'), '.');

        $above = $totalAktif;
        $below = max(0, $totalKemungkinan - $totalAktif);

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];

        foreach ($dailyValues as $dateStr => $total) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            if (!isset($monthlyData[$monthKey])) {
                $monthlyData[$monthKey] = [];
            }
            $monthlyData[$monthKey][] = $total;

            if (!isset($dailyBreakdownPerMonth[$monthKey])) {
                $dailyBreakdownPerMonth[$monthKey] = [];
            }
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $total;
        }

        $monthlyAverages = [];
        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 2);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($perBulan);

        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($monthlyAverages as $month => $value) {
            $monthlyProgress[$month] = 100 > 0 ? round(($value / 100) * 100, 1) : 0;
        }

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                if (!isset($dailyProgressPerMonth[$month])) {
                    $dailyProgressPerMonth[$month] = [];
                }
                $dailyProgressPerMonth[$month][$day] = 100 > 0 ? round(($value / 100) * 100, 1) : 0;
            }
        }

        $aktivitasDipakai = array_sum(array_column($perSales, 'aktivitas'));
        $salesTanpaAktivitas = array_values(array_map(
            fn($s) => $s['nama'],
            array_filter($perSales, fn($s) => $s['hari_aktif'] === 0)
        ));

        $kontrol = [
            ['kunci' => 'hari_kerja', 'a' => $totalHariKerja, 'b' => array_sum(array_column($perBulan, 'hari_kerja'))],
            ['kunci' => 'kemungkinan', 'a' => $totalKemungkinan, 'b' => array_sum(array_column($perBulan, 'kemungkinan'))],
            ['kunci' => 'kemungkinan_kali', 'a' => $totalKemungkinan, 'b' => $totalHariKerja * $jumlahSales],
            ['kunci' => 'aktif_sales', 'a' => $totalAktif, 'b' => array_sum(array_column($perSales, 'hari_aktif'))],
            ['kunci' => 'aktif_bulan', 'a' => $totalAktif, 'b' => array_sum(array_column($perBulan, 'aktif'))],
            ['kunci' => 'aktif_harian', 'a' => $totalAktif, 'b' => array_sum($dailyValues)],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($totalAktif / $totalKemungkinan) * 100, 2)],
        ];

        $cek = [
            ['kunci' => 'sales_tanpa_aktivitas', 'jumlah' => count($salesTanpaAktivitas)],
            ['kunci' => 'aktivitas_luar_sales', 'jumlah' => $diluarSales],
            ['kunci' => 'aktivitas_tanpa_sales', 'jumlah' => $tanpaSales],
            ['kunci' => 'aktivitas_akhir_pekan', 'jumlah' => $akhirPekan],
            ['kunci' => 'aktivitas_ganda', 'jumlah' => max(0, $aktivitasDipakai - $totalAktif)],
        ];

        uasort($perSales, fn($a, $b) => $b['hari_aktif'] <=> $a['hari_aktif']);

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $above,
                'below' => $below,
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'kinerja_sales',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'jumlah_sales' => $jumlahSales,
                    'hari_kerja' => $totalHariKerja,
                    'kemungkinan' => $totalKemungkinan,
                    'aktif' => $totalAktif,
                    'total_aktivitas' => $aktivitasTahun->count(),
                    'aktivitas_dipakai' => $aktivitasDipakai,
                    'tanggal_awal' => $startDate->format('Y-m-d'),
                    'tanggal_akhir' => $endDate->format('Y-m-d'),
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'per_bulan' => $perBulan,
                    'per_sales' => array_values($perSales),
                    'matriks' => $matriks,
                    'sales_tanpa_aktivitas' => $salesTanpaAktivitas,
                ],
            ],
        ];
    }

    public function calculatePendapatanPenjualanProject($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            Log::warning("calculatePendapatanPenjualanProject: Detail tidak valid untuk target ID: {$item->id}");
            return 0;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("calculatePendapatanPenjualanProject: Nilai target atau tahun tidak valid. Tahun: {$tahun}, Target: {$nilaiTarget}");
            return 0;
        }

        $kodeKaryawan = null;

        if ($personId !== null && $personId !== 'null' && $personId !== '') {
            $karyawanData = karyawan::find($personId);
            $kodeKaryawan = $karyawanData ? $karyawanData->kode_karyawan : null;
        }

        $query = LeadProject::where('status', 'won')->where('tahun_periode', $tahun);

        if ($kodeKaryawan) {
            $query->where('lead_projects.sales_id', $kodeKaryawan);
        }

        $totalSales = (float) ($query->select(DB::raw('SUM(lead_projects.estimasi_nilai) as total_sales'))->value('total_sales') ?? 0);

        return $totalSales;
    }

    public function calculatePendapatanPenjualanProjectDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return array_merge($this->getDefaultDetailResponse(), [
                'triwulan_data' => [],
                'sales_performance' => null,
            ]);
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'triwulan_data' => [],
                'sales_performance' => null,
            ]);
        }

        $kodeKaryawan = null;
        $karyawanData = null;

        if ($personId !== null) {
            $karyawanData = karyawan::find($personId);
            $kodeKaryawan = $karyawanData ? $karyawanData->kode_karyawan : null;
        }

        $query = LeadProject::where('status', 'won')->where('tahun_periode', $tahun);

        if ($kodeKaryawan) {
            $query->where('lead_projects.sales_id', $kodeKaryawan);
        }

        $sales = $query->select('lead_projects.tahun_periode', DB::raw('SUM(lead_projects.estimasi_nilai) as total'))
            ->groupBy('lead_projects.tahun_periode')
            ->get();

        $totalSales = 0;
        $dailyBreakdownPerMonth = [];
        $monthlyDataTemp = [];
        $triwulanDataTemp = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        foreach ($sales as $row) {
            $date = Carbon::parse($row->tahun_periode);
            $dateKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');
            $total = (float) ($row->total ?? 0);

            $totalSales += $total;
            $dailyBreakdownPerMonth[$monthKey][$dateKey] = (float) number_format($total, 1, '.', '');
            $monthlyDataTemp[$monthKey] = ($monthlyDataTemp[$monthKey] ?? 0) + $total;

            $month = (int) $date->format('m');
            $triwulan = (int) ceil($month / 3);
            if (isset($triwulanDataTemp[$triwulan])) {
                $triwulanDataTemp[$triwulan] += $total;
            }
        }

        $monthlyData = [];
        foreach ($monthlyDataTemp as $month => $total) {
            $monthlyData[$month] = (float) number_format($total, 1, '.', '');
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);

        $triwulanData = [];
        for ($i = 1; $i <= 4; $i++) {
            $triwulanData['Triwulan_' . $i] = (float) number_format($triwulanDataTemp[$i], 1, '.', '');
        }

        $progressRupiah = (float) $totalSales;
        $targetGlobal = $nilaiTarget;
        $progressGlobal = $progressRupiah;
        $gap = $progressGlobal - $nilaiTarget;

        $above = $totalSales >= $targetGlobal ? 1 : 0;
        $below = 1 - $above;

        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($monthlyData as $month => $value) {
            $monthlyProgress[$month] = $targetGlobal > 0 ? (float) number_format(((float) $value / $targetGlobal) * 100, 1, '.', '') : 0;
        }

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                if (!isset($dailyProgressPerMonth[$month])) {
                    $dailyProgressPerMonth[$month] = [];
                }
                $dailyProgressPerMonth[$month][$day] = $targetGlobal > 0 ? (float) number_format(((float) $value / $targetGlobal) * 100, 1, '.', '') : 0;
            }
        }

        $salesPerformance = null;

        if ($personId === null) {
            $allSalesData = [];

            $allKaryawan = karyawan::where(function ($q) {
                $q->where('status_aktif', '1')
                    ->whereNot('jabatan', 'Outsource')
                    ->where('kode_karyawan', 'NOT LIKE', 'OL%')
                    ->whereNot('jabatan', 'Pilih Jabatan')
                    ->whereNotNull('nip')
                    ->whereNot('divisi', 'Direksi')
                    ->orWhereNull('status_aktif');
            })
            ->where(function ($q) {
                $q->where('jabatan', 'Sales')
                    ->orWhere('jabatan', 'Sales Executive')
                    ->orWhere('jabatan', 'Account Manager')
                    ->orWhereNull('jabatan')
                    ->where('status_aktif', '1');
            })->get();

            $salesKeys = $allKaryawan->pluck('kode_karyawan')->filter();

            $salesRevenues = LeadProject::where('status', 'won')
                ->where('tahun_periode', $tahun)
                ->whereIn('sales_id', $salesKeys)
                ->select('sales_id', DB::raw('SUM(estimasi_nilai) as total'))
                ->groupBy('sales_id')
                ->pluck('total', 'sales_id');

            $detailPersons = detailPersonKPI::where('id_target', $itemDetail->id)
                ->whereIn('id_karyawan', $allKaryawan->pluck('id'))
                ->get()
                ->keyBy('id_karyawan');

            foreach ($allKaryawan as $karyawanItem) {
                $salesKey = $karyawanItem->kode_karyawan;
                if (!$salesKey) continue;

                $salesRevenue = (float) ($salesRevenues[$salesKey] ?? 0);
                $detailPerson = $detailPersons->get($karyawanItem->id);
                $presentaseKemampuan = (float) ($detailPerson?->presentase_kemampuan ?? 0);
                $percentage = $presentaseKemampuan > 0 ? ($salesRevenue / $presentaseKemampuan) * 100 : 0;

                $allSalesData[] = [
                    'kode_karyawan' => (string) $salesKey,
                    'nama' => (string) ($karyawanItem->nama_lengkap ?? $karyawanItem->nama ?? $salesKey),
                    'revenue' => (float) number_format($salesRevenue, 1, '.', ''),
                    'id_detailPerson' => $detailPerson?->id,
                    'presentase_kemampuan' => (float) number_format($presentaseKemampuan, 1, '.', ''),
                    'percentage' => (float) number_format($percentage, 1, '.', ''),
                    'status' => $salesRevenue >= $presentaseKemampuan ? 'achieved' : 'pending'
                ];
            }

            $salesPerformance = [
                'type' => 'all',
                'data' => $allSalesData
            ];
        } else {
            $detailPerson = detailPersonKPI::where('id_target', $itemDetail->id)->where('id_karyawan', $personId)->first();
            $presentaseKemampuan = (float) ($detailPerson?->presentase_kemampuan ?? 0);
            $percentage = $presentaseKemampuan > 0 ? ($totalSales / $presentaseKemampuan) * 100 : 0;
            $karyawanName = $karyawanData ? ($karyawanData->nama_lengkap ?? $karyawanData->nama ?? '') : '';

            $salesPerformance = [
                'type' => 'individual',
                'data' => [
                    'kode_karyawan' => (string) $kodeKaryawan,
                    'nama' => (string) $karyawanName,
                    'revenue' => (float) number_format($totalSales, 1, '.', ''),
                    'id_detailPerson' => $detailPerson?->id,
                    'presentase_kemampuan' => (float) number_format($presentaseKemampuan, 1, '.', ''),
                    'percentage' => (float) number_format($percentage, 1, '.', ''),
                    'status' => $totalSales >= $presentaseKemampuan ? 'achieved' : 'pending'
                ]
            ];
        }

        $perStatus = LeadProject::where('tahun_periode', $tahun)
            ->selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(estimasi_nilai), 0) as nilai')
            ->groupBy('status')
            ->get()
            ->map(fn($r) => ['status' => $r->status, 'jumlah' => (int) $r->jumlah, 'nilai' => (float) $r->nilai])
            ->values()
            ->all();

        $totalTahun = array_sum(array_column($perStatus, 'jumlah'));
        $nilaiTahun = array_sum(array_column($perStatus, 'nilai'));

        $wonQuery = LeadProject::where('status', 'won')->where('tahun_periode', $tahun);
        if ($kodeKaryawan) {
            $wonQuery->where('sales_id', $kodeKaryawan);
        }
        $dbWon = (clone $wonQuery)->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(estimasi_nilai), 0) as nilai')->first();
        $wonRows = (clone $wonQuery)->get(['id', 'sales_id', 'estimasi_nilai', 'created_at']);

        $auditPerSales = [];
        $auditPerBulan = [];
        $wonTanpaSales = 0;
        $wonNilaiNol = 0;
        $auditRows = [];
        $sumRows = 0;

        foreach ($wonRows as $w) {
            $nilai = (float) $w->estimasi_nilai;
            $sumRows += $nilai;
            $sk = $w->sales_id ?: '-';
            if ($sk === '-') {
                $wonTanpaSales++;
            }
            if ($nilai <= 0) {
                $wonNilaiNol++;
            }
            $auditPerSales[$sk] ??= ['kode' => $sk, 'jumlah' => 0, 'nilai' => 0];
            $auditPerSales[$sk]['jumlah']++;
            $auditPerSales[$sk]['nilai'] += $nilai;

            $bk = $w->created_at ? Carbon::parse($w->created_at)->format('Y-m') : null;
            if ($bk) {
                $auditPerBulan[$bk] ??= ['jumlah' => 0, 'nilai' => 0];
                $auditPerBulan[$bk]['jumlah']++;
                $auditPerBulan[$bk]['nilai'] += $nilai;
            }

            $auditRows[] = [
                'id' => $w->id,
                'sales_id' => $sk,
                'nilai' => $nilai,
                'dibuat' => $w->created_at ? Carbon::parse($w->created_at)->format('Y-m-d') : null,
            ];
        }
        ksort($auditPerBulan);

        $namaSales = karyawan::whereIn('kode_karyawan', array_keys($auditPerSales))->pluck('nama_lengkap', 'kode_karyawan');
        foreach ($auditPerSales as $k => $v) {
            $auditPerSales[$k]['nama'] = $namaSales[$k] ?? ($k === '-' ? 'Tanpa sales' : $k);
        }
        uasort($auditPerSales, fn($a, $b) => $b['nilai'] <=> $a['nilai']);
        usort($auditRows, fn($a, $b) => $b['nilai'] <=> $a['nilai']);

        $nilaiWonStatus = null;
        if (!$kodeKaryawan) {
            foreach ($perStatus as $ps) {
                if ($ps['status'] === 'won') {
                    $nilaiWonStatus = $ps['nilai'];
                }
            }
            $nilaiWonStatus = $nilaiWonStatus ?? 0;
        }

        $bukanWonJumlah = 0;
        $bukanWonNilai = 0;
        $statusKosong = 0;
        foreach ($perStatus as $ps) {
            if ($ps['status'] !== 'won') {
                $bukanWonJumlah += $ps['jumlah'];
                $bukanWonNilai += $ps['nilai'];
            }
            if ($ps['status'] === null || $ps['status'] === '') {
                $statusKosong += $ps['jumlah'];
            }
        }

        $kontrol = [
            ['kunci' => 'nilai_db', 'a' => $totalSales, 'b' => (float) $dbWon->nilai],
            ['kunci' => 'nilai_rows', 'a' => $totalSales, 'b' => $sumRows],
            ['kunci' => 'nilai_sales', 'a' => $totalSales, 'b' => array_sum(array_column($auditPerSales, 'nilai'))],
            ['kunci' => 'nilai_status', 'a' => $totalSales, 'b' => $nilaiWonStatus],
            ['kunci' => 'jumlah_rows', 'a' => (int) $dbWon->jumlah, 'b' => $wonRows->count()],
            ['kunci' => 'jumlah_sales', 'a' => (int) $dbWon->jumlah, 'b' => array_sum(array_column($auditPerSales, 'jumlah'))],
        ];

        $cek = [
            ['kunci' => 'won_tanpa_sales', 'jumlah' => $wonTanpaSales, 'nilai' => null],
            ['kunci' => 'won_nilai_nol', 'jumlah' => $wonNilaiNol, 'nilai' => null],
            ['kunci' => 'bukan_won', 'jumlah' => $kodeKaryawan ? 0 : $bukanWonJumlah, 'nilai' => $kodeKaryawan ? 0 : $bukanWonNilai],
            ['kunci' => 'status_kosong', 'jumlah' => $statusKosong, 'nilai' => null],
        ];

        return [
            'progress' => round($progressGlobal, 1),
            'gap' => round($gap, 1),
            'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'triwulan_data' => $triwulanData,
            'sales_performance' => $salesPerformance,
            'analisis' => [
                'tipe' => 'penjualan_project',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $totalSales,
                    'untuk_person' => $personId !== null,
                    'nama_orang' => $karyawanData?->nama_lengkap ?? '-',
                    'kode_karyawan' => $kodeKaryawan,
                    'jumlah_won' => (int) $dbWon->jumlah,
                    'total_tahun' => $totalTahun,
                    'nilai_tahun' => $nilaiTahun,
                    'contoh_tahun_periode' => LeadProject::where('tahun_periode', $tahun)->value('tahun_periode'),
                    'per_status' => $perStatus,
                    'per_sales' => array_values($auditPerSales),
                    'per_bulan' => $auditPerBulan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'rows' => array_slice($auditRows, 0, 30),
                ],
            ],
        ];
    }

    public function calculateLeadsProject($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();

        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");
            return 0;
        }

        $totalLead = LeadProject::where('tahun_periode', $tahun)->count();

        return round($totalLead);
    }

    public function calculateLeadsProjectDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!isset($detail) || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return array_merge($this->getDefaultDetailResponse(), [
                'triwulan_data' => [],
            ]);
        }

        $tahun = (int) $detail->detail_jangka;
        $targetTahunan = (int) $detail->nilai_target;

        if ($targetTahunan <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'triwulan_data' => [],
            ]);
        }

        $leads = LeadProject::where('tahun_periode', $tahun)
            ->selectRaw('DATE(tahun_periode) as tanggal, COUNT(*) as total')
            ->groupByRaw('DATE(tahun_periode)')
            ->get();

        $totalLead = 0;
        $monthlyDataTemp = [];
        $dailyBreakdownPerMonth = [];
        $triwulanDataTemp = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        foreach ($leads as $row) {
            $date = Carbon::parse($row->tanggal);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');
            $jumlah = (int) $row->total;

            $totalLead += $jumlah;
            $monthlyDataTemp[$monthKey] = ($monthlyDataTemp[$monthKey] ?? 0) + $jumlah;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $jumlah;

            $triwulan = (int) ceil($date->month / 3);
            $triwulanDataTemp[$triwulan] += $jumlah;
        }

        ksort($monthlyDataTemp);
        ksort($dailyBreakdownPerMonth);

        $monthlyProgress = [];
        foreach ($monthlyDataTemp as $month => $value) {
            $monthlyProgress[$month] = round(($value / $targetTahunan) * 100, 1);
        }

        $dailyProgressPerMonth = [];
        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                $dailyProgressPerMonth[$month][$day] = round(($value / $targetTahunan) * 100, 1);
            }
        }

        $triwulanData = [];
        for ($i = 1; $i <= 4; $i++) {
            $triwulanData["Triwulan_$i"] = $triwulanDataTemp[$i];
        }

        $gap = $totalLead - $targetTahunan;

        $perStatus = LeadProject::where('tahun_periode', $tahun)
            ->selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(estimasi_nilai), 0) as nilai')
            ->groupBy('status')
            ->get()
            ->map(fn($r) => ['status' => $r->status, 'jumlah' => (int) $r->jumlah, 'nilai' => (float) $r->nilai])
            ->values()
            ->all();

        $dbTotal = LeadProject::where('tahun_periode', $tahun)->count();
        $semuaLead = LeadProject::where('tahun_periode', $tahun)->get(['id', 'sales_id', 'status', 'estimasi_nilai', 'created_at']);

        $auditPerSales = [];
        $auditPerBulan = [];
        $tanpaSales = 0;
        $statusKosong = 0;
        $estimasiKosong = 0;
        $terbaru = [];

        foreach ($semuaLead as $l) {
            $sk = $l->sales_id ?: '-';
            if ($sk === '-') {
                $tanpaSales++;
            }
            if ($l->status === null || $l->status === '') {
                $statusKosong++;
            }
            if ((float) $l->estimasi_nilai <= 0) {
                $estimasiKosong++;
            }
            $auditPerSales[$sk] ??= ['kode' => $sk, 'jumlah' => 0, 'won' => 0];
            $auditPerSales[$sk]['jumlah']++;
            if ($l->status === 'won') {
                $auditPerSales[$sk]['won']++;
            }

            $bk = $l->created_at ? Carbon::parse($l->created_at)->format('Y-m') : null;
            if ($bk) {
                $auditPerBulan[$bk] = ($auditPerBulan[$bk] ?? 0) + 1;
            }

            $terbaru[] = [
                'id' => $l->id,
                'sales_id' => $sk,
                'status' => $l->status,
                'estimasi' => (float) $l->estimasi_nilai,
                'dibuat' => $l->created_at ? Carbon::parse($l->created_at)->format('Y-m-d') : null,
            ];
        }
        ksort($auditPerBulan);

        $namaSales = karyawan::whereIn('kode_karyawan', array_keys($auditPerSales))->pluck('nama_lengkap', 'kode_karyawan');
        foreach ($auditPerSales as $k => $v) {
            $auditPerSales[$k]['nama'] = $namaSales[$k] ?? ($k === '-' ? 'Tanpa sales' : $k);
        }
        uasort($auditPerSales, fn($a, $b) => $b['jumlah'] <=> $a['jumlah']);
        usort($terbaru, fn($a, $b) => strcmp((string) $b['dibuat'], (string) $a['dibuat']));

        $kontrol = [
            ['kunci' => 'jumlah_db', 'a' => $totalLead, 'b' => $dbTotal],
            ['kunci' => 'jumlah_rows', 'a' => $totalLead, 'b' => $semuaLead->count()],
            ['kunci' => 'jumlah_status', 'a' => $totalLead, 'b' => array_sum(array_column($perStatus, 'jumlah'))],
            ['kunci' => 'jumlah_sales', 'a' => $totalLead, 'b' => array_sum(array_column($auditPerSales, 'jumlah'))],
            ['kunci' => 'jumlah_bulan', 'a' => $totalLead, 'b' => array_sum($auditPerBulan)],
        ];

        $bukanWon = 0;
        foreach ($perStatus as $ps) {
            if ($ps['status'] !== 'won') {
                $bukanWon += $ps['jumlah'];
            }
        }

        $cek = [
            ['kunci' => 'lead_bukan_won', 'jumlah' => $bukanWon],
            ['kunci' => 'tanpa_sales', 'jumlah' => $tanpaSales],
            ['kunci' => 'status_kosong', 'jumlah' => $statusKosong],
            ['kunci' => 'estimasi_kosong', 'jumlah' => $estimasiKosong],
            ['kunci' => 'tanpa_created_at', 'jumlah' => $semuaLead->whereNull('created_at')->count()],
        ];

        return [
            'progress' => round($totalLead),
            'gap' => $gap,
            'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            'pie_chart' => [
                'above' => $totalLead >= $targetTahunan ? 1 : 0,
                'below' => $totalLead >= $targetTahunan ? 0 : 1,
            ],
            'monthly_data' => $monthlyDataTemp,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'triwulan_data' => $triwulanData,
            'analisis' => [
                'tipe' => 'leads_project',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $targetTahunan,
                    'progress' => $totalLead,
                    'contoh_tahun_periode' => LeadProject::where('tahun_periode', $tahun)->value('tahun_periode'),
                    'per_status' => $perStatus,
                    'per_sales' => array_values($auditPerSales),
                    'per_bulan' => $auditPerBulan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'terbaru' => array_slice($terbaru, 0, 30),
                ],
            ],
        ];
    }
}