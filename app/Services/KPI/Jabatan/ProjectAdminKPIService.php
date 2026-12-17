<?php

namespace App\Services\KPI\Jabatan;

use App\Models\colaborator;
use App\Models\QuarterEvent;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProjectAdminKPIService
{
    use KPIDefaultResponseTrait;

    public function calculateEfektifitasDiitalMarketing($item, $personId)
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

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $quartersWith = [];
        $dataColaborator = colaborator::select('created_at')->whereBetween('created_at', [$start, $end])->get();

        foreach ($dataColaborator as $colab) {
            $month = $colab->created_at->month;
            $quarter = (int) ceil($month / 3);
            $quartersWith[$quarter] = true;
        }

        return (string) round(count($quartersWith));
    }

    public function calculateEfektifitasDiitalMarketingDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $detail = $details->first();

        if (is_null($detail) || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 1) {
            if ($tahun < 2000 || $tahun > now()->year + 1) {
                $tahun = now()->year;
            }
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $dataColaborator = colaborator::select('id', 'created_at')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get();
        $totalData = $dataColaborator->count();

        if ($totalData === 0) {
            return array_merge($this->getDefaultDetailResponse(), [
                'gap' => rtrim(rtrim(sprintf('%.1f', (float) (0 - $nilaiTarget)), '0'), '.'),
                'pie_chart' => ['above' => 0, 'below' => 4],
            ]);
        }

        $totalQuarters = 4;
        $quartersWith = [];
        $dailyValues = [];

        $kuartalStats = [
            1 => ['kuartal' => 'Q1', 'rentang' => 'Jan – Mar', 'jumlah' => 0, 'bulan' => []],
            2 => ['kuartal' => 'Q2', 'rentang' => 'Apr – Jun', 'jumlah' => 0, 'bulan' => []],
            3 => ['kuartal' => 'Q3', 'rentang' => 'Jul – Sep', 'jumlah' => 0, 'bulan' => []],
            4 => ['kuartal' => 'Q4', 'rentang' => 'Okt – Des', 'jumlah' => 0, 'bulan' => []],
        ];
        $volumePerBulan = [];
        $daftarKolaborator = [];

        foreach ($dataColaborator as $colab) {
            $month = (int) $colab->created_at->month;
            $quarter = (int) ceil($month / 3);
            $quartersWith[$quarter] = true;

            $dateKey = $colab->created_at->format('Y-m-d');
            $monthKey = $colab->created_at->format('Y-m');
            $dailyValues[$dateKey][] = 1;

            $kuartalStats[$quarter]['jumlah']++;
            $kuartalStats[$quarter]['bulan'][$monthKey] = true;
            $volumePerBulan[$monthKey] = ($volumePerBulan[$monthKey] ?? 0) + 1;

            $daftarKolaborator[] = [
                'id' => $colab->id,
                'tanggal' => $dateKey,
                'bulan' => $monthKey,
                'kuartal' => 'Q'.$quarter,
            ];
        }

        $filledQuartersCount = count($quartersWith);
        $progress = (float) round((float) $filledQuartersCount);

        $gapRaw = (float) ($progress - $nilaiTarget);
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $above = (int) $filledQuartersCount;
        $below = (int) ($totalQuarters - $filledQuartersCount);

        $dailyAverages = [];
        foreach ($dailyValues as $dateStr => $values) {
            $dailyAverages[$dateStr] = (float) round(array_sum($values) / count($values), 1);
        }

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyAverages as $dateStr => $avg) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;

            $progressVal = (float) round(min($avg * 100, 100), 1);

            $monthlyProgress[$monthKey][] = $progressVal;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $progressVal;
        }

        $monthlyAverages = [];
        $monthlyProgressAvg = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = (float) round(array_sum($dailyVals) / count($dailyVals), 1);
        }

        foreach ($monthlyProgress as $month => $vals) {
            $monthlyProgressAvg[$month] = (float) round(array_sum($vals) / count($vals), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAvg);
        ksort($dailyProgressPerMonth);
        ksort($volumePerBulan);

        $perKuartalRows = [];
        foreach ($kuartalStats as $qNum => $v) {
            $bulanAktif = array_keys($v['bulan']);
            sort($bulanAktif);
            $perKuartalRows[] = [
                'kuartal' => $v['kuartal'],
                'rentang' => $v['rentang'],
                'jumlah' => $v['jumlah'],
                'terisi' => $v['jumlah'] > 0,
                'bulan_aktif' => $bulanAktif,
            ];
        }

        $perBulanRows = [];
        for ($m = 1; $m <= 12; ++$m) {
            $bk = sprintf('%04d-%02d', $tahun, $m);
            $jml = (int) ($volumePerBulan[$bk] ?? 0);
            $perBulanRows[] = [
                'bulan' => $bk,
                'kuartal' => 'Q'.(int) ceil($m / 3),
                'jumlah' => $jml,
                'ada' => $jml > 0,
            ];
        }

        $bulanAktifCount = count($volumePerBulan);
        $bulanKosongCount = 12 - $bulanAktifCount;

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'pa_digital_marketing',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'kuartal_terisi' => $filledQuartersCount,
                    'kuartal_kosong' => $below,
                    'total_kolaborator' => $totalData,
                    'rata_per_kuartal_aktif' => $filledQuartersCount > 0 ? round($totalData / $filledQuartersCount, 1) : 0,
                    'bulan_aktif' => $bulanAktifCount,
                    'bulan_kosong' => $bulanKosongCount,
                    'per_kuartal' => $perKuartalRows,
                    'per_bulan' => $perBulanRows,
                    'daftar_kolaborator' => $daftarKolaborator,
                    'kontrol' => [
                        ['kunci' => 'kuartal_terisi', 'a' => $filledQuartersCount, 'b' => count(array_filter($perKuartalRows, fn ($r) => $r['terisi']))],
                        ['kunci' => 'total_kuartal', 'a' => $totalData, 'b' => array_sum(array_column($perKuartalRows, 'jumlah'))],
                        ['kunci' => 'total_bulan', 'a' => $totalData, 'b' => array_sum(array_column($perBulanRows, 'jumlah'))],
                    ],
                    'cek' => [
                        ['kunci' => 'kuartal_kosong', 'jumlah' => $below],
                        ['kunci' => 'bulan_kosong', 'jumlah' => $bulanKosongCount],
                    ],
                ],
            ],
        ];
    }

    public function calculateWebinar($item, $personId)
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

        $dataPelaksanaanWebinar = QuarterEvent::whereHas('mapping', function ($query) use ($tahun) {
            $query->where('year', $tahun);
        })->count();

        if ($dataPelaksanaanWebinar <= 0) {
            return 0;
        }

        $progress = $dataPelaksanaanWebinar;

        return $progress;
    }

    public function calculateWebinarDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !$detail->detail_jangka) {
            return $this->getDefaultDetailResponse();
        }

        $tahun = (int) $detail->detail_jangka;
        $target = (int) $detail->nilai_target;

        if ($target <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $dataWebinar = QuarterEvent::with('mapping')
            ->whereHas('mapping', function ($query) use ($tahun) {
                $query->where('year', $tahun);
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $totalData = $dataWebinar->count();

        if ($totalData <= 0) {
            return array_merge($this->getDefaultDetailResponse(), [
                'gap' => rtrim(rtrim(sprintf('%.1f', (float) (0 - $target)), '0'), '.'),
                'pie_chart' => ['above' => 0, 'below' => 4],
            ]);
        }

        $progress = $totalData;
        $gapRaw = $progress - $target;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $quartersWith = [];
        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $kuartalCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $daftarWebinar = [];
        $tanpaMapping = 0;

        foreach ($dataWebinar as $webinar) {
            if (!$webinar->mapping) {
                ++$tanpaMapping;
                continue;
            }

            $mapYear = (int) $webinar->mapping->year;
            $mapMonth = (int) $webinar->mapping->month;

            $quarter = (int) ceil($mapMonth / 3);
            $quartersWith[$quarter] = true;
            $kuartalCounts[$quarter]++;

            $monthKey = sprintf('%04d-%02d', $mapYear, $mapMonth);
            $dayKey = $webinar->created_at->format('Y-m-d');

            if (!isset($monthlyData[$monthKey])) {
                $monthlyData[$monthKey] = 0;
            }
            $monthlyData[$monthKey]++;

            if (!isset($dailyBreakdownPerMonth[$monthKey])) {
                $dailyBreakdownPerMonth[$monthKey] = [];
            }
            if (!isset($dailyBreakdownPerMonth[$monthKey][$dayKey])) {
                $dailyBreakdownPerMonth[$monthKey][$dayKey] = 0;
            }
            $dailyBreakdownPerMonth[$monthKey][$dayKey]++;

            $daftarWebinar[] = [
                'id' => $webinar->id,
                'bulan_mapping' => $monthKey,
                'kuartal' => 'Q'.$quarter,
                'tanggal_catat' => $dayKey,
            ];
        }

        $above = count($quartersWith);
        $below = 4 - $above;

        $monthlyProgressAvg = $monthlyData;
        $dailyProgressPerMonth = $dailyBreakdownPerMonth;

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAvg);
        ksort($dailyProgressPerMonth);

        $perBulanRows = [];
        for ($m = 1; $m <= 12; ++$m) {
            $bk = sprintf('%04d-%02d', $tahun, $m);
            $jml = (int) ($monthlyData[$bk] ?? 0);
            $perBulanRows[] = [
                'bulan' => $bk,
                'kuartal' => 'Q'.(int) ceil($m / 3),
                'jumlah' => $jml,
                'ada' => $jml > 0,
            ];
        }

        $rentangQ = [1 => 'Jan – Mar', 2 => 'Apr – Jun', 3 => 'Jul – Sep', 4 => 'Okt – Des'];
        $perKuartalRows = [];
        foreach ($kuartalCounts as $qNum => $jml) {
            $perKuartalRows[] = [
                'kuartal' => 'Q'.$qNum,
                'rentang' => $rentangQ[$qNum],
                'jumlah' => $jml,
                'porsi' => $totalData > 0 ? round(($jml / $totalData) * 100, 1) : 0,
            ];
        }

        $sisaTarget = max(0, $target - $progress);
        $persenTarget = $target > 0 ? round(($progress / $target) * 100, 1) : 0;
        $bulanAktif = count($monthlyData);
        $bulanKosong = 12 - $bulanAktif;

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'pa_webinar',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $target,
                    'progress' => $progress,
                    'persen_target' => $persenTarget,
                    'sisa_target' => $sisaTarget,
                    'kuartal_terisi' => $above,
                    'kuartal_kosong' => $below,
                    'bulan_aktif' => $bulanAktif,
                    'bulan_kosong' => $bulanKosong,
                    'per_bulan' => $perBulanRows,
                    'per_kuartal' => $perKuartalRows,
                    'daftar_webinar' => $daftarWebinar,
                    'kontrol' => [
                        ['kunci' => 'total_bulan', 'a' => $totalData - $tanpaMapping, 'b' => array_sum(array_column($perBulanRows, 'jumlah'))],
                        ['kunci' => 'total_kuartal', 'a' => $totalData - $tanpaMapping, 'b' => array_sum(array_column($perKuartalRows, 'jumlah'))],
                        ['kunci' => 'kuartal_terisi', 'a' => $above, 'b' => count(array_filter($perKuartalRows, fn ($r) => $r['jumlah'] > 0))],
                    ],
                    'cek' => [
                        ['kunci' => 'sisa_target', 'jumlah' => $sisaTarget],
                        ['kunci' => 'kuartal_kosong', 'jumlah' => $below],
                        ['kunci' => 'tanpa_mapping', 'jumlah' => $tanpaMapping],
                    ],
                ],
            ],
        ];
    }
}