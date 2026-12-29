<?php

namespace App\Services\KPI\Jabatan;

use App\Models\Aktivitas;
use App\Models\ApprovalPendapatanSales;
use App\Models\karyawan;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

    $excludedIds = Storage::disk('local')->exists('approval_pendapatan_excluded.json')
        ? (json_decode(Storage::disk('local')->get('approval_pendapatan_excluded.json'), true) ?: [])
        : [];

    $progress = (float) (ApprovalPendapatanSales::where('status', 'valid')
        ->whereYear('tanggal_mulai', $tahun)
        ->whereNotIn('id_rkm', $excludedIds)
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

    $excludedIds = Storage::disk('local')->exists('approval_pendapatan_excluded.json')
        ? (json_decode(Storage::disk('local')->get('approval_pendapatan_excluded.json'), true) ?: [])
        : [];

    $dasar = fn() => ApprovalPendapatanSales::whereNotIn('id_rkm', $excludedIds);
    $belumValidQuery = fn() => $dasar()
        ->where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
        ->whereYear('tanggal_mulai', $tahun);

    $fields = ['total_penjualan_sales', 'total_pa', 'oleh_oleh', 'entertainment', 'total_cashback', 'total_uang_saku', 'total_akomodasi', 'biaya_transport'];

    $approvals = $dasar()
        ->with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
        ->where('status', 'valid')
        ->whereYear('tanggal_mulai', $tahun)
        ->get()
        ->groupBy(fn($r) => $r->rkm
            ? implode('|', [
                $r->rkm->materi_key,
                $r->rkm->perusahaan_key,
                Carbon::parse($r->rkm->tanggal_awal)->toDateString(),
                Carbon::parse($r->rkm->tanggal_akhir)->toDateString(),
            ])
            : 'id-' . $r->id_rkm)
        ->map(function ($group) use ($fields) {
            $row = clone $group->sortByDesc(fn($r) => (float) $r->harga_net * (int) $r->pax)->first();
            $row->setAttribute('kotor', $group->sum(fn($r) => (float) $r->harga_net * (int) $r->pax));
            $row->setAttribute('pax', $group->sum(fn($r) => (int) $r->pax));
            $row->setAttribute('baris', $group->count());
            foreach ($fields as $field) {
                $row->setAttribute($field, $group->sum(fn($r) => (float) $r->{$field}));
            }

            return $row;
        })
        ->values();

    $dbValid = $dasar()
        ->where('status', 'valid')
        ->whereYear('tanggal_mulai', $tahun)
        ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total_penjualan_sales), 0) as bersih, COALESCE(SUM(harga_net * pax), 0) as kotor')
        ->first();

    $dbBelumValid = $belumValidQuery()
        ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(total_penjualan_sales), 0) as bersih')
        ->first();

    $statusLain = $belumValidQuery()
        ->selectRaw('status, COUNT(*) as jumlah')
        ->groupBy('status')
        ->get()
        ->map(fn($r) => ['status' => $r->status, 'jumlah' => (int) $r->jumlah])
        ->values()
        ->all();

    $totalSemua = $dasar()->count();
    $totalTahun = $dasar()->whereYear('tanggal_mulai', $tahun)->count();
    $tanpaTanggal = $dasar()->whereNull('tanggal_mulai')->count();
    $barisValid = (int) $approvals->sum('baris');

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
        $kotor = (float) $row->kotor;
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
            'harga' => (int) $row->pax > 0 ? round($kotor / (int) $row->pax) : 0,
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
        ['kunci' => 'jumlah_db', 'a' => $barisValid, 'b' => (int) $dbValid->jumlah],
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
                    'valid' => $barisValid,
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

    $excludedIds = Storage::disk('local')->exists('approval_pendapatan_excluded.json')
        ? (json_decode(Storage::disk('local')->get('approval_pendapatan_excluded.json'), true) ?: [])
        : [];

    $fields = ['total_pa', 'oleh_oleh', 'entertainment', 'total_cashback', 'total_uang_saku', 'total_akomodasi', 'biaya_transport'];

    $data = ApprovalPendapatanSales::with('rkm')
        ->where('status', 'valid')
        ->whereYear('tanggal_mulai', $tahun)
        ->whereNotIn('id_rkm', $excludedIds)
        ->get()
        ->groupBy(fn($r) => $r->rkm
            ? implode('|', [
                $r->rkm->materi_key,
                $r->rkm->perusahaan_key,
                Carbon::parse($r->rkm->tanggal_awal)->toDateString(),
                Carbon::parse($r->rkm->tanggal_akhir)->toDateString(),
            ])
            : 'id-' . $r->id_rkm)
        ->map(function ($group) use ($fields) {
            $row = [
                'kotor' => $group->sum(fn($r) => (float) $r->harga_net * (int) $r->pax),
                'biaya' => 0,
            ];
            foreach ($fields as $field) {
                $row['biaya'] += $group->sum(fn($r) => (float) $r->{$field});
            }

            return $row;
        })
        ->values();

    if ($data->isEmpty()) {
        return 0;
    }

    $achieve = $data->filter(fn($r) => $r['biaya'] <= 0 || ($r['kotor'] > 0 && ($r['biaya'] / $r['kotor']) * 100 <= 10))->count();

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

    $excludedIds = Storage::disk('local')->exists('approval_pendapatan_excluded.json')
        ? (json_decode(Storage::disk('local')->get('approval_pendapatan_excluded.json'), true) ?: [])
        : [];

    $dasar = fn() => ApprovalPendapatanSales::whereNotIn('id_rkm', $excludedIds);
    $fields = ['total_pa', 'oleh_oleh', 'entertainment', 'total_cashback', 'total_uang_saku', 'total_akomodasi', 'biaya_transport'];

    $data = $dasar()
        ->with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
        ->where('status', 'valid')
        ->whereYear('tanggal_mulai', $tahun)
        ->get()
        ->groupBy(fn($r) => $r->rkm
            ? implode('|', [
                $r->rkm->materi_key,
                $r->rkm->perusahaan_key,
                Carbon::parse($r->rkm->tanggal_awal)->toDateString(),
                Carbon::parse($r->rkm->tanggal_akhir)->toDateString(),
            ])
            : 'id-' . $r->id_rkm)
        ->map(function ($group) use ($fields) {
            $row = clone $group->sortByDesc(fn($r) => (float) $r->harga_net * (int) $r->pax)->first();
            $row->setAttribute('kotor', $group->sum(fn($r) => (float) $r->harga_net * (int) $r->pax));
            foreach ($fields as $field) {
                $row->setAttribute($field, $group->sum(fn($r) => (float) $r->{$field}));
            }

            return $row;
        })
        ->values();

    $dbBelumValid = $dasar()
        ->where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
        ->whereYear('tanggal_mulai', $tahun)
        ->count();
    $totalSemua = $dasar()->count();
    $totalTahun = $dasar()->whereYear('tanggal_mulai', $tahun)->count();
    $tanpaTanggal = $dasar()->whereNull('tanggal_mulai')->count();
    $barisValid = $dasar()->where('status', 'valid')->whereYear('tanggal_mulai', $tahun)->count();

    $lolosDb = null;
    try {
        $tabel = (new ApprovalPendapatanSales())->getTable();
        $biayaSql = collect($fields)->map(fn($f) => "COALESCE({$tabel}.{$f},0)")->implode('+');

        $sub = ApprovalPendapatanSales::query()
            ->leftJoin('r_k_m_s as r', fn($join) => $join->on('r.id', '=', "{$tabel}.id_rkm")->whereNull('r.deleted_at'))
            ->where("{$tabel}.status", 'valid')
            ->whereYear("{$tabel}.tanggal_mulai", $tahun)
            ->whereNotIn("{$tabel}.id_rkm", $excludedIds)
            ->selectRaw("SUM({$biayaSql}) as biaya, SUM(COALESCE({$tabel}.harga_net,0) * COALESCE({$tabel}.pax,0)) as kotor")
            ->groupByRaw("CASE WHEN r.id IS NULL THEN CONCAT('id-', {$tabel}.id_rkm) ELSE CONCAT_WS('|', r.materi_key, r.perusahaan_key, DATE(r.tanggal_awal), DATE(r.tanggal_akhir)) END");

        $lolosDb = DB::query()
            ->fromSub($sub, 'g')
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN biaya <= 0 OR (kotor > 0 AND (biaya / kotor) * 100 <= ?) THEN 1 ELSE 0 END), 0) as lolos', [$batas])
            ->first();
    } catch (\Throwable $e) {
        Log::warning('calculateCustomerAcquisitionCostDetail: ' . $e->getMessage());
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

        $kotor = (float) $row->kotor;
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
                    'valid' => $barisValid,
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
}