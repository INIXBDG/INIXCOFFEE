<?php

namespace App\Services\KPI\Jabatan;

use App\Models\detailPersonKPI;
use App\Models\karyawan;
use App\Models\LeadProject;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProjectKPIService
{
    use KPIDefaultResponseTrait;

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

        $totalSales = (float) (LeadProject::where('status', 'won')
            ->where('tahun_periode', $tahun)
            ->select(DB::raw('SUM(lead_projects.estimasi_nilai) as total_sales'))
            ->value('total_sales') ?? 0);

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

        $sales = LeadProject::where('status', 'won')
            ->where('tahun_periode', $tahun)
            ->select('lead_projects.tahun_periode', DB::raw('SUM(lead_projects.estimasi_nilai) as total'))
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
                    'status' => $salesRevenue >= $presentaseKemampuan ? 'achieved' : 'pending',
                ];
            }

            $salesPerformance = [
                'type' => 'all',
                'data' => $allSalesData,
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
                    'status' => $totalSales >= $presentaseKemampuan ? 'achieved' : 'pending',
                ],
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

        $nilaiWonStatus = 0;
        foreach ($perStatus as $ps) {
            if ($ps['status'] === 'won') {
                $nilaiWonStatus = $ps['nilai'];
            }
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

        $jumlahWon = (int) $dbWon->jumlah;
        $rataNilaiWon = $jumlahWon > 0 ? round($totalSales / $jumlahWon, 1) : 0;
        $winValueRate = $nilaiTahun > 0 ? round(($totalSales / $nilaiTahun) * 100, 1) : 0;

        $kontrol = [
            ['kunci' => 'nilai_db', 'a' => $totalSales, 'b' => (float) $dbWon->nilai],
            ['kunci' => 'nilai_rows', 'a' => $totalSales, 'b' => $sumRows],
            ['kunci' => 'nilai_sales', 'a' => $totalSales, 'b' => array_sum(array_column($auditPerSales, 'nilai'))],
            ['kunci' => 'nilai_status', 'a' => $totalSales, 'b' => $nilaiWonStatus],
            ['kunci' => 'jumlah_rows', 'a' => $jumlahWon, 'b' => $wonRows->count()],
            ['kunci' => 'jumlah_sales', 'a' => $jumlahWon, 'b' => array_sum(array_column($auditPerSales, 'jumlah'))],
        ];

        $cek = [
            ['kunci' => 'won_tanpa_sales', 'jumlah' => $wonTanpaSales, 'nilai' => null],
            ['kunci' => 'won_nilai_nol', 'jumlah' => $wonNilaiNol, 'nilai' => null],
            ['kunci' => 'bukan_won', 'jumlah' => $bukanWonJumlah, 'nilai' => $bukanWonNilai],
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
                    'jumlah_won' => $jumlahWon,
                    'rata_nilai_won' => $rataNilaiWon,
                    'win_value_rate' => $winValueRate,
                    'bukan_won_jumlah' => $bukanWonJumlah,
                    'bukan_won_nilai' => $bukanWonNilai,
                    'total_tahun' => $totalTahun,
                    'nilai_tahun' => $nilaiTahun,
                    'contoh_tahun_periode' => LeadProject::where('tahun_periode', $tahun)->value('tahun_periode'),
                    'per_status' => $perStatus,
                    'per_sales' => array_values($auditPerSales),
                    'per_bulan' => $auditPerBulan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'rows' => $auditRows,
                    'total_rows' => count($auditRows),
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

        $jumlahWon = 0;
        $bukanWon = 0;
        foreach ($perStatus as $ps) {
            if ($ps['status'] === 'won') {
                $jumlahWon += $ps['jumlah'];
            } else {
                $bukanWon += $ps['jumlah'];
            }
        }

        $bulanAktif = count($auditPerBulan);
        $rataPerBulan = $bulanAktif > 0 ? round($totalLead / $bulanAktif, 1) : 0;
        $winRate = $totalLead > 0 ? round(($jumlahWon / $totalLead) * 100, 1) : 0;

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
                    'jumlah_won' => $jumlahWon,
                    'jumlah_non_won' => $bukanWon,
                    'win_rate' => $winRate,
                    'bulan_aktif' => $bulanAktif,
                    'rata_per_bulan' => $rataPerBulan,
                    'contoh_tahun_periode' => LeadProject::where('tahun_periode', $tahun)->value('tahun_periode'),
                    'per_status' => $perStatus,
                    'per_sales' => array_values($auditPerSales),
                    'per_bulan' => $auditPerBulan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                    'terbaru' => $terbaru,
                    'total_terbaru' => count($terbaru),
                ],
            ],
        ];
    }
}