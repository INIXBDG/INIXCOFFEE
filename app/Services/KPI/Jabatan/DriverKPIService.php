<?php

namespace App\Services\KPI\Jabatan;

use App\Models\BiayaTransportasiDriver;
use App\Models\perbaikanKendaraan;
use App\Models\pickupDriver;
use App\Models\KondisiKendaraan;
use App\Models\HariLibur;
use App\Models\Nilaifeedback;
use App\Services\OperationalBudgetCalculator;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DriverKPIService
{
    use KPIDefaultResponseTrait;

    public function calculatePerbaikanKendaraan($item, $personId)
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

        $totalQuery = perbaikanKendaraan::whereBetween('created_at', [$start, $end]);
        $selesaiQuery = perbaikanKendaraan::whereBetween('created_at', [$start, $end])
            ->where('status', 'Selesai');

        if ($personId !== null) {
            $totalQuery->where('id_user', $personId);
            $selesaiQuery->where('id_user', $personId);
        }

        $totalData = $totalQuery->count();
        $dataDiperbaiki = $selesaiQuery->count();

        if ($totalData <= 0) {
            return 0;
        }

        return round(($dataDiperbaiki / $totalData) * 100, 1);
    }

    public function calculatePerbaikanKendaraanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (is_null($detail) || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = perbaikanKendaraan::whereBetween('created_at', [$start, $end]);

        if ($personId !== null) {
            $query->where('id_user', $personId);
        }

        $allRepairs = $query->orderBy('created_at', 'desc')->get();
        $totalData = $allRepairs->count();

        if ($totalData == 0) {
            return $this->getDefaultDetailResponse();
        }

        $dataDiperbaiki = $allRepairs->where('status', 'Selesai')->count();
        $dataBelumDiperbaiki = $totalData - $dataDiperbaiki;

        $progress = round(($dataDiperbaiki / $totalData) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $dailyValues = [];

        foreach ($allRepairs as $repair) {
            $tanggal = Carbon::parse($repair->created_at);
            $dateKey = $tanggal->format('Y-m-d');
            $nilaiItem = $repair->status === 'Selesai' ? 100 : 0;

            if (!isset($dailyValues[$dateKey])) {
                $dailyValues[$dateKey] = [];
            }
            $dailyValues[$dateKey][] = $nilaiItem;
        }

        $dailyAverages = [];
        foreach ($dailyValues as $dateStr => $values) {
            $dailyAverages[$dateStr] = round(array_sum($values) / count($values), 1);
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
            $monthlyProgress[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $avg;
        }

        $monthlyAverages = [];
        $monthlyProgressAverages = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }
        foreach ($monthlyProgress as $month => $dailyVals) {
            $monthlyProgressAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAverages);
        ksort($dailyProgressPerMonth);

        $perStatus = [];
        $perBulanRep = [];
        $antrean = [];
        $semuaPerbaikan = [];
        $statusKosong = 0;
        $antreanLama30 = 0;

        foreach ($allRepairs as $r) {
            $rawSt = trim((string) ($r->status ?? ''));
            if ($rawSt === '') {
                $statusKosong++;
            }
            $st = $rawSt !== '' ? $rawSt : '-';
            $perStatus[$st] = ($perStatus[$st] ?? 0) + 1;

            $tgl = Carbon::parse($r->created_at);
            $bk = $tgl->format('Y-m');
            $umur = (int) abs($tgl->copy()->startOfDay()->diffInDays(now()->startOfDay()));
            $isSelesai = $r->status === 'Selesai';

            $perBulanRep[$bk] ??= ['total' => 0, 'selesai' => 0];
            $perBulanRep[$bk]['total']++;
            if ($isSelesai) {
                $perBulanRep[$bk]['selesai']++;
            } else {
                if ($umur > 30) {
                    $antreanLama30++;
                }
                $antrean[] = [
                    'id' => $r->id,
                    'status' => $st,
                    'dibuat' => $tgl->format('Y-m-d'),
                    'umur' => $umur,
                ];
            }

            $semuaPerbaikan[] = [
                'id' => $r->id,
                'status' => $st,
                'dibuat' => $tgl->format('Y-m-d'),
                'bulan' => $bk,
                'umur' => $umur,
                'selesai' => $isSelesai,
            ];
        }
        ksort($perBulanRep);
        arsort($perStatus);
        usort($antrean, fn($a, $b) => $b['umur'] <=> $a['umur']);

        $kontrol = [
            ['kunci' => 'total_status', 'a' => $totalData, 'b' => array_sum($perStatus)],
            ['kunci' => 'total_bulan', 'a' => $totalData, 'b' => array_sum(array_column($perBulanRep, 'total'))],
            ['kunci' => 'selesai_bulan', 'a' => $dataDiperbaiki, 'b' => array_sum(array_column($perBulanRep, 'selesai'))],
            ['kunci' => 'antrean_count', 'a' => $dataBelumDiperbaiki, 'b' => count($antrean)],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalData > 0 ? round(($dataDiperbaiki / $totalData) * 100, 1) : 0],
        ];

        $cek = [
            ['kunci' => 'belum_selesai', 'jumlah' => $dataBelumDiperbaiki],
            ['kunci' => 'antrean_lama_30', 'jumlah' => $antreanLama30],
            ['kunci' => 'status_kosong', 'jumlah' => $statusKosong],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $dataDiperbaiki, 'below' => $dataBelumDiperbaiki],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'perbaikan_kendaraan',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total' => $totalData,
                    'selesai' => $dataDiperbaiki,
                    'belum' => $dataBelumDiperbaiki,
                    'untuk_person' => $personId !== null,
                    'per_status' => $perStatus,
                    'per_bulan' => $perBulanRep,
                    'antrean' => $antrean,
                    'semua_perbaikan' => $semuaPerbaikan,
                    'total_antrean' => count($antrean),
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateKontrolPengeluaranTransportasi($item, $personId)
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

        $query = BiayaTransportasiDriver::whereBetween('created_at', [$start, $end]);

        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $items = $query->with(['pickupDriver', 'SPJ'])->get();

        if ($items->isEmpty()) {
            return 100.0;
        }

        $weeklyGroups = $items->groupBy(function ($item) {
            return Carbon::parse($item->created_at)->startOfWeek()->format('Y-m-d');
        });

        $totalWeeks = $weeklyGroups->count();
        $countAman = 0;
        $sources = ['driver', 'spj', 'outside'];

        foreach ($weeklyGroups as $weekStart => $weekItems) {
            $summary = OperationalBudgetCalculator::weeklySummary($weekItems, $weekStart, $sources);

            if (($summary['sisa_budget'] ?? 0) >= 0) {
                $countAman++;
            }
        }

        return $totalWeeks > 0 ? round(($countAman / $totalWeeks) * 100, 1) : 100.0;
    }

    public function calculateKontrolPengeluaranTransportasiDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = BiayaTransportasiDriver::whereBetween('created_at', [$start, $end]);

        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $items = $query->with(['pickupDriver', 'SPJ'])->orderBy('created_at', 'desc')->get();

        if ($items->isEmpty()) {
            return [
                'progress' => 100.0,
                'gap' => '0',
                'pie_chart' => ['above' => 1, 'below' => 0],
                'monthly_data' => [],
                'daily_breakdown_per_month' => [],
                'monthly_progress' => [],
                'daily_progress_per_month' => [],
                'analisis' => [
                    'tipe' => 'kontrol_transportasi',
                    'data' => [
                        'tahun' => $tahun,
                        'target' => $nilaiTarget,
                        'progress' => 100.0,
                        'total_minggu' => 0,
                        'aman' => 0,
                        'lewat' => 0,
                        'total_budget' => 0,
                        'total_terpakai' => 0,
                        'total_sisa' => 0,
                        'jumlah_biaya' => 0,
                        'untuk_person' => $personId !== null,
                        'minggu' => [],
                        'per_bulan' => [],
                        'daftar_biaya' => [],
                        'kontrol' => [],
                        'cek' => [],
                    ],
                ],
            ];
        }

        $weeklyGroups = $items->groupBy(function ($item) {
            return Carbon::parse($item->created_at)->startOfWeek()->format('Y-m-d');
        });

        $sources = ['driver', 'spj', 'outside'];
        $totalWeeks = $weeklyGroups->count();
        $countAman = 0;

        $dailyProgress = [];

        $mingguList = [];
        $perBulan = [];
        $sumTerpakai = 0.0;
        $sumBudget = 0.0;
        $sumSisa = 0.0;
        $mingguTanpaBudget = 0;

        foreach ($weeklyGroups as $weekStart => $weekItems) {
            $summary = OperationalBudgetCalculator::weeklySummary($weekItems, $weekStart, $sources);

            $sisaBudget = (float) ($summary['sisa_budget'] ?? 0);
            $budgetAwal = (float) ($summary['budget_awal'] ?? 0);
            $totalTambahan = (float) ($summary['total_tambahan'] ?? 0);
            $totalBudget = $budgetAwal + $totalTambahan;
            $totalTerpakai = (float) ($summary['total_terpakai'] ?? 0);
            $aman = $sisaBudget >= 0;

            if ($totalBudget <= 0) {
                $mingguTanpaBudget++;
            }

            $mulaiStr = Carbon::parse($weekStart)->format('Y-m-d');
            $bulanKey = Carbon::parse($weekStart)->format('Y-m');

            $mingguList[] = [
                'mulai' => $mulaiStr,
                'bulan' => $bulanKey,
                'jumlah_item' => $weekItems->count(),
                'budget_awal' => $budgetAwal,
                'tambahan' => $totalTambahan,
                'budget' => $totalBudget,
                'terpakai' => $totalTerpakai,
                'sisa' => $sisaBudget,
                'aman' => $aman,
            ];

            $perBulan[$bulanKey] ??= [
                'bulan' => $bulanKey,
                'minggu' => 0,
                'aman' => 0,
                'lewat' => 0,
                'item' => 0,
                'budget' => 0.0,
                'terpakai' => 0.0,
                'sisa' => 0.0,
            ];
            $perBulan[$bulanKey]['minggu']++;
            $perBulan[$bulanKey][$aman ? 'aman' : 'lewat']++;
            $perBulan[$bulanKey]['item'] += $weekItems->count();
            $perBulan[$bulanKey]['budget'] += $totalBudget;
            $perBulan[$bulanKey]['terpakai'] += $totalTerpakai;
            $perBulan[$bulanKey]['sisa'] += $sisaBudget;

            $sumTerpakai += $totalTerpakai;
            $sumBudget += $totalBudget;
            $sumSisa += $sisaBudget;

            $weekProgress = ($totalTerpakai > 0 && $totalBudget > 0)
                ? min(100.0, ($totalBudget / $totalTerpakai) * 100)
                : 100.0;

            if ($aman) {
                $countAman++;
            }

            $currentDate = Carbon::parse($weekStart);
            $endDateOfWeek = $currentDate->copy()->endOfWeek();

            while ($currentDate->lte($endDateOfWeek)) {
                if ($currentDate->year == $tahun) {
                    $dateKey = $currentDate->format('Y-m-d');
                    $dailyProgress[$dateKey] = round($weekProgress, 1);
                }
                $currentDate->addDay();
            }
        }

        usort($mingguList, fn($a, $b) => strcmp($a['mulai'], $b['mulai']));
        ksort($perBulan);

        $daftarBiaya = [];
        $tanpaRelasi = 0;
        foreach ($items as $biaya) {
            $tgl = Carbon::parse($biaya->created_at);
            $adaPickup = $biaya->pickupDriver !== null;
            $adaSpj = $biaya->SPJ !== null;
            if (!$adaPickup && !$adaSpj) {
                $tanpaRelasi++;
            }
            $daftarBiaya[] = [
                'id' => $biaya->id,
                'tanggal' => $tgl->format('Y-m-d'),
                'minggu' => $tgl->copy()->startOfWeek()->format('Y-m-d'),
                'ada_pickup' => $adaPickup,
                'ada_spj' => $adaSpj,
            ];
        }

        $progress = $totalWeeks > 0 ? round(($countAman / $totalWeeks) * 100, 1) : 100.0;
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];

        foreach ($dailyProgress as $dateStr => $prog) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $prog;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $prog;
        }

        $monthlyAverages = [];
        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);

        $lewatCount = max(0, $totalWeeks - $countAman);
        $kontrol = [
            ['kunci' => 'total_minggu', 'a' => $totalWeeks, 'b' => array_sum(array_column($perBulan, 'minggu'))],
            ['kunci' => 'minggu_aman', 'a' => $countAman, 'b' => array_sum(array_column($perBulan, 'aman'))],
            ['kunci' => 'total_item_biaya', 'a' => $items->count(), 'b' => array_sum(array_column($perBulan, 'item'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalWeeks > 0 ? round(($countAman / $totalWeeks) * 100, 1) : 100.0],
        ];

        $cek = [
            ['kunci' => 'minggu_lewat_budget', 'jumlah' => $lewatCount],
            ['kunci' => 'minggu_tanpa_budget', 'jumlah' => $mingguTanpaBudget],
            ['kunci' => 'tanpa_pickup_spj', 'jumlah' => $tanpaRelasi],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $countAman,
                'below' => $lewatCount,
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyAverages,
            'daily_progress_per_month' => $dailyBreakdownPerMonth,
            'analisis' => [
                'tipe' => 'kontrol_transportasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_minggu' => $totalWeeks,
                    'aman' => $countAman,
                    'lewat' => $lewatCount,
                    'total_budget' => $sumBudget,
                    'total_terpakai' => $sumTerpakai,
                    'total_sisa' => $sumSisa,
                    'jumlah_biaya' => $items->count(),
                    'untuk_person' => $personId !== null,
                    'minggu' => $mingguList,
                    'per_bulan' => array_values($perBulan),
                    'daftar_biaya' => $daftarBiaya,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateReportKondisiKendaraan($item, $personId)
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

        $startPeriode = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endPeriode = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
        $hariIni = now()->startOfDay();

        if ($hariIni > $endPeriode) {
            $hariIni = $endPeriode;
        }

        $hariLibur = HariLibur::where('year', $tahun)
            ->pluck('tanggal')
            ->map(function ($d) {
                return Carbon::parse($d)->toDateString();
            })
            ->toArray();

        $query = KondisiKendaraan::whereBetween('tanggal_pemeriksaan', [$startPeriode, $hariIni])
            ->whereNotNull('tanggal_pemeriksaan');

        if ($personId !== null) {
            $query->where('user_id', $personId);
        }

        $firstReport = $query->get()
            ->filter(function ($item) use ($hariLibur) {
                return !in_array(Carbon::parse($item->tanggal_pemeriksaan)->toDateString(), $hariLibur);
            })
            ->sortBy('tanggal_pemeriksaan')
            ->first();

        if (!$firstReport) {
            return 0;
        }

        $startMinggu = Carbon::parse($firstReport->tanggal_pemeriksaan)->startOfWeek(Carbon::MONDAY);
        $today = Carbon::now();
        $dayOfWeek = $today->dayOfWeek;

        $checkUntil = $dayOfWeek < 6 ? $today->copy()->subWeek()->endOfWeek(Carbon::SUNDAY) : $today->endOfDay();

        if ($checkUntil > $endPeriode) {
            $checkUntil = $endPeriode;
        }

        $totalMinggu = max(1, ceil($startMinggu->diffInDays($checkUntil) / 7));

        $allReportsQuery = KondisiKendaraan::whereBetween('tanggal_pemeriksaan', [$startMinggu, $checkUntil])
            ->whereNotNull('tanggal_pemeriksaan');

        if ($personId !== null) {
            $allReportsQuery->where('user_id', $personId);
        }

        $allReports = $allReportsQuery->get()
            ->filter(function ($item) use ($hariLibur) {
                return !in_array(Carbon::parse($item->tanggal_pemeriksaan)->toDateString(), $hariLibur);
            });

        $jumlahReportTepat = 0;

        for ($i = 0; $i < $totalMinggu; $i++) {
            $weekStart = $startMinggu->copy()->addWeeks($i)->startOfWeek(Carbon::MONDAY);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

            if ($weekEnd > $checkUntil) {
                $weekEnd = $checkUntil;
            }

            $hasReport = $allReports->contains(function ($item) use ($weekStart, $weekEnd) {
                $tanggal = Carbon::parse($item->tanggal_pemeriksaan);
                return $tanggal->between($weekStart, $weekEnd);
            });

            if ($hasReport) {
                $jumlahReportTepat++;
            }
        }

        return round(($jumlahReportTepat / $totalMinggu) * 100, 1);
    }

    public function calculateReportKondisiKendaraanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $startPeriode = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endPeriode = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
        $hariIni = now()->startOfDay();

        if ($hariIni > $endPeriode) {
            $hariIni = $endPeriode;
        }

        $hariLibur = HariLibur::where('year', $tahun)
            ->pluck('tanggal')
            ->map(function ($d) {
                return Carbon::parse($d)->toDateString();
            })
            ->toArray();

        $query = KondisiKendaraan::whereBetween('tanggal_pemeriksaan', [$startPeriode, $hariIni])
            ->whereNotNull('tanggal_pemeriksaan');

        if ($personId !== null) {
            $query->where('user_id', $personId);
        }

        $firstReport = $query->get()
            ->filter(function ($item) use ($hariLibur) {
                return !in_array(Carbon::parse($item->tanggal_pemeriksaan)->toDateString(), $hariLibur);
            })
            ->sortBy('tanggal_pemeriksaan')
            ->first();

        if (!$firstReport) {
            return $this->getDefaultDetailResponse();
        }

        $startMinggu = Carbon::parse($firstReport->tanggal_pemeriksaan)->startOfWeek(Carbon::MONDAY);
        $today = Carbon::now();
        $dayOfWeek = $today->dayOfWeek;

        $checkUntil = $dayOfWeek < 6 ? $today->copy()->subWeek()->endOfWeek(Carbon::SUNDAY) : $today->endOfDay();

        if ($checkUntil > $endPeriode) {
            $checkUntil = $endPeriode;
        }

        $totalMinggu = max(1, ceil($startMinggu->diffInDays($checkUntil) / 7));

        $allReportsQuery = KondisiKendaraan::whereBetween('tanggal_pemeriksaan', [$startMinggu, $checkUntil])
            ->whereNotNull('tanggal_pemeriksaan');

        if ($personId !== null) {
            $allReportsQuery->where('user_id', $personId);
        }

        $rawAllReports = $allReportsQuery->orderBy('tanggal_pemeriksaan', 'desc')->get();
        $laporanDiLibur = 0;
        $allReports = $rawAllReports->filter(function ($item) use ($hariLibur, &$laporanDiLibur) {
            $isLibur = in_array(Carbon::parse($item->tanggal_pemeriksaan)->toDateString(), $hariLibur);
            if ($isLibur) {
                $laporanDiLibur++;
            }
            return !$isLibur;
        });

        $tanpaTanggalQuery = KondisiKendaraan::whereNull('tanggal_pemeriksaan');
        if ($personId !== null) {
            $tanpaTanggalQuery->where('user_id', $personId);
        }
        $tanpaTanggalCount = $tanpaTanggalQuery->count();

        $jumlahReportTepat = 0;
        $jumlahReportTidakTepat = 0;
        $weeklyData = [];
        $perBulan = [];

        for ($i = 0; $i < $totalMinggu; $i++) {
            $weekStart = $startMinggu->copy()->addWeeks($i)->startOfWeek(Carbon::MONDAY);
            $weekEnd = $weekStart->copy()->endOfWeek(Carbon::SUNDAY);

            if ($weekEnd > $checkUntil) {
                $weekEnd = $checkUntil;
            }

            $jmlReport = $allReports->filter(function ($item) use ($weekStart, $weekEnd) {
                return Carbon::parse($item->tanggal_pemeriksaan)->between($weekStart, $weekEnd);
            })->count();
            $hasReport = $jmlReport > 0;

            if ($hasReport) {
                $jumlahReportTepat++;
                $weekValue = 100;
            } else {
                $jumlahReportTidakTepat++;
                $weekValue = 0;
            }

            $bk = $weekStart->format('Y-m');
            $perBulan[$bk] ??= [
                'bulan' => $bk,
                'minggu' => 0,
                'tepat' => 0,
                'kosong' => 0,
                'laporan' => 0,
            ];
            $perBulan[$bk]['minggu']++;
            $perBulan[$bk][$hasReport ? 'tepat' : 'kosong']++;
            $perBulan[$bk]['laporan'] += $jmlReport;

            $weeklyData[] = [
                'start' => $weekStart->copy(),
                'end' => $weekEnd->copy(),
                'value' => $weekValue,
                'jumlah' => $jmlReport,
            ];
        }

        ksort($perBulan);

        $progress = round(($jumlahReportTepat / $totalMinggu) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $dailyValues = [];
        foreach ($weeklyData as $week) {
            $currentDate = $week['start']->copy();
            while ($currentDate <= $week['end']) {
                $dateKey = $currentDate->format('Y-m-d');
                if (!isset($dailyValues[$dateKey])) {
                    $dailyValues[$dateKey] = [];
                }
                $dailyValues[$dateKey][] = $week['value'];
                $currentDate->addDay();
            }
        }

        $dailyAverages = [];
        foreach ($dailyValues as $dateStr => $values) {
            $dailyAverages[$dateStr] = round(array_sum($values) / count($values), 1);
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
            $monthlyProgress[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $avg;
        }

        $monthlyAverages = [];
        $monthlyProgressAverages = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }
        foreach ($monthlyProgress as $month => $dailyVals) {
            $monthlyProgressAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAverages);
        ksort($dailyProgressPerMonth);

        $daftarLaporan = $allReports->map(function ($rep) {
            $tgl = Carbon::parse($rep->tanggal_pemeriksaan);
            return [
                'id' => $rep->id,
                'tanggal' => $tgl->format('Y-m-d'),
                'minggu_mulai' => $tgl->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'),
                'bulan' => $tgl->format('Y-m'),
            ];
        })->values()->all();

        $kontrol = [
            ['kunci' => 'total_minggu', 'a' => (int) $totalMinggu, 'b' => array_sum(array_column($perBulan, 'minggu'))],
            ['kunci' => 'minggu_tepat', 'a' => $jumlahReportTepat, 'b' => array_sum(array_column($perBulan, 'tepat'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($jumlahReportTepat / $totalMinggu) * 100, 1)],
        ];

        $cek = [
            ['kunci' => 'minggu_kosong', 'jumlah' => $jumlahReportTidakTepat],
            ['kunci' => 'laporan_di_libur', 'jumlah' => $laporanDiLibur],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggalCount],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $jumlahReportTepat, 'below' => $jumlahReportTidakTepat],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'kondisi_kendaraan',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_minggu' => (int) $totalMinggu,
                    'tepat' => $jumlahReportTepat,
                    'tidak' => $jumlahReportTidakTepat,
                    'total_report' => $allReports->count(),
                    'laporan_pertama' => Carbon::parse($firstReport->tanggal_pemeriksaan)->format('Y-m-d'),
                    'diperiksa_sampai' => $checkUntil->format('Y-m-d'),
                    'untuk_person' => $personId !== null,
                    'minggu' => array_map(fn($w) => [
                        'mulai' => $w['start']->format('Y-m-d'),
                        'akhir' => $w['end']->format('Y-m-d'),
                        'jumlah' => $w['jumlah'],
                        'ada' => $w['value'] === 100,
                    ], $weeklyData),
                    'per_bulan' => array_values($perBulan),
                    'daftar_laporan' => $daftarLaporan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateFeedbackKenyamananBerkendara($item, $personId = null)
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

        $start = Carbon::create($tahun, 1, 1)->startOfDay();
        $end = ($tahun == now()->year) ? now()->endOfDay() : Carbon::create($tahun, 12, 31)->endOfDay();

        $feedbacks = Nilaifeedback::with('rkm')
            ->select('id_rkm', 'P8')
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('P8')
            ->where('P8', '<>', '')
            ->get();

        $totalResponden = 0;
        $respondenPuas = 0;

        foreach ($feedbacks as $fb) {
            if (!Nilaifeedback::supportsP8($fb->rkm)) {
                continue;
            }
            if (!is_numeric($fb->P8)) {
                continue;
            }

            $skor = (float) $fb->P8;
            $totalResponden++;

            if ($skor >= 3.5) {
                $respondenPuas++;
            }
        }

        if ($totalResponden == 0) return 0;

        return round(($respondenPuas / $totalResponden) * 100, 1);
    }

    public function calculateFeedbackKenyamananBerkendaraDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = Carbon::create($tahun, 1, 1)->startOfDay();
        $end = ($tahun == now()->year) ? now()->endOfDay() : Carbon::create($tahun, 12, 31)->endOfDay();

        $feedbacks = Nilaifeedback::with(['rkm.materi', 'rkm.perusahaan'])
            ->select('id_rkm', 'P8', 'created_at')
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('P8')
            ->where('P8', '<>', '')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($feedbacks->isEmpty()) return $this->getDefaultDetailResponse();

        $totalSemuaTahun = Nilaifeedback::has('rkm')->whereBetween('created_at', [$start, $end])->count();

        $totalResponden = 0;
        $respondenPuas = 0;
        $totalScoreSum = 0.0;

        $monthlyDataRaw = [];
        $dailyDataRaw = [];
        $kelasGrouped = [];

        $distSkor = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $bukanAngka = 0;

        foreach ($feedbacks as $fb) {
            if (!Nilaifeedback::supportsP8($fb->rkm)) {
                continue;
            }
            if (!is_numeric($fb->P8)) {
                $bukanAngka++;
                continue;
            }

            $score = (float) $fb->P8;
            $isPuas = $score >= 3.5 ? 1 : 0;
            $bucketKey = min(4, max(1, (int) round($score)));
            $distSkor[$bucketKey]++;

            $totalResponden++;
            $totalScoreSum += $score;
            if ($isPuas) {
                $respondenPuas++;
            }

            $date = Carbon::parse($fb->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $namaMateri = $fb->rkm?->materi?->nama_materi ?? 'Tanpa Materi';
            $namaPerusahaan = $fb->rkm?->perusahaan?->nama_perusahaan ?? '-';
            $tglAwalKelas = $fb->rkm?->tanggal_awal ? Carbon::parse($fb->rkm->tanggal_awal)->format('Y-m-d') : null;
            $tglAkhirKelas = $fb->rkm?->tanggal_akhir ? Carbon::parse($fb->rkm->tanggal_akhir)->format('Y-m-d') : null;

            $kunciKelas = $namaMateri.'|'.($tglAwalKelas ?? '-');
            if (!isset($kelasGrouped[$kunciKelas])) {
                $kelasGrouped[$kunciKelas] = [
                    'nama_materi' => $namaMateri,
                    'perusahaan' => $namaPerusahaan,
                    'tanggal_awal' => $tglAwalKelas,
                    'tanggal_akhir' => $tglAkhirKelas,
                    'jumlah_peserta' => 0,
                    'puas_count' => 0,
                    'sum_skor' => 0.0,
                ];
            } elseif ($namaPerusahaan !== '-' && !str_contains($kelasGrouped[$kunciKelas]['perusahaan'], $namaPerusahaan)) {
                $kelasGrouped[$kunciKelas]['perusahaan'] = $kelasGrouped[$kunciKelas]['perusahaan'] === '-'
                    ? $namaPerusahaan
                    : $kelasGrouped[$kunciKelas]['perusahaan'].' | '.$namaPerusahaan;
            }
            $kelasGrouped[$kunciKelas]['jumlah_peserta']++;
            $kelasGrouped[$kunciKelas]['puas_count'] += $isPuas;
            $kelasGrouped[$kunciKelas]['sum_skor'] += $score;

            if (!isset($monthlyDataRaw[$monthKey])) {
                $monthlyDataRaw[$monthKey] = ['total' => 0, 'puas' => 0, 'scores' => []];
            }
            $monthlyDataRaw[$monthKey]['total']++;
            $monthlyDataRaw[$monthKey]['puas'] += $isPuas;
            $monthlyDataRaw[$monthKey]['scores'][] = $score;

            if (!isset($dailyDataRaw[$monthKey][$dayKey])) {
                $dailyDataRaw[$monthKey][$dayKey] = ['total' => 0, 'puas' => 0, 'scores' => []];
            }
            $dailyDataRaw[$monthKey][$dayKey]['total']++;
            $dailyDataRaw[$monthKey][$dayKey]['puas'] += $isPuas;
            $dailyDataRaw[$monthKey][$dayKey]['scores'][] = $score;
        }

        if ($totalResponden == 0) return $this->getDefaultDetailResponse();

        $daftarResponden = collect($kelasGrouped)
            ->map(function ($k) {
                $rataKelas = $k['jumlah_peserta'] > 0 ? ($k['sum_skor'] / $k['jumlah_peserta']) : 0.0;

                return [
                    'nama_materi' => $k['nama_materi'],
                    'perusahaan' => $k['perusahaan'],
                    'tanggal_awal' => $k['tanggal_awal'],
                    'tanggal_akhir' => $k['tanggal_akhir'],
                    'jumlah_peserta' => $k['jumlah_peserta'],
                    'puas_count' => $k['puas_count'],
                    'skor' => round($rataKelas, 1),
                    'puas' => $rataKelas >= 3.5,
                ];
            })
            ->sortBy([
                ['skor', 'asc'],
                ['tanggal_awal', 'desc'],
            ])
            ->values()
            ->all();

        $kosongP8 = max(0, $totalSemuaTahun - $totalResponden - $bukanAngka);
        $progress = round(($respondenPuas / $totalResponden) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = [];
        $monthlyProgressAverages = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];

        foreach ($monthlyDataRaw as $month => $data) {
            $monthlyAverages[$month] = round(array_sum($data['scores']) / count($data['scores']), 1);
            $monthlyProgressAverages[$month] = round(($data['puas'] / $data['total']) * 100, 1);
        }

        foreach ($dailyDataRaw as $month => $days) {
            foreach ($days as $day => $data) {
                $dailyBreakdownPerMonth[$month][$day] = round(array_sum($data['scores']) / count($data['scores']), 1);
                $dailyProgressPerMonth[$month][$day] = round(($data['puas'] / $data['total']) * 100, 1);
            }
            ksort($dailyBreakdownPerMonth[$month]);
            ksort($dailyProgressPerMonth[$month]);
        }

        ksort($monthlyAverages);
        ksort($monthlyProgressAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);

        $perBulanFb = [];
        foreach ($monthlyDataRaw as $m => $v) {
            $perBulanFb[] = [
                'bulan' => $m,
                'total' => $v['total'],
                'puas' => $v['puas'],
                'tidak' => $v['total'] - $v['puas'],
                'avg' => round(array_sum($v['scores']) / count($v['scores']), 1),
                'pct' => round(($v['puas'] / $v['total']) * 100, 1),
            ];
        }
        usort($perBulanFb, fn($a, $b) => strcmp($a['bulan'], $b['bulan']));

        $kontrol = [
            ['kunci' => 'total_sebaran', 'a' => $totalResponden, 'b' => array_sum($distSkor)],
            ['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => array_sum(array_column($perBulanFb, 'total'))],
            ['kunci' => 'puas_bulan', 'a' => $respondenPuas, 'b' => array_sum(array_column($perBulanFb, 'puas'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($respondenPuas / $totalResponden) * 100, 1)],
        ];

        $cek = [
            ['kunci' => 'responden_belum_puas', 'jumlah' => $totalResponden - $respondenPuas],
            ['kunci' => 'bukan_angka', 'jumlah' => $bukanAngka],
            ['kunci' => 'p8_kosong', 'jumlah' => $kosongP8],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $respondenPuas,
                'below' => $totalResponden - $respondenPuas,
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'feedback_berkendara',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total' => $totalResponden,
                    'puas' => $respondenPuas,
                    'tidak' => $totalResponden - $respondenPuas,
                    'rata' => round($totalScoreSum / $totalResponden, 1),
                    'bukan_angka' => $bukanAngka,
                    'sebaran' => $distSkor,
                    'per_bulan' => $perBulanFb,
                    'daftar_responden' => $daftarResponden,
                    'sumber' => [
                        'total_tahun' => $totalSemuaTahun,
                        'valid' => $totalResponden,
                        'kosong' => $kosongP8,
                        'bukan_angka' => $bukanAngka,
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }
}