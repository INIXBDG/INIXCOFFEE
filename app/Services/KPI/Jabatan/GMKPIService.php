<?php

namespace App\Services\KPI\Jabatan;

use App\Models\AnalysisReport;
use App\Models\ApprovalPendapatan;
use App\Models\detailPersonKPI;
use App\Models\IncomeTransaction;
use App\Models\Invoice;
use App\Models\karyawan;
use App\Models\LeadProject;
use App\Models\Nilaifeedback;
use App\Models\targetKPI;
use App\Models\Cost;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Peluang;
use App\Models\TargetPenjualan;
use App\Models\User;
use App\Traits\KPIResolverTrait;
use App\Support\KPI\AchievementCalculator;

class GMKPIService
{
    use KPIDefaultResponseTrait, KPIResolverTrait;

    private const MINIMUM_KEPUASAN = 3.5;

    public function calculateProgressKepuasanPelanggan($item, $personId)
    {
        $detailJangka = $item->detailTargetKPI->pluck('detail_jangka')->filter()->first();
        if (!$detailJangka) {
            return 0;
        }

        $tahun = (int) $detailJangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $feedbacks = Nilaifeedback::with('rkm.materi')
            ->has('rkm')
            ->whereBetween('created_at', ["$tahun-01-01 00:00:00", "$tahun-12-31 23:59:59"])
            ->get();

        $grouped = $feedbacks
            ->groupBy(function ($feedback) {
                $materi = optional($feedback->rkm)->materi?->nama_materi;
                $tanggalAwal = optional($feedback->rkm)->tanggal_awal;
                $instrukturKey = optional($feedback->rkm)->instruktur_key ?? '-';

                return (!$materi || !$tanggalAwal) ? '__invalid_feedback__' : $materi.'/'.$tanggalAwal.'/'.$instrukturKey;
            })
            ->reject(fn ($group, $key) => $key === '__invalid_feedback__');

        $groups = [
            'M'   => ['M1', 'M2', 'M3', 'M4'],
            'P'   => ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8'],
            'F'   => ['F1', 'F2', 'F3', 'F4', 'F5'],
            'I'   => ['I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8'],
            'Ib'  => ['I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'],
            'Ias' => ['I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'],
        ];

        $averageFeedbacks = [];
        foreach ($grouped as $group) {
            if ($group->isEmpty()) {
                continue;
            }

            $groupAvg = [];
            foreach ($groups as $groupName => $fields) {
                $totalGroupScore = 0.0;
                $totalGroupCount = 0;

                foreach ($fields as $field) {
                    $validValues = $group
                        ->filter(fn ($row) => $field !== 'P8' || Nilaifeedback::supportsP8($row->rkm))
                        ->pluck($field)
                        ->filter(fn ($v) => !is_null($v) && $v !== '' && is_numeric($v))
                        ->map(fn ($v) => (float) $v);

                    $totalGroupScore += $validValues->sum();
                    $totalGroupCount += $validValues->count();
                }

                $groupAvg[$groupName] = $totalGroupCount > 0
                    ? round($totalGroupScore / $totalGroupCount, 1)
                    : 0;
            }

            $values = [$groupAvg['M'], $groupAvg['P'], $groupAvg['F'], $groupAvg['I']];
            if ($groupAvg['Ib'] > 0) {
                $values[] = $groupAvg['Ib'];
            }
            if ($groupAvg['Ias'] > 0) {
                $values[] = $groupAvg['Ias'];
            }

            $averageFeedbacks[] = round(array_sum($values) / count($values), 1);
        }

        $total = count($averageFeedbacks);
        if ($total === 0) {
            return 0;
        }

        $above = count(array_filter($averageFeedbacks, fn ($v) => $v >= self::MINIMUM_KEPUASAN));

        return round(($above / $total) * 100, 1);
    }

    public function calculateProgressKepuasanPelangganDetail($itemDetail, $personId = null)
    {
        $empty = array_merge($this->getDefaultDetailResponse(), [
            'category_scores' => [],
            'top_performer' => null,
            'lowest_performer' => null,
            'trend' => 'stable',
            'trend_value' => 0,
            'consistency' => 'stable',
            'target_status' => 'behind',
            'prediction' => 0,
            'total_feedback' => 0,
            'total_sessions' => 0,
            'insight' => '',
        ]);

        $detailJangkas = $itemDetail->detailTargetKPI->pluck('detail_jangka')->filter();

        if ($detailJangkas->isEmpty()) {
            return $empty;
        }

        $tahun = (int) $detailJangkas->first();

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $empty;
        }

        $start = "$tahun-01-01 00:00:00";
        $end = "$tahun-12-31 23:59:59";

$feedbacks = Nilaifeedback::with(['rkm.materi', 'rkm.instruktur'])
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($feedbacks->isEmpty()) {
            return $empty;
        }

        $groupedFeedbacks = $feedbacks
            ->groupBy(function ($feedback) {
                $materiNama = optional($feedback->rkm)->materi?->nama_materi;
                $tanggalAwal = optional($feedback->rkm)->tanggal_awal;
                $instrukturKey = optional($feedback->rkm)->instruktur_key ?? '-';

                if (!$materiNama || !$tanggalAwal) {
                    return '__invalid_feedback__';
                }

                return $materiNama.'/'.$tanggalAwal.'/'.$instrukturKey;
            })
            ->reject(fn ($group, $key) => $key === '__invalid_feedback__');

        $groups = [
            'M'   => ['M1', 'M2', 'M3', 'M4'],
            'P'   => ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7', 'P8'],
            'F'   => ['F1', 'F2', 'F3', 'F4', 'F5'],
            'I'   => ['I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8'],
            'Ib'  => ['I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'],
            'Ias' => ['I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'],
        ];

        $averageFeedbacks = [];
        $dailyAverages = [];
        $dailyProgresses = [];
        $categoryTotals = ['M' => 0, 'P' => 0, 'F' => 0, 'I' => 0, 'Ib' => 0, 'Ias' => 0];
        $categoryCounts = ['M' => 0, 'P' => 0, 'F' => 0, 'I' => 0, 'Ib' => 0, 'Ias' => 0];
        $sessionScores = [];
        $sessionMeta = [];

        foreach ($groupedFeedbacks as $key => $group) {
            $totalFeedbacks = $group->count();
            if ($totalFeedbacks === 0) {
                continue;
            }

            $groupAvg = [];
            foreach ($groups as $groupName => $fields) {
                $totalGroupScore = 0.0;
                $totalGroupCount = 0;

                foreach ($fields as $field) {
                    $validValues = $group
                        ->filter(fn ($row) => $field !== 'P8' || Nilaifeedback::supportsP8($row->rkm))
                        ->pluck($field)
                        ->filter(fn ($v) => !is_null($v) && $v !== '' && is_numeric($v))
                        ->map(fn ($v) => (float) $v);

                    $totalGroupScore += $validValues->sum();
                    $totalGroupCount += $validValues->count();
                }

                $groupAvg[$groupName] = $totalGroupCount > 0
                    ? round($totalGroupScore / $totalGroupCount, 1)
                    : 0;
            }

            $avgM = $groupAvg['M'];
            $avgP = $groupAvg['P'];
            $avgF = $groupAvg['F'];
            $avgI = $groupAvg['I'];
            $avgIb = $groupAvg['Ib'];
            $avgIas = $groupAvg['Ias'];

            $values = [$avgM, $avgP, $avgF, $avgI];
            if ($avgIb > 0) {
                $values[] = $avgIb;
            }
            if ($avgIas > 0) {
                $values[] = $avgIas;
            }

            $finalAvg = round(array_sum($values) / count($values), 1);

            $averageFeedbacks[] = $finalAvg;
            $sessionScores[$key] = $finalAvg;

            $firstFeedback = $group->first();
            $sampleDate = $firstFeedback->created_at->format('Y-m-d');
            $dailyAverages[$sampleDate][] = $finalAvg;

            $rkmRef = $firstFeedback->rkm;
            $sessionMeta[$key] = [
                'materi' => $rkmRef?->materi?->nama_materi ?? '-',
                'tanggal' => $rkmRef?->tanggal_awal ? Carbon::parse($rkmRef->tanggal_awal)->format('Y-m-d') : null,
                'tanggal_akhir' => $rkmRef?->tanggal_akhir ? Carbon::parse($rkmRef->tanggal_akhir)->format('Y-m-d') : null,
                'instruktur' => $rkmRef?->instruktur?->nama_lengkap,
                'peserta' => $totalFeedbacks,
                'avg' => $finalAvg,
                'bulan' => $firstFeedback->created_at->format('Y-m'),
                'kat' => ['Materi' => $avgM, 'Pelayanan' => $avgP, 'Fasilitas' => $avgF, 'Instruktur' => $avgI],
            ];

            foreach (['M' => $avgM, 'P' => $avgP, 'F' => $avgF, 'I' => $avgI, 'Ib' => $avgIb, 'Ias' => $avgIas] as $k => $v) {
                if ($v > 0) {
                    $categoryTotals[$k] += $v;
                    ++$categoryCounts[$k];
                }
            }
        }

        $totalGroups = count($averageFeedbacks);
        foreach ($dailyAverages as $date => $sessionScoresForDate) {
            $dailyAverages[$date] = round(array_sum($sessionScoresForDate) / count($sessionScoresForDate), 1);
            $dailyProgresses[$date] = round($dailyAverages[$date] * 25, 1);
        }

        $above = count(array_filter($averageFeedbacks, fn ($v) => $v >= self::MINIMUM_KEPUASAN));
        $below = $totalGroups - $above;
        $progress = $totalGroups > 0 ? round(($above / $totalGroups) * 100, 1) : 0;

        $nilaiTarget = (float) ($itemDetail->detailTargetKPI->pluck('nilai_target')->first() ?? 0);
        if ($nilaiTarget > 0 && $nilaiTarget <= 4) {
            $nilaiTarget *= 25;
        }
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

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

            $pct = $dailyProgresses[$dateStr] ?? 0;
            $monthlyProgress[$monthKey][] = $pct;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $pct;
        }

        $monthlyAverages = [];
        foreach ($monthlyData as $month => $vals) {
            $monthlyAverages[$month] = round(array_sum($vals) / count($vals), 1);
        }

        $monthlyProgressAverages = [];
        foreach ($monthlyProgress as $month => $vals) {
            $monthlyProgressAverages[$month] = round(array_sum($vals) / count($vals), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAverages);
        ksort($dailyProgressPerMonth);

        $mapping = [
            'M' => 'Materi',
            'P' => 'Pelayanan',
            'F' => 'Fasilitas',
            'I' => 'Instruktur',
            'Ib' => 'Instruktur 2',
            'Ias' => 'Asisten Instruktur',
        ];

        $categoryScores = [];
        foreach ($categoryTotals as $k => $total) {
            $label = $mapping[$k] ?? $k;
            $categoryScores[$label] = $categoryCounts[$k] > 0 ? round($total / $categoryCounts[$k], 1) : 0;
        }

        arsort($sessionScores);
        $top = key($sessionScores);
        $topVal = current($sessionScores);

        asort($sessionScores);
        $low = key($sessionScores);
        $lowVal = current($sessionScores);

        $months = array_values($monthlyAverages);
        $trend = 'stable';
        $trendValue = 0;

        if (count($months) >= 2) {
            $trendValue = round(end($months) - prev($months), 1);
            if ($trendValue > 0) {
                $trend = 'up';
            } elseif ($trendValue < 0) {
                $trend = 'down';
            }
        }

        $mean = count($averageFeedbacks) > 0 ? array_sum($averageFeedbacks) / count($averageFeedbacks) : 0;
        $variance = 0;
        foreach ($averageFeedbacks as $v) {
            $variance += pow($v - $mean, 2);
        }
        $variance = count($averageFeedbacks) > 0 ? $variance / count($averageFeedbacks) : 0;
        $stdDev = sqrt($variance);
        $consistency = $stdDev < 0.3 ? 'stable' : 'fluctuating';

        $targetStatus = 'behind';
        if ($progress >= $nilaiTarget) {
            $targetStatus = 'on_track';
        } elseif ($gapRaw >= -5) {
            $targetStatus = 'at_risk';
        }

        $prediction = count($months) > 0 ? round(array_sum(array_slice($months, -3)) / min(3, count($months)), 1) : 0;
        $insight = "Kepuasan pelanggan {$trend} dengan perubahan {$trendValue}. Konsistensi {$consistency}.";

        $perBulanSesi = [];
        $perMateri = [];
        $perInstruktur = [];
        $distribusi = ['< 2.0' => 0, '2.0 - 2.49' => 0, '2.5 - 2.99' => 0, '3.0 - 3.49' => 0, '3.5 - 3.99' => 0, '4.0' => 0];
        $sesiRendah = [];
        $sesiSatuResponden = 0;
        $sesiTanpaInstruktur = 0;
        $respondenTerpakai = 0;

        foreach ($sessionMeta as $meta) {
            $puasSesi = $meta['avg'] >= self::MINIMUM_KEPUASAN ? 1 : 0;
            $respondenTerpakai += $meta['peserta'];

            $bulanKey = $meta['bulan'];
            $perBulanSesi[$bulanKey] = [
                'sesi' => ($perBulanSesi[$bulanKey]['sesi'] ?? 0) + 1,
                'puas' => ($perBulanSesi[$bulanKey]['puas'] ?? 0) + $puasSesi,
                'total_avg' => ($perBulanSesi[$bulanKey]['total_avg'] ?? 0) + $meta['avg'],
            ];

            $namaMateri = $meta['materi'];
            $perMateri[$namaMateri] = [
                'sesi' => ($perMateri[$namaMateri]['sesi'] ?? 0) + 1,
                'puas' => ($perMateri[$namaMateri]['puas'] ?? 0) + $puasSesi,
                'peserta' => ($perMateri[$namaMateri]['peserta'] ?? 0) + $meta['peserta'],
                'total_avg' => ($perMateri[$namaMateri]['total_avg'] ?? 0) + $meta['avg'],
            ];

            $namaInstruktur = $meta['instruktur'] ?: 'Tanpa instruktur';
            $perInstruktur[$namaInstruktur] = [
                'sesi' => ($perInstruktur[$namaInstruktur]['sesi'] ?? 0) + 1,
                'puas' => ($perInstruktur[$namaInstruktur]['puas'] ?? 0) + $puasSesi,
                'peserta' => ($perInstruktur[$namaInstruktur]['peserta'] ?? 0) + $meta['peserta'],
                'total_avg' => ($perInstruktur[$namaInstruktur]['total_avg'] ?? 0) + $meta['avg'],
            ];

            $avgSesi = $meta['avg'];
            $bin = $avgSesi < 2.0 ? '< 2.0' : ($avgSesi < 2.5 ? '2.0 - 2.49' : ($avgSesi < 3.0 ? '2.5 - 2.99' : ($avgSesi < 3.5 ? '3.0 - 3.49' : ($avgSesi < 4.0 ? '3.5 - 3.99' : '4.0'))));
            ++$distribusi[$bin];

            if ($meta['peserta'] === 1) {
                ++$sesiSatuResponden;
            }
            if (!$meta['instruktur']) {
                ++$sesiTanpaInstruktur;
            }

if (!$puasSesi) {
                $kategoriSesi = $meta['kat'];
                asort($kategoriSesi);
                $sesiRendah[] = [
                    'materi' => $meta['materi'],
                    'tanggal' => $meta['tanggal'],
                    'tanggal_akhir' => $meta['tanggal_akhir'],
                    'instruktur' => $meta['instruktur'] ?: '-',
                    'peserta' => $meta['peserta'],
                    'avg' => $meta['avg'],
                    'lemah' => array_key_first($kategoriSesi),
                    'lemah_nilai' => reset($kategoriSesi),
                ];
            }
        }

        $susunKelompok = function (array $kelompok) {
            return collect($kelompok)
                ->map(fn ($v, $k) => [
                    'nama' => $k,
                    'sesi' => $v['sesi'],
                    'peserta' => $v['peserta'],
                    'puas' => $v['puas'],
                    'avg' => round($v['total_avg'] / $v['sesi'], 1),
                ])
                ->sortBy('avg')
                ->values()
                ->all();
        };

        $perMateriList = $susunKelompok($perMateri);
        $perInstrukturList = $susunKelompok($perInstruktur);

        $perBulanOut = [];
        foreach ($perBulanSesi as $bulanKey => $v) {
            $perBulanOut[$bulanKey] = ['sesi' => $v['sesi'], 'puas' => $v['puas'], 'avg' => round($v['total_avg'] / $v['sesi'], 1)];
        }
        ksort($perBulanOut);

        usort($sesiRendah, fn ($x, $y) => $x['avg'] <=> $y['avg']);

        $validCount = $groupedFeedbacks->sum(fn ($g) => $g->count());
        $feedbackDibuang = $feedbacks->count() - $validCount;
        $feedbackDb = Nilaifeedback::whereBetween('created_at', [$start, $end])->count();

        $sesiRows = [];
        foreach ($sessionMeta as $meta) {
            $sesiRows[] = [
                'materi'        => $meta['materi'],
                'tanggal'       => $meta['tanggal'],
                'tanggal_akhir' => $meta['tanggal_akhir'],
                'instruktur'    => $meta['instruktur'] ?: '-',
                'peserta'       => $meta['peserta'],
                'kat'           => $meta['kat'],
                'avg'           => $meta['avg'],
                'puas'          => $meta['avg'] >= self::MINIMUM_KEPUASAN,
            ];
        }
        usort($sesiRows, fn ($x, $y) => strcmp((string) $y['tanggal'], (string) $x['tanggal']));

        $analisis = [
            'tipe' => 'gm_kepuasan',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'batas' => self::MINIMUM_KEPUASAN,
                'progress' => $progress,
                'total_sesi' => $totalGroups,
                'puas' => $above,
                'total_feedback' => $feedbacks->count(),
                'rata_sesi' => $totalGroups > 0 ? round(array_sum($averageFeedbacks) / $totalGroups, 1) : 0,
                'distribusi' => $distribusi,
                'per_bulan' => $perBulanOut,
                'kategori' => $categoryScores,
                'per_materi' => array_slice($perMateriList, 0, 40),
                'per_instruktur' => array_slice($perInstrukturList, 0, 40),
                'sesi_rendah' => array_slice($sesiRendah, 0, 40),
                'total_sesi_rendah' => count($sesiRendah),
                'sesi_rows' => $sesiRows,
                'materi_terbaik' => array_slice(array_reverse($perMateriList), 0, 5),
                'materi_terendah' => array_slice($perMateriList, 0, 5),
                'min_sesi' => $totalGroups > 0 ? min($averageFeedbacks) : 0,
                'max_sesi' => $totalGroups > 0 ? max($averageFeedbacks) : 0,
                'kontrol' => [
                    ['kunci' => 'sesi_bulan', 'a' => $totalGroups, 'b' => array_sum(array_column($perBulanSesi, 'sesi'))],
                    ['kunci' => 'puas_bulan', 'a' => $above, 'b' => array_sum(array_column($perBulanSesi, 'puas'))],
                    ['kunci' => 'sesi_materi', 'a' => $totalGroups, 'b' => array_sum(array_column($perMateri, 'sesi'))],
                    ['kunci' => 'sesi_instruktur', 'a' => $totalGroups, 'b' => array_sum(array_column($perInstruktur, 'sesi'))],
                    ['kunci' => 'responden_db', 'a' => $feedbacks->count(), 'b' => $feedbackDb],
                ],
                'cek' => [
                    ['kunci' => 'feedback_dibuang', 'jumlah' => $feedbackDibuang],
                    ['kunci' => 'sesi_satu_responden', 'jumlah' => $sesiSatuResponden],
                    ['kunci' => 'sesi_tanpa_instruktur', 'jumlah' => $sesiTanpaInstruktur],
                    ['kunci' => 'sesi_rendah', 'jumlah' => count($sesiRendah)],
                ],
            ],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'category_scores' => $categoryScores,
            'top_performer' => ['label' => $top, 'value' => $topVal],
            'lowest_performer' => ['label' => $low, 'value' => $lowVal],
            'trend' => $trend,
            'trend_value' => $trendValue,
            'consistency' => $consistency,
            'target_status' => $targetStatus,
            'prediction' => $prediction,
            'total_feedback' => $feedbacks->count(),
            'total_sessions' => $totalGroups,
            'insight' => $insight,
            'analisis' => $analisis,
        ];
    }

    public function calculatePemasukanKotor($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return 0;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $totalSales = ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)
            ->where('status', 'valid')
            ->selectRaw('SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as total_sales')
            ->value('total_sales');

        return (float) round((float) ($totalSales ?? 0));
    }

    public function calculatePemasukanKotorDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $detail = $details->first();

        $defaultResponse = array_merge($this->getDefaultDetailResponse(), [
            'triwulan_data' => [],
            'sales_performance' => null,
            'kontribusi_sales' => null,
            'dataManual' => [
                'manual_document' => $detail->manual_document ?? null,
            ],
        ]);

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $defaultResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $defaultResponse;
        }

        $sales = ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)
            ->where('status', 'valid')
            ->selectRaw('tanggal_mulai, SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as total')
            ->groupBy('tanggal_mulai')
            ->get();

        $totalSales = 0;
        $dailyBreakdownPerMonth = [];
        $monthlyDataTemp = [];
        $triwulanDataTemp = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        foreach ($sales as $row) {
            $date = Carbon::parse($row->tanggal_mulai);
            $dateKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');
            $total = (int) round($row->total ?? 0);

            $totalSales += $total;
            $dailyBreakdownPerMonth[$monthKey][$dateKey] = $total;
            $monthlyDataTemp[$monthKey] = ($monthlyDataTemp[$monthKey] ?? 0) + $total;

            $triwulan = (int) ceil($date->month / 3);
            $triwulanDataTemp[$triwulan] += $total;
        }

        $monthlyData = collect($monthlyDataTemp)->sortKeys()->map(fn ($v) => (int) round($v))->toArray();
        ksort($dailyBreakdownPerMonth);

        $triwulanData = collect($triwulanDataTemp)
            ->mapWithKeys(fn ($value, $key) => ['Triwulan_'.$key => (int) round($value)])
            ->toArray();

        $progressGlobal = (int) round($totalSales);
        $gap = (int) round($progressGlobal - $nilaiTarget);
        $above = $totalSales >= $nilaiTarget ? 1 : 0;
        $below = $above ? 0 : 1;

        $monthlyProgress = [];
        $runningMonth = 0;
        foreach ($monthlyData as $month => $value) {
            $runningMonth += $value;
            $monthlyProgress[$month] = $nilaiTarget > 0 ? round(($runningMonth / $nilaiTarget) * 100) : 0;
        }

        $dailyProgressPerMonth = [];
        $runningDay = 0;
        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                $runningDay += $value;
                $dailyProgressPerMonth[$month][$day] = $nilaiTarget > 0 ? round(($runningDay / $nilaiTarget) * 100) : 0;
            }
        }

        $validBase = fn () => ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)->where('status', 'valid');

        $agg = function ($query) {
            $r = $query->selectRaw('COUNT(*) as n, COALESCE(SUM(CAST(total_penjualan_kotor AS SIGNED)), 0) as nilai')->first();

            return ['jumlah' => (int) ($r->n ?? 0), 'nilai' => (float) ($r->nilai ?? 0)];
        };

        $perBulanRows = $validBase()
            ->selectRaw('MONTH(tanggal_mulai) as bulan, COUNT(*) as transaksi, SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as kotor, SUM(CAST(total_penjualan_bersih AS UNSIGNED)) as bersih, SUM(CAST(total_diskon AS UNSIGNED)) as diskon, SUM(CAST(total_pa AS UNSIGNED)) as pa, SUM(CAST(total_cashback AS UNSIGNED)) as cashback, SUM(CAST(total_uang_saku AS UNSIGNED)) as uang_saku, SUM(CAST(total_akomodasi AS UNSIGNED)) as akomodasi, SUM(CAST(oleh_oleh AS UNSIGNED)) as oleh_oleh, SUM(CAST(biaya_lain_lain AS UNSIGNED)) as lain, SUM(CAST(entertainment AS UNSIGNED)) as entertainment, SUM(CAST(biaya_transport AS UNSIGNED)) as transport, SUM(CAST(exam AS UNSIGNED)) as exam')
            ->groupBy('bulan')
            ->get()
            ->keyBy('bulan');

        $perBulanAnalisis = [];
        $komponen = ['diskon' => 0, 'pa' => 0, 'cashback' => 0, 'uang_saku' => 0, 'akomodasi' => 0, 'oleh_oleh' => 0, 'lain' => 0, 'entertainment' => 0, 'transport' => 0, 'exam' => 0, 'bersih' => 0];
        for ($m = 1; $m <= 12; ++$m) {
            $r = $perBulanRows->get($m);
            $perBulanAnalisis[sprintf('%d-%02d', $tahun, $m)] = [
                'transaksi' => (int) ($r->transaksi ?? 0),
                'kotor' => (int) ($r->kotor ?? 0),
                'bersih' => (int) ($r->bersih ?? 0),
            ];
            foreach (array_keys($komponen) as $k) {
                $komponen[$k] += (int) ($r->{$k} ?? 0);
            }
        }

        $approvals = ApprovalPendapatan::with(['rkm', 'dataPerusahaan', 'dataMateri'])
            ->whereYear('tanggal_mulai', $tahun)
            ->where('status', 'valid')
            ->get();

        $namaSalesMap = karyawan::whereIn('kode_karyawan', $approvals->map(fn ($r) => $r->rkm?->sales_key)->filter()->unique()->values())
            ->pluck('nama_lengkap', 'kode_karyawan');

        $agregatSales = [];
        $agregatKlien = [];
        $agregatMateri = [];

        foreach ($approvals as $row) {
            $kotorRow = (int) $row->total_penjualan_kotor;
            $bersihRow = (int) $row->total_penjualan_bersih;
            $kodeSales = $row->rkm?->sales_key ?: '-';
            $namaKlien = $row->dataPerusahaan?->nama_perusahaan ?: 'Tanpa perusahaan';
            $namaMateri = $row->dataMateri?->nama_materi ?: 'Tanpa materi';

            $agregatSales[$kodeSales] = [
                'transaksi' => ($agregatSales[$kodeSales]['transaksi'] ?? 0) + 1,
                'kotor' => ($agregatSales[$kodeSales]['kotor'] ?? 0) + $kotorRow,
                'bersih' => ($agregatSales[$kodeSales]['bersih'] ?? 0) + $bersihRow,
            ];
            $agregatKlien[$namaKlien] = [
                'transaksi' => ($agregatKlien[$namaKlien]['transaksi'] ?? 0) + 1,
                'kotor' => ($agregatKlien[$namaKlien]['kotor'] ?? 0) + $kotorRow,
                'bersih' => ($agregatKlien[$namaKlien]['bersih'] ?? 0) + $bersihRow,
            ];
            $agregatMateri[$namaMateri] = [
                'transaksi' => ($agregatMateri[$namaMateri]['transaksi'] ?? 0) + 1,
                'kotor' => ($agregatMateri[$namaMateri]['kotor'] ?? 0) + $kotorRow,
                'bersih' => ($agregatMateri[$namaMateri]['bersih'] ?? 0) + $bersihRow,
            ];
        }

        $urutkan = fn (array $agregat) => collect($agregat)
            ->map(fn ($v, $k) => array_merge(['kunci' => $k], $v))
            ->sortByDesc('kotor')
            ->values()
            ->all();

        $perSalesList = array_map(function ($v) use ($namaSalesMap) {
            $v['nama'] = $namaSalesMap[$v['kunci']] ?? ($v['kunci'] === '-' ? 'Tanpa sales' : $v['kunci']);

            return $v;
        }, $urutkan($agregatSales));

        $perKlienList = array_map(function ($v) {
            $v['nama'] = $v['kunci'];

            return $v;
        }, $urutkan($agregatKlien));

        $perMateriList = array_map(function ($v) {
            $v['nama'] = $v['kunci'];

            return $v;
        }, $urutkan($agregatMateri));

        $revenueBySalesKey = array_map(fn ($v) => $v['kotor'], $agregatSales);

        $idValid = ApprovalPendapatan::where('status', 'valid')->pluck('id_rkm');
        $belumInvoice = Invoice::with(['rkm.materi', 'rkm.perusahaan', 'rkm.sales'])
            ->whereHas('rkm', fn ($q) => $q->whereYear('tanggal_awal', $tahun)->whereDate('tanggal_awal', '<=', now()))
            ->whereNotIn('id_rkm', $idValid)
            ->get();

        $belumList = $belumInvoice
            ->map(fn ($i) => [
                'tanggal' => $i->rkm?->tanggal_awal ? Carbon::parse($i->rkm->tanggal_awal)->format('Y-m-d') : null,
                'perusahaan' => $i->rkm?->perusahaan?->nama_perusahaan ?? '-',
                'materi' => $i->rkm?->materi?->nama_materi ?? '-',
                'sales' => $i->rkm?->sales?->nama_lengkap ?? '-',
                'nilai' => (float) ($i->harga_jual ?? 0) * (int) ($i->pax ?? 0),
            ])
            ->sortByDesc('nilai')
            ->values();

        $belumValidasi = [
            'jumlah' => $belumList->count(),
            'nilai' => (float) $belumList->sum('nilai'),
            'list' => $belumList->take(50)->all(),
        ];

        $aturanCek = [
            'kotor_nol' => 'total_penjualan_kotor IS NULL OR CAST(total_penjualan_kotor AS SIGNED) = 0',
            'bersih_nol' => 'CAST(total_penjualan_kotor AS SIGNED) > 0 AND (total_penjualan_bersih IS NULL OR CAST(total_penjualan_bersih AS SIGNED) = 0)',
            'bersih_lebih_kotor' => 'CAST(total_penjualan_bersih AS SIGNED) > CAST(total_penjualan_kotor AS SIGNED)',
            'kotor_beda_hitung' => 'CAST(total_penjualan_kotor AS SIGNED) <> CAST(harga_net AS SIGNED) * CAST(pax AS SIGNED)',
        ];

        $cek = [];
        foreach ($aturanCek as $kunci => $sql) {
            $r = $agg($validBase()->whereRaw("({$sql})"));
            $cek[] = ['kunci' => $kunci, 'jumlah' => $r['jumlah'], 'nilai' => $r['nilai']];
        }

        $tanpaSales = $agregatSales['-'] ?? ['transaksi' => 0, 'kotor' => 0];
        $cek[] = ['kunci' => 'tanpa_sales', 'jumlah' => (int) $tanpaSales['transaksi'], 'nilai' => (float) $tanpaSales['kotor']];

        $belumValidTabel = $agg(ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)->where(fn ($q) => $q->where('status', '!=', 'valid')->orWhereNull('status')));
        $cek[] = ['kunci' => 'belum_valid', 'jumlah' => $belumValidTabel['jumlah'], 'nilai' => $belumValidTabel['nilai']];

        $tanpaTanggal = $agg(ApprovalPendapatan::whereNull('tanggal_mulai')->where('status', 'valid'));
        $cek[] = ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal['jumlah'], 'nilai' => $tanpaTanggal['nilai']];

        $cek[] = ['kunci' => 'belum_divalidasi_rkm', 'jumlah' => $belumValidasi['jumlah'], 'nilai' => $belumValidasi['nilai']];

        $totalSemua = ApprovalPendapatan::count();
        $totalTahun = ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)->count();
        $tanggalKosong = ApprovalPendapatan::whereNull('tanggal_mulai')->count();
        $tahunLain = ApprovalPendapatan::whereNotNull('tanggal_mulai')->whereYear('tanggal_mulai', '!=', $tahun)->count();
        $jumlahValid = (int) $validBase()->count();
        $kotorDb = (float) ($validBase()->selectRaw('SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as t')->value('t') ?? 0);

        $kontrol = [
            ['kunci' => 'kotor_db', 'a' => $progressGlobal, 'b' => $kotorDb],
            ['kunci' => 'kotor_bulan', 'a' => $progressGlobal, 'b' => array_sum(array_column($perBulanAnalisis, 'kotor'))],
            ['kunci' => 'jumlah_bulan', 'a' => $jumlahValid, 'b' => array_sum(array_column($perBulanAnalisis, 'transaksi'))],
            ['kunci' => 'jumlah_sales', 'a' => $jumlahValid, 'b' => array_sum(array_column($agregatSales, 'transaksi'))],
            ['kunci' => 'jumlah_klien', 'a' => $jumlahValid, 'b' => array_sum(array_column($agregatKlien, 'transaksi'))],
            ['kunci' => 'jumlah_materi', 'a' => $jumlahValid, 'b' => array_sum(array_column($agregatMateri, 'transaksi'))],
        ];

        $allKaryawan = karyawan::query()
            ->where(function ($q) {
                $q->where('status_aktif', '1')
                    ->whereNot('jabatan', 'Outsource')
                    ->where('kode_karyawan', 'NOT LIKE', 'OL%')
                    ->whereNot('jabatan', 'Pilih Jabatan')
                    ->whereNotNull('nip')
                    ->whereNot('divisi', 'Direksi')
                    ->orWhereNull('status_aktif');
            })
            ->where(function ($q) {
                $q->where('jabatan', 'Sales')->orWhereNull('jabatan');
            })
            ->get();

        $targetPenjualanTahunan = targetKPI::whereHas('detailTargetKPI.dataTarget', function ($q) {
            $q->where('asistant_route', 'target penjualan tahunan');
        })->first();

        $idTargetToUse = $targetPenjualanTahunan ? $targetPenjualanTahunan->id : $itemDetail->id;

        $detailPersons = detailPersonKPI::query()
            ->where('id_target', $idTargetToUse)
            ->whereIn('id_karyawan', $allKaryawan->pluck('id'))
            ->get()
            ->keyBy('id_karyawan');

        $allSalesData = [];
        foreach ($allKaryawan as $karyawan) {
            $salesKey = $karyawan->kode_karyawan;
            if (!$salesKey) {
                continue;
            }

            $salesRevenue = (int) round($revenueBySalesKey[$salesKey] ?? 0);
            $detailPerson = $detailPersons->get($karyawan->id);
            $presentaseKemampuan = $detailPerson ? (int) round($detailPerson->presentase_kemampuan ?? 0) : 0;
            $percentage = $presentaseKemampuan > 0 ? round(($salesRevenue / $presentaseKemampuan) * 100) : 0;

            $allSalesData[] = [
                'kode_karyawan' => $salesKey,
                'nama' => $karyawan->nama_lengkap ?? $karyawan->nama ?? $salesKey,
                'revenue' => $salesRevenue,
                'id_detailPerson' => $detailPerson?->id,
                'presentase_kemampuan' => $presentaseKemampuan,
                'percentage' => $percentage,
                'status' => $salesRevenue >= $presentaseKemampuan ? 'achieved' : 'pending',
            ];
        }

        $statusKontribusi = function (float $totalNilai, float $targetNilai) use ($tahun) {
            if ($tahun >= now()->year) {
                return 'on_track';
            }

            return $totalNilai >= $targetNilai ? 'selesai' : 'gagal';
        };

        $targetsSales = TargetPenjualan::where('tahun', $tahun)
            ->pluck('nilai_target', 'id_sales')
            ->toArray();

        if (empty($targetsSales)) {
            $kontribusiSales = ['tahun' => $tahun, 'rows' => [], 'total' => null];
        } else {
            $usersSales = User::where('status_akun', '1')
                ->whereNotNull('id_sales')
                ->whereIn('id_sales', array_keys($targetsSales))
                ->get();

            $peluang = Peluang::selectRaw('id_sales, MONTH(periode_mulai) as bulan, SUM(netsales) as total_netsales')
                ->whereYear('periode_mulai', $tahun)
                ->where(function ($q) {
                    $q->where('tahap', 'LIKE', '%merah%')->orWhere('merah', 1);
                })
                ->where(function ($q) {
                    $q->where('lost', 0)->orWhereNull('lost');
                })
                ->groupBy('id_sales', 'bulan')
                ->get()
                ->groupBy('id_sales');

            $kontribusiRows = [];
            $kontribusiGrand = ['triwulan' => [1 => 0, 2 => 0, 3 => 0, 4 => 0], 'total' => 0, 'target' => 0];

            foreach ($usersSales as $userSales) {
                $perBulan = $peluang->get($userSales->id_sales, collect())->pluck('total_netsales', 'bulan');
                $targetUser = (float) ($targetsSales[$userSales->id_sales] ?? 0);

                $triwulanUser = [];
                $totalUser = 0;
                for ($qt = 1; $qt <= 4; ++$qt) {
                    $sum = 0;
                    for ($m = ($qt - 1) * 3 + 1; $m <= $qt * 3; ++$m) {
                        $sum += (float) $perBulan->get($m, 0);
                    }
                    $triwulanUser[$qt] = round($sum);
                    $totalUser += $sum;
                    $kontribusiGrand['triwulan'][$qt] += $sum;
                }

                $kontribusiGrand['total'] += $totalUser;
                $kontribusiGrand['target'] += $targetUser;

                $kontribusiRows[] = [
                    'nama' => $userSales->username,
                    'triwulan' => $triwulanUser,
                    'total' => round($totalUser),
                    'target' => round($targetUser),
                    'selisih' => round($totalUser - $targetUser),
                    'persentase' => $targetUser > 0 ? round(($totalUser / $targetUser) * 100, 1) : 0,
                    'status' => $statusKontribusi($totalUser, $targetUser),
                ];
            }

            $kontribusiSales = [
                'tahun' => $tahun,
                'rows' => $kontribusiRows,
                'total' => [
                    'triwulan' => array_map('round', $kontribusiGrand['triwulan']),
                    'total' => round($kontribusiGrand['total']),
                    'target' => round($kontribusiGrand['target']),
                    'selisih' => round($kontribusiGrand['total'] - $kontribusiGrand['target']),
                    'persentase' => $kontribusiGrand['target'] > 0 ? round(($kontribusiGrand['total'] / $kontribusiGrand['target']) * 100, 1) : 0,
                    'status' => $statusKontribusi($kontribusiGrand['total'], $kontribusiGrand['target']),
                ],
            ];
        }

        $bulanBerjalan = $tahun < now()->year ? 12 : ($tahun > now()->year ? 0 : now()->month);

        $analisis = [
            'tipe' => 'gm_pemasukan_kotor',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progressGlobal,
                'bulan_berjalan' => $bulanBerjalan,
                'per_bulan' => $perBulanAnalisis,
                'komponen' => $komponen,
                'per_sales' => $perSalesList,
                'per_klien' => array_slice($perKlienList, 0, 15),
                'per_materi' => array_slice($perMateriList, 0, 15),
                'belum_validasi' => $belumValidasi,
                'sumber' => [
                    'total_semua' => $totalSemua,
                    'total_tahun' => $totalTahun,
                    'tahun_lain' => $tahunLain,
                    'tanpa_tanggal' => $tanggalKosong,
                    'valid' => $jumlahValid,
                    'belum_valid' => ['jumlah' => $belumValidTabel['jumlah'], 'kotor' => $belumValidTabel['nilai']],
                ],
                'kontrol' => $kontrol,
                'cek' => $cek,
            ],
        ];

        return [
            'progress' => $progressGlobal,
            'gap' => $gap,
            'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'triwulan_data' => $triwulanData,
            'sales_performance' => ['type' => 'all', 'data' => $allSalesData],
            'kontribusi_sales' => $kontribusiSales,
            'analisis' => $analisis,
        ];
    }

    public function calculatePemasukanBersih($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return 0;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $labaKotor = $this->calculatePemasukanKotor($item, $personId);
        if ($labaKotor <= 0) {
            return 0;
        }

        $nominal = (float) AnalysisReport::where('year', $tahun)->sum('nilai');
        if ($nominal == 0) {
            return 0;
        }

        return round(($nominal / $labaKotor) * 100, 2);
    }

    public function calculatePemasukanBersihDetail($itemDetail, $personId = null)
    {
        $empty = array_merge($this->getDefaultDetailResponse(), ['previous_quarter' => []]);
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $empty;
        }

        $labaKotor = $this->calculatePemasukanKotor($itemDetail, $personId);
        if ($labaKotor <= 0) {
            return $empty;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $empty;
        }

        $currentMonth = now()->month;
        $currentQuarter = ceil($currentMonth / 3);
        $prevQuarter = $currentQuarter - 1;
        $prevYear = $tahun;

        if ($prevQuarter < 1) {
            $prevQuarter = 4;
            --$prevYear;
        }

        $previousQuarterData = AnalysisReport::where('year', $prevYear)->get();
        $dataAnalisis = AnalysisReport::where('year', $tahun)->get();
        $nominal = $dataAnalisis->sum('nilai');

        if ((float) $nominal == 0) {
            return $empty;
        }

        $progress = $labaKotor > 0 ? round(($nominal / $labaKotor) * 100, 2) : 0;
        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', $progress - $nilaiTarget), '0'), '.') : 0;

        $monthly_data = [];
        $daily_breakdown_per_month = [];
        $monthly_progress = [];
        $daily_progress_per_month = [];

        foreach ($dataAnalisis as $report) {
            if (is_null($report->nilai)) {
                continue;
            }

            $month = (int) $report->month;
            $monthKey = $tahun.'-'.str_pad($month, 2, '0', STR_PAD_LEFT);
            $nilai = (float) $report->nilai;

            $monthly_data[$monthKey] = $nilai;
            $monthly_progress[$monthKey] = $labaKotor > 0 ? round(($nilai / $labaKotor) * 100, 1) : 0;

            $dayKey = $monthKey.'-01';
            if (!isset($daily_breakdown_per_month[$monthKey])) {
                $daily_breakdown_per_month[$monthKey] = [];
                $daily_progress_per_month[$monthKey] = [];
            }

            $daily_breakdown_per_month[$monthKey][$dayKey] = $nilai;
            $daily_progress_per_month[$monthKey][$dayKey] = $labaKotor > 0 ? round(($nilai / $labaKotor) * 100, 1) : 0;
        }

        ksort($monthly_data);
        ksort($monthly_progress);
        ksort($daily_breakdown_per_month);
        ksort($daily_progress_per_month);

        $bulanBerjalan = $tahun < now()->year ? 12 : ($tahun > now()->year ? 0 : now()->month);

        $kotorBulan = ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)
            ->where('status', 'valid')
            ->selectRaw('MONTH(tanggal_mulai) as bulan, SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as kotor')
            ->groupBy('bulan')
            ->pluck('kotor', 'bulan');

        $perBulanLaporan = [];
        for ($m = 1; $m <= 12; ++$m) {
            $laporanBulan = $dataAnalisis->filter(fn ($r) => (int) $r->month === $m);
            $perBulanLaporan[sprintf('%d-%02d', $tahun, $m)] = [
                'laporan' => $laporanBulan->count(),
                'nilai' => (float) $laporanBulan->sum('nilai'),
                'kotor' => (int) ($kotorBulan[$m] ?? 0),
                'ada_file' => $laporanBulan->contains(fn ($r) => !empty($r->file_paths)),
                'ada_deskripsi' => $laporanBulan->contains(fn ($r) => !empty($r->description)),
            ];
        }

        $bulanTanpaLaporan = 0;
        $bulanGanda = 0;
        foreach ($perBulanLaporan as $keyBulan => $v) {
            $nomorBulan = (int) substr($keyBulan, 5, 2);
            if ($nomorBulan <= $bulanBerjalan && $v['laporan'] === 0) {
                ++$bulanTanpaLaporan;
            }
            if ($v['laporan'] > 1) {
                ++$bulanGanda;
            }
        }

        $analisis = [
            'tipe' => 'gm_pemasukan_bersih',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progress,
                'laba_kotor' => $labaKotor,
                'nominal' => (float) $nominal,
                'bulan_berjalan' => $bulanBerjalan,
                'per_bulan' => $perBulanLaporan,
                'kontrol' => [
                    ['kunci' => 'nominal_db', 'a' => (float) $nominal, 'b' => (float) AnalysisReport::where('year', $tahun)->sum('nilai')],
                    ['kunci' => 'nominal_bulan', 'a' => (float) $nominal, 'b' => array_sum(array_column($perBulanLaporan, 'nilai'))],
                    ['kunci' => 'kotor_bulan', 'a' => (float) $labaKotor, 'b' => array_sum(array_column($perBulanLaporan, 'kotor'))],
                ],
                'cek' => [
                    ['kunci' => 'bulan_tanpa_laporan', 'jumlah' => $bulanTanpaLaporan],
                    ['kunci' => 'laporan_ganda', 'jumlah' => $bulanGanda],
                    ['kunci' => 'nilai_kosong', 'jumlah' => $dataAnalisis->filter(fn ($r) => is_null($r->nilai))->count()],
                    ['kunci' => 'nilai_negatif', 'jumlah' => $dataAnalisis->filter(fn ($r) => !is_null($r->nilai) && (float) $r->nilai < 0)->count(), 'nilai' => (float) $dataAnalisis->filter(fn ($r) => !is_null($r->nilai) && (float) $r->nilai < 0)->sum('nilai')],
                    ['kunci' => 'tanpa_file', 'jumlah' => $dataAnalisis->filter(fn ($r) => empty($r->file_paths))->count()],
                    ['kunci' => 'tanpa_deskripsi', 'jumlah' => $dataAnalisis->filter(fn ($r) => empty($r->description))->count()],
                    ['kunci' => 'nominal_lebih_kotor', 'jumlah' => $nominal > $labaKotor ? 1 : 0, 'nilai' => $nominal > $labaKotor ? (float) ($nominal - $labaKotor) : 0],
                ],
            ],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => ['manual_document' => $detail->manual_document],
            'pie_chart' => ['above' => $dataAnalisis->count(), 'below' => $dataAnalisis->count() - 4],
            'monthly_data' => $monthly_data,
            'daily_breakdown_per_month' => $daily_breakdown_per_month,
            'monthly_progress' => $monthly_progress,
            'daily_progress_per_month' => $daily_progress_per_month,
            'previous_quarter' => ['year' => $prevYear, 'data' => $previousQuarterData],
            'analisis' => $analisis,
        ];
    }

    public function calculateTargetPenjualanProjectTahunan($item, $personId = null)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return 0;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $total = (float) LeadProject::where('status', 'won')
            ->where('tahun_periode', $tahun)
            ->sum('estimasi_nilai');

        return round($total, 2);
    }

    public function calculateTargetPenjualanProjectTahunanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $empty = array_merge($this->getDefaultDetailResponse(), ['triwulan_data' => [], 'sales_performance' => null]);

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $empty;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $empty;
        }

        $wonRows = LeadProject::where('status', 'won')
            ->where('tahun_periode', $tahun)
            ->get(['sales_id', 'created_at', 'estimasi_nilai']);

        $sales = $wonRows
            ->filter(fn ($r) => $r->created_at)
            ->groupBy(fn ($r) => $r->created_at->format('Y-m-d'))
            ->map(fn ($g, $tanggal) => (object) ['tanggal' => $tanggal, 'total' => (float) $g->sum('estimasi_nilai')])
            ->values();

        $totalSales = 0;
        $dailyBreakdownPerMonth = [];
        $monthlyDataTemp = [];
        $triwulanDataTemp = [1 => 0, 2 => 0, 3 => 0, 4 => 0];

        foreach ($sales as $row) {
            $date = Carbon::parse($row->tanggal);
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

        $totalSales = (float) $wonRows->sum('estimasi_nilai');

        $monthlyData = [];
        foreach ($monthlyDataTemp as $month => $total) {
            $monthlyData[$month] = (float) number_format($total, 1, '.', '');
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);

        $triwulanData = [];
        for ($i = 1; $i <= 4; ++$i) {
            $triwulanData['Triwulan_'.$i] = (float) number_format($triwulanDataTemp[$i], 1, '.', '');
        }

        $progressGlobal = (float) $totalSales;
        $gap = $progressGlobal - $nilaiTarget;
        $above = $totalSales >= $nilaiTarget ? 1 : 0;
        $below = 1 - $above;

        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($monthlyData as $month => $value) {
            $monthlyProgress[$month] = $nilaiTarget > 0 ? (float) number_format(((float) $value / $nilaiTarget) * 100, 1, '.', '') : 0;
        }

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                if (!isset($dailyProgressPerMonth[$month])) {
                    $dailyProgressPerMonth[$month] = [];
                }
                $dailyProgressPerMonth[$month][$day] = $nilaiTarget > 0 ? (float) number_format(((float) $value / $nilaiTarget) * 100, 1, '.', '') : 0;
            }
        }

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

        $salesRevenues = $wonRows
            ->groupBy('sales_id')
            ->map(fn ($g) => (float) $g->sum('estimasi_nilai'));

        $detailPersons = detailPersonKPI::where('id_target', $itemDetail->id)
            ->whereIn('id_karyawan', $allKaryawan->pluck('id'))
            ->get()
            ->keyBy('id_karyawan');

        $allSalesData = [];
        foreach ($allKaryawan as $karyawanItem) {
            $salesKey = $karyawanItem->kode_karyawan;
            if (!$salesKey) {
                continue;
            }

            $salesRevenue = (float) ($salesRevenues[$salesKey] ?? 0);
            $detailPerson = $detailPersons->get($karyawanItem->id);
            $presentaseKemampuan = (float) ($detailPerson->presentase_kemampuan ?? 0);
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

        $perStatus = LeadProject::where('tahun_periode', $tahun)
            ->selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(estimasi_nilai), 0) as nilai')
            ->groupBy('status')
            ->get();

        $namaSalesLead = karyawan::whereIn('kode_karyawan', $wonRows->pluck('sales_id')->filter()->unique()->values())
            ->pluck('nama_lengkap', 'kode_karyawan');

        $perSalesLead = $wonRows
            ->groupBy(fn ($r) => $r->sales_id ?: '-')
            ->map(fn ($g, $kode) => [
                'kode' => $kode,
                'nama' => $namaSalesLead[$kode] ?? ($kode === '-' ? 'Tanpa sales' : $kode),
                'jumlah' => $g->count(),
                'nilai' => (float) $g->sum('estimasi_nilai'),
            ])
            ->sortByDesc('nilai')
            ->values();

        $perBulanLead = [];
        foreach ($wonRows->filter(fn ($r) => $r->created_at) as $r) {
            $bulanLead = $r->created_at->format('Y-m');
            $perBulanLead[$bulanLead] = [
                'jumlah' => ($perBulanLead[$bulanLead]['jumlah'] ?? 0) + 1,
                'nilai' => ($perBulanLead[$bulanLead]['nilai'] ?? 0) + (float) $r->estimasi_nilai,
            ];
        }
        ksort($perBulanLead);

        $wonStatus = $perStatus->firstWhere('status', 'won');
        $bukanWon = $perStatus->filter(fn ($s) => $s->status !== 'won' && !empty($s->status));
        $statusKosong = $perStatus->filter(fn ($s) => empty($s->status));
        $jumlahWon = $wonRows->count();

        $analisis = [
            'tipe' => 'penjualan_project',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progressGlobal,
                'jumlah_won' => $jumlahWon,
                'total_tahun' => (int) $perStatus->sum('jumlah'),
                'contoh_tahun_periode' => LeadProject::where('tahun_periode', $tahun)->value('tahun_periode'),
                'per_status' => $perStatus->map(fn ($s) => ['status' => $s->status, 'jumlah' => (int) $s->jumlah, 'nilai' => (float) $s->nilai])->values()->all(),
                'per_sales' => $perSalesLead->all(),
                'per_bulan' => $perBulanLead,
                'rows' => $wonRows->sortByDesc('estimasi_nilai')->take(30)->map(fn ($r) => [
                    'sales_id' => $r->sales_id,
                    'dibuat' => $r->created_at?->format('Y-m-d'),
                    'nilai' => (float) $r->estimasi_nilai,
                ])->values()->all(),
                'untuk_person' => false,
                'kontrol' => [
                    ['kunci' => 'nilai_db', 'a' => $progressGlobal, 'b' => (float) (LeadProject::where('status', 'won')->where('tahun_periode', $tahun)->sum('estimasi_nilai'))],
                    ['kunci' => 'nilai_sales', 'a' => $progressGlobal, 'b' => (float) $perSalesLead->sum('nilai')],
                    ['kunci' => 'nilai_status', 'a' => $progressGlobal, 'b' => (float) ($wonStatus->nilai ?? 0)],
                    ['kunci' => 'jumlah_rows', 'a' => $jumlahWon, 'b' => (int) ($wonStatus->jumlah ?? 0)],
                    ['kunci' => 'jumlah_sales', 'a' => $jumlahWon, 'b' => (int) $perSalesLead->sum('jumlah')],
                ],
                'cek' => [
                    ['kunci' => 'won_tanpa_sales', 'jumlah' => $wonRows->filter(fn ($r) => empty($r->sales_id))->count()],
                    ['kunci' => 'won_nilai_nol', 'jumlah' => $wonRows->filter(fn ($r) => (float) $r->estimasi_nilai == 0)->count()],
                    ['kunci' => 'bukan_won', 'jumlah' => (int) $bukanWon->sum('jumlah'), 'nilai' => (float) $bukanWon->sum('nilai')],
                    ['kunci' => 'status_kosong', 'jumlah' => (int) $statusKosong->sum('jumlah')],
                ],
            ],
        ];

        return [
            'progress' => round($progressGlobal, 2),
            'gap' => round($gap, 1),
            'dataManual' => ['manual_document' => $detail->manual_document],
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'triwulan_data' => $triwulanData,
            'sales_performance' => ['type' => 'all', 'data' => $allSalesData],
            'analisis' => $analisis,
        ];
    }

    public function calculateRasioBiayaOperasionalTerhadapRevenue($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            Log::warning("Data detail tidak valid untuk target ID: {$item->id}");

            return 0;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun atau nilai target tidak valid untuk target ID: {$item->id}");

            return 0;
        }

        $labaKotor = $this->calculatePemasukanKotor($item, $personId);
        if ($labaKotor == 0) {
            return 0;
        }

        $fixedCostCodes = [
            'fc_24', 'fc_25', 'fc_26', 'fc_27', 'fc_28', 'fc_29', 'fc_30', 'fc_31',
            'fc_32', 'fc_33', 'fc_34', 'fc_35', 'fc_36', 'fc_37', 'fc_38', 'fc_39',
            'fc_40', 'fc_44', 'fc_49', 'fc_50', 'fc_51', 'fc_84', 'fc_87',
        ];

        $biayaOperasional = (float) IncomeTransaction::where('year', $tahun)
            ->whereIn('item_code', $fixedCostCodes)
            ->sum('amount');

        $progress = 0;
        if ($biayaOperasional > 0 && $labaKotor > 0) {
            $rasio = ($biayaOperasional / $labaKotor) * 100;
            if ($rasio > 0) {
                $progress = $rasio < $nilaiTarget ? 100 : min(99.9, ($nilaiTarget / $rasio) * 100);
            }
        }

        return max(0, min(100, round($progress, 1)));
    }

    public function calculateRasioBiayaOperasionalTerhadapRevenueDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $labaKotor = $this->calculatePemasukanKotor($itemDetail, $personId);
        if ($labaKotor == 0) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $fixedCostCodes = [
            'fc_24', 'fc_25', 'fc_26', 'fc_27', 'fc_28', 'fc_29', 'fc_30', 'fc_31',
            'fc_32', 'fc_33', 'fc_34', 'fc_35', 'fc_36', 'fc_37', 'fc_38', 'fc_39',
            'fc_40', 'fc_44', 'fc_49', 'fc_50', 'fc_51', 'fc_84', 'fc_87',
        ];

        $hitungRasioProgress = fn (float $rasioNilai, float $targetNilai) => $rasioNilai < $targetNilai
            ? 100
            : min(99.9, ($targetNilai / $rasioNilai) * 100);

        $biayaOperasional = (float) IncomeTransaction::where('year', $tahun)
            ->whereIn('item_code', $fixedCostCodes)
            ->sum('amount');

        $monthlyIncomes = IncomeTransaction::where('year', $tahun)
            ->whereIn('item_code', $fixedCostCodes)
            ->get(['month', 'amount'])
            ->groupBy(fn ($row) => (int) $row->month)
            ->map(fn ($rows) => (float) $rows->sum('amount'))
            ->all();

        $progress = 0;
        $rasio = 0;

        if ($biayaOperasional > 0 && $labaKotor > 0) {
            $rasio = ($biayaOperasional / $labaKotor) * 100;
            if ($rasio > 0) {
                $progress = $hitungRasioProgress($rasio, $nilaiTarget);
            }
        }

        $progress = max(0, min(100, round($progress, 1)));
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = [];
        $monthlyProgressAverages = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        $aboveCount = 0;
        $belowCount = 0;

        for ($bulan = 1; $bulan <= 12; ++$bulan) {
            $monthKey = sprintf('%d-%02d', $tahun, $bulan);
            $incomeBulan = $monthlyIncomes[$bulan] ?? 0;
            $progressBulan = 0;

            if ($incomeBulan > 0 && $labaKotor > 0) {
                $rasioBulan = ($incomeBulan / $labaKotor) * 100;
                if ($rasioBulan > 0) {
                    $progressBulan = $hitungRasioProgress($rasioBulan, $nilaiTarget);
                }
            }

            $progressBulan = max(0, min(100, round($progressBulan, 1)));
            $monthlyAverages[$monthKey] = $progressBulan;
            $monthlyProgressAverages[$monthKey] = $progressBulan;

            $dayKey = sprintf('%d-%02d-01', $tahun, $bulan);
            $dailyBreakdownPerMonth[$monthKey] = [$dayKey => $progressBulan];
            $dailyProgressPerMonth[$monthKey] = [$dayKey => $progressBulan];

            if ($progressBulan >= 100) {
                ++$aboveCount;
            } else {
                ++$belowCount;
            }
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAverages);
        ksort($dailyProgressPerMonth);

        $transaksiBiaya = IncomeTransaction::where('year', $tahun)
            ->whereIn('item_code', $fixedCostCodes)
            ->get(['item_code', 'month', 'amount']);

        $namaBiayaMap = [];
        foreach (Cost::where('status', 'fixed')->get(['id', 'item_code', 'name']) as $cost) {
            if (!empty($cost->item_code)) {
                $namaBiayaMap[$cost->item_code] = $cost->name;
            }
            $namaBiayaMap['fc_' . $cost->id] = $cost->name;
        }

        $perKode = [];
        foreach ($fixedCostCodes as $kode) {
            $perKode[$kode] = [
                'kode' => $kode,
                'nama' => $namaBiayaMap[$kode] ?? $kode,
                'transaksi' => 0,
                'total' => 0.0,
            ];
        }
        foreach ($transaksiBiaya as $t) {
            if (!isset($perKode[$t->item_code])) {
                continue;
            }
            ++$perKode[$t->item_code]['transaksi'];
            $perKode[$t->item_code]['total'] += (float) $t->amount;
        }

        $kotorBulanRasio = ApprovalPendapatan::whereYear('tanggal_mulai', $tahun)
            ->where('status', 'valid')
            ->selectRaw('MONTH(tanggal_mulai) as bulan, SUM(CAST(total_penjualan_kotor AS UNSIGNED)) as kotor')
            ->groupBy('bulan')
            ->pluck('kotor', 'bulan');

        $bulanBerjalan = $tahun < now()->year ? 12 : ($tahun > now()->year ? 0 : now()->month);

        $perBulanAnalisis = [];
        $bulanTanpaBiaya = 0;
        $bulanKotorNol = 0;
        for ($m = 1; $m <= 12; ++$m) {
            $biayaM = (float) ($monthlyIncomes[$m] ?? 0);
            $kotorM = (int) ($kotorBulanRasio[$m] ?? 0);
            $perBulanAnalisis[sprintf('%d-%02d', $tahun, $m)] = ['biaya' => $biayaM, 'kotor' => $kotorM];
            if ($m <= $bulanBerjalan && $biayaM == 0) {
                ++$bulanTanpaBiaya;
            }
            if ($biayaM > 0 && $kotorM == 0) {
                ++$bulanKotorNol;
            }
        }

        $batasBiaya = ($nilaiTarget / 100) * $labaKotor;
        $perKodeList = array_values($perKode);
        usort($perKodeList, fn ($x, $y) => $y['total'] <=> $x['total']);

        $analisis = [
            'tipe' => 'gm_rasio_biaya',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progress,
                'rasio' => round($rasio, 2),
                'laba_kotor' => $labaKotor,
                'biaya' => $biayaOperasional,
                'batas_biaya' => round($batasBiaya),
                'ruang' => round($batasBiaya - $biayaOperasional),
                'bulan_berjalan' => $bulanBerjalan,
                'per_bulan' => $perBulanAnalisis,
                'per_kode' => $perKodeList,
                'kontrol' => [
                    ['kunci' => 'biaya_kode', 'a' => $biayaOperasional, 'b' => array_sum(array_column($perKode, 'total'))],
                    ['kunci' => 'biaya_bulan', 'a' => $biayaOperasional, 'b' => array_sum(array_column($perBulanAnalisis, 'biaya'))],
                    ['kunci' => 'kotor_bulan', 'a' => (float) $labaKotor, 'b' => array_sum(array_column($perBulanAnalisis, 'kotor'))],
                ],
                'cek' => [
                    ['kunci' => 'kode_kosong', 'jumlah' => count(array_filter($perKode, fn ($k) => $k['transaksi'] === 0))],
                    ['kunci' => 'bulan_tanpa_biaya', 'jumlah' => $bulanTanpaBiaya],
                    ['kunci' => 'amount_negatif', 'jumlah' => $transaksiBiaya->filter(fn ($t) => (float) $t->amount < 0)->count(), 'nilai' => (float) $transaksiBiaya->filter(fn ($t) => (float) $t->amount < 0)->sum('amount')],
                    ['kunci' => 'bulan_kotor_nol', 'jumlah' => $bulanKotorNol],
                ],
            ],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $aboveCount, 'below' => $belowCount],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'dataManual' => ['manual_document' => $detail->manual_document],
            'analisis' => $analisis,
        ];
    }

private function getGeneralRoutesPerforma(): array
    {
        return [
            'pemasukan kotor',
            'pemasukan bersih',
            'target penjualan project tahunan',
            'target penjualan tahunan',
            'rasio biaya operasional terhadap revenue',
            'meningkatkan revenue perusahaan',
            'customer acquisition cost',
            'biaya akuisisi perclient',
            'performa kpi departemen',
            'kepuasan pelanggan',
            'peserta puas dengan pelayanan dan fasilitas training',
            'penanganan komplain perseta',
            'penanganan komplain peserta',
            'outstanding',
            'laporan analisis keuangan',
            'pencairan biaya operasional',
            'penyelesaian tagihan perusahaan',
            'akurasi pencatatan masuk',
            'pelaksanaan kegiatan karyawan',
            'pengeluaran biaya karyawan',
            'perbaikan kendaraan',
            'kontrol pengeluaran transportasi',
            'report kondisi kendaraan',
            'feedback kenyamanan berkendaran',
            'feedback kebersihan dan kenyamanan',
            'kepuasan client itsm',
            'inovation adaption rate',
            'availability sistem internal kritis',
            'meningkatkan kepuasan dan loyalitas peserta/client',
            'persentase gap kompetensi tim terhadap standar skill',
            'ketepatan waktu penyelesaian fitur',
            'mengukur kualitas aplikasi agar minim bug',
            'konsistensi campaign digital',
            'efektifitas digital marketing',
            'timeline webinar',
            'keberhasilan support memenuhi sla',
            'kualitas layanan exam',
            'kepuasan peserta pelatihan',
            'upseling lanjutan materi',
            'presentase kinerja instruktur',
            'pengembangan kurikulum pelatihan',
            'peningkatan knowledge sharing',
            'peningkatan kontribusi pelatihan',
            'evaluasi kinerja instruktur',
            'evaluasi kinerja sales',
            'laporan mom',
            'akurasi kelengkapan data penjualan',
            'ketepatan waktu po',
            'kualitas dokumentasi support dan proctor',
            'pendapatan penjualan project',
        ];
    }

    private function prepareTargetForCalculation($target, $currentDetail)
    {
        $targetClone = clone $target;
        $details = $target->detailTargetKPI->values()->all();
        $currentIndex = -1;

        foreach ($details as $index => $detail) {
            if ($detail->id === $currentDetail->id) {
                $currentIndex = $index;
                break;
            }
        }

        if ($currentIndex > 0) {
            $temp = $details[0];
            $details[0] = $details[$currentIndex];
            $details[$currentIndex] = $temp;
        }

        $targetClone->setRelation('detailTargetKPI', collect($details));

        return $targetClone;
    }

    private function hitungDataPerformaDepartemen(int $tahun): array
    {
        $divisions = karyawan::whereNotNull('divisi')
            ->where('divisi', '!=', '')
            ->where('divisi', '!=', 'Direksi')
            ->distinct()
            ->pluck('divisi')
            ->values();

        $divisionAverages = [];
        $kpiRows = [];
        $dilewati = [];
        $semuaDivisi = [];
        $allProgress = [];
        $totalTargets = 0;

        foreach ($divisions as $divisi) {
            $karyawanList = karyawan::query()
                ->where('divisi', $divisi)
                ->where('status_aktif', '1')
                ->whereNot('jabatan', 'Outsource')
                ->whereNot('jabatan', 'Pilih Jabatan')
                ->whereNot('divisi', 'Direksi')
                ->whereNotNull('nip')
                ->where('kode_karyawan', 'NOT LIKE', 'OL%')
                ->select(['id', 'nama_lengkap', 'jabatan'])
                ->get();

            if ($karyawanList->isEmpty()) {
                continue;
            }

            $personIds = $karyawanList->pluck('id')->all();

            $allDetails = \App\Models\DetailTargetKPI::query()
                ->with(['targetKPI.detailTargetKPI.dataTarget', 'dataTarget'])
                ->whereYear('created_at', $tahun)
                ->whereHas('detailPersonKPI', fn ($q) => $q->whereIn('id_karyawan', $personIds))
                ->get();

            if ($allDetails->isEmpty()) {
                continue;
            }

            $semuaDivisi[$divisi] = true;
            $employeeProgressMap = [];
            $processedTargets = [];
            $uniqueTargetTitles = [];

            foreach ($allDetails as $detail) {
                $target = $detail->targetKPI;
                if (!$target) {
                    continue;
                }

                $routeName = strtolower(trim($detail->dataTarget?->asistant_route ?? ''));
                if ($routeName === '' || $routeName === 'performa kpi departemen') {
                    continue;
                }

                $nilaiTarget = (float) ($detail->dataTarget?->nilai_target ?? $detail->nilai_target ?? 0);
                $tipeTarget = $detail->tipe_target;

                $assignedPersonIds = $detail->detailPersonKPI()
                    ->whereIn('id_karyawan', $personIds)
                    ->pluck('id_karyawan')
                    ->all();

                if (empty($assignedPersonIds)) {
                    $dilewati[] = ['divisi' => $divisi, 'judul' => $target->judul ?? '-', 'route' => $routeName];
                    continue;
                }

                $targetProgressPercentagesRaw = [];

                foreach ($assignedPersonIds as $personId) {
                    if ($routeName === 'persentase gap kompetensi tim terhadap standar skill') {
                        $personJabatan = strtolower(optional($karyawanList->firstWhere('id', $personId))->jabatan ?? '');
                        if (!str_contains($personJabatan, 'koordinator itsm') && !str_contains($personJabatan, 'koordinator')) {
                            continue;
                        }
                    }

                    $uniqueKey = $detail->id . '_' . $personId;
                    if (isset($processedTargets[$uniqueKey])) {
                        continue;
                    }
                    $processedTargets[$uniqueKey] = true;

                    $result = $this->getCalculationByRouteCached($target, $personId);
                    $rawProgress = (float) ($result['progress'] ?? 0);
                    $hasData = isset($result['jumlah_dinilai']) ? ((float) $result['jumlah_dinilai'] > 0) : null;
                    $achievement = AchievementCalculator::toAchievement($rawProgress, $tipeTarget, $nilaiTarget, $routeName, $hasData);

                    $employeeProgressMap[$personId][] = $achievement;
                    $targetProgressPercentagesRaw[] = $achievement;
                }

                $avgTarget = !empty($targetProgressPercentagesRaw)
                    ? round(array_sum($targetProgressPercentagesRaw) / count($targetProgressPercentagesRaw), 1)
                    : 0.0;

                if (!isset($uniqueTargetTitles[$target->judul])) {
                    $uniqueTargetTitles[$target->judul] = true;
                    $allProgress[] = $avgTarget;
                    $kpiRows[] = [
                        'divisi' => $divisi,
                        'judul' => $target->judul ?? '-',
                        'route' => $routeName,
                        'progress' => $avgTarget,
                    ];
                }
            }

            $totalProgressSum = 0.0;
            $totalEmployeeWithProgress = 0;

            foreach ($karyawanList as $karyawan) {
                $rawProgressList = $employeeProgressMap[$karyawan->id] ?? [];
                if (!empty($rawProgressList)) {
                    $rataRataKaryawan = round(array_sum($rawProgressList) / count($rawProgressList), 1);
                    $totalProgressSum += $rataRataKaryawan;
                    $totalEmployeeWithProgress++;
                }
            }

            if ($totalEmployeeWithProgress > 0) {
                $divisionAverages[$divisi] = round($totalProgressSum / $totalEmployeeWithProgress, 1);
                $totalTargets += count($uniqueTargetTitles);
            }
        }

        $progress = empty($divisionAverages)
            ? 0
            : round(array_sum($divisionAverages) / count($divisionAverages), 1);

        return [
            'progress' => $progress,
            'division_averages' => $divisionAverages,
            'kpi_rows' => $kpiRows,
            'dilewati' => $dilewati,
            'semua_divisi' => $semuaDivisi,
            'all_progress' => $allProgress,
            'total_targets' => $totalTargets,
        ];
    }

    public function calculatePerformaKPIDepartemen($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        $tahun = (int) ($detail?->detail_jangka ?: now()->year);

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $hasil = $this->hitungDataPerformaDepartemen($tahun);

        return $hasil['progress'];
    }

    public function calculatePerformaKPIDepartemenDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $tahun = (int) ($detail?->detail_jangka ?: now()->year);

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $hasil = $this->hitungDataPerformaDepartemen($tahun);
        $divisionAverages = $hasil['division_averages'];

        if (empty($divisionAverages)) {
            return $this->getDefaultDetailResponse();
        }

        $progress = $hasil['progress'];
        $kpiRows = $hasil['kpi_rows'];
        $dilewati = $hasil['dilewati'];
        $semuaDivisi = $hasil['semua_divisi'];
        $allProgress = $hasil['all_progress'];
        $divisionBreakdown = $divisionAverages;

        $nilaiTarget = (float) ($detail?->nilai_target ?? $detail?->dataTarget?->nilai_target ?? 100);
        if ($nilaiTarget <= 0) {
            $nilaiTarget = 100;
        }

        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        if ($gap === '-0' || $gap === '') {
            $gap = '0';
        }

        $above = round(max(0, $progress), 1);
        $below = round(max(0, 100 - $progress), 1);

        $divisiAnalisis = [];
        foreach (collect($kpiRows)->groupBy('divisi') as $namaDivisi => $baris) {
            $terendah = $baris->sortBy('progress')->first();
            $divisiAnalisis[] = [
                'nama' => $namaDivisi,
                'jumlah' => $baris->count(),
                'rata' => $divisionAverages[$namaDivisi],
                'terendah_judul' => $terendah['judul'],
                'terendah_nilai' => $terendah['progress'],
            ];
        }
        usort($divisiAnalisis, fn ($x, $y) => $x['rata'] <=> $y['rata']);

        $rataDivisiUlang = count($divisiAnalisis) > 0
            ? round(array_sum(array_column($divisiAnalisis, 'rata')) / count($divisiAnalisis), 1)
            : 0;

        $sorted = $divisionAverages;
        arsort($sorted);
        $topDivisionName = array_key_first($sorted);
        $topDivisionValue = $sorted[$topDivisionName];
        asort($sorted);
        $lowestDivisionName = array_key_first($sorted);
        $lowestDivisionValue = $sorted[$lowestDivisionName];

        $mean = count($allProgress) ? array_sum($allProgress) / count($allProgress) : 0;
        $variance = count($allProgress)
            ? array_sum(array_map(fn ($v) => pow($v - $mean, 2), $allProgress)) / count($allProgress)
            : 0;
        $consistency = sqrt($variance) < 10 ? 'stable' : 'fluctuating';

        $targetStatus = $progress >= $nilaiTarget ? 'on_track' : ($gapRaw >= -5 ? 'at_risk' : 'behind');

        $riskDivisions = [];
        foreach ($divisionBreakdown as $div => $val) {
            if ($val < 70) {
                $riskDivisions[] = ['name' => $div, 'value' => $val];
            }
        }

        $insight = "Performa KPI departemen stable dengan rata-rata {$progress}%. "
            ."Divisi terbaik {$topDivisionName} ({$topDivisionValue}%), "
            ."terendah {$lowestDivisionName} ({$lowestDivisionValue}%). "
            ."Status target: {$targetStatus}, konsistensi {$consistency}.";

        $analisis = [
            'tipe' => 'gm_performa_departemen',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progress,
                'total_target' => $hasil['total_targets'],
                'divisi' => $divisiAnalisis,
                'kpi' => $kpiRows,
                'dilewati' => $dilewati,
                'kontrol' => [
                    ['kunci' => 'divisi_rata', 'a' => $progress, 'b' => $rataDivisiUlang],
                    ['kunci' => 'jumlah_kpi', 'a' => count($kpiRows), 'b' => array_sum(array_column($divisiAnalisis, 'jumlah'))],
                ],
                'cek' => [
                    ['kunci' => 'kpi_dilewati', 'jumlah' => count($dilewati)],
                    ['kunci' => 'kpi_nol', 'jumlah' => count(array_filter($kpiRows, fn ($r) => $r['progress'] == 0))],
                    ['kunci' => 'divisi_tanpa_kpi', 'jumlah' => count($semuaDivisi) - count($divisionAverages)],
                ],
            ],
        ];

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'division_breakdown' => $divisionBreakdown,
            'top_division' => ['name' => $topDivisionName, 'value' => $topDivisionValue],
            'lowest_division' => ['name' => $lowestDivisionName, 'value' => $lowestDivisionValue],
            'trend' => 'stable',
            'trend_value' => 0,
            'consistency' => $consistency,
            'target_status' => $targetStatus,
            'total_kpi' => $hasil['total_targets'],
            'total_division' => count($divisionBreakdown),
            'risk_divisions' => $riskDivisions,
            'insight' => $insight,
            'analisis' => $analisis,
        ]);
    }
}