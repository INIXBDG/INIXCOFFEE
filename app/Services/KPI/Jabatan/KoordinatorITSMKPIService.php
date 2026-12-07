<?php

namespace App\Services\KPI\Jabatan;

use App\Models\SurveyKepuasan;
use App\Models\activityLog;
use App\Models\detailPersonKPI;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class KoordinatorITSMKPIService
{
    use KPIDefaultResponseTrait;

    public function calculateMeningkatkanKepuasanDanLoyalitasPeserta($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");
            return 0;
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $dataSurvey = SurveyKepuasan::select('q1', 'q2', 'q4')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($dataSurvey->isEmpty()) {
            return 0;
        }

        $totalResponden = 0;
        $respondenPuas = 0;

        foreach ($dataSurvey as $survey) {
            $nilaiQ1 = match ($survey->q1) {
                1 => 10,
                2 => 20,
                3 => 30,
                4 => 40,
                default => 0,
            };

            $nilaiQ4 = match ($survey->q4) {
                1 => 10,
                2 => 20,
                3 => 30,
                4 => 40,
                default => 0,
            };

            $nilaiQ2 = match ($survey->q2) {
                'Ya' => 20,
                'Tidak' => 10,
                default => 0,
            };

            $totalBaris = min(100, max(0, $nilaiQ1 + $nilaiQ2 + $nilaiQ4));
            $skor = 1 + ($totalBaris * 3) / 100;

            $totalResponden++;
            if ($skor >= 3.0) {
                $respondenPuas++;
            }
        }

        return round(($respondenPuas / $totalResponden) * 100, 1);
    }

    public function calculateMeningkatkanKepuasanDanLoyalitasPesertaDetail($itemDetail, $personId = null)
    {
        $kosong = array_merge($this->getDefaultDetailResponse(), ['feedback_kosong' => true]);
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $kosong;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $kosong;
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
        $threshold = 3.0;

        $codes = ['q1', 'q2', 'q4'];
        $questionMeta = [
            'q1' => ['kategori' => 'Survei Kepuasan', 'pertanyaan' => 'Pertanyaan 1'],
            'q2' => ['kategori' => 'Survei Kepuasan', 'pertanyaan' => 'Pertanyaan 2 (Ya/Tidak)'],
            'q4' => ['kategori' => 'Survei Kepuasan', 'pertanyaan' => 'Pertanyaan 4'],
        ];

        $dataSurvey = SurveyKepuasan::select('q1', 'q2', 'q4', 'created_at')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        $dbTahun = SurveyKepuasan::whereBetween('created_at', [$start, $end])->count();
        $dbSemua = SurveyKepuasan::count();
        $tanpaTanggal = SurveyKepuasan::whereNull('created_at')->count();

        if ($dataSurvey->isEmpty()) {
            return $kosong;
        }

        $totalResponden = 0;
        $respondenPuas = 0;
        $monthlyData = $monthlyProgress = [];
        $dailyAvgBucket = $dailyPctBucket = [];
        $rows = [];
        $monthlySummary = [];
        $buckets = ['< 2.0' => 0, '2.0 - 2.49' => 0, '2.5 - 2.99' => 0, '3.0 - 3.49' => 0, '3.5 - 3.99' => 0, '4.0' => 0];

        $sumAvg = 0.0;
        $minAvg = PHP_FLOAT_MAX;
        $maxAvg = 0.0;
        $semuaKosong = 0;
        $sebagianKosong = 0;

        $jawab = [
            'q1' => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, 'kosong' => 0, 'asing' => 0],
            'q2' => ['Ya' => 0, 'Tidak' => 0, 'kosong' => 0, 'asing' => 0],
            'q4' => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, 'kosong' => 0, 'asing' => 0],
        ];

        $qStat = [];
        foreach ($codes as $c) {
            $qStat[$c] = [
                'sum' => 0.0, 'n' => 0, 'min' => PHP_FLOAT_MAX, 'max' => 0.0, 'high' => 0,
                'dist' => [1 => 0, 2 => 0, 3 => 0, 4 => 0],
            ];
        }

        foreach ($dataSurvey as $survey) {
            $nilaiQ1 = match ($survey->q1) {
                1 => 10,
                2 => 20,
                3 => 30,
                4 => 40,
                default => 0,
            };

            $nilaiQ4 = match ($survey->q4) {
                1 => 10,
                2 => 20,
                3 => 30,
                4 => 40,
                default => 0,
            };

            $nilaiQ2 = match ($survey->q2) {
                'Ya' => 20,
                'Tidak' => 10,
                default => 0,
            };

            $tampil = [
                match ($survey->q1) { 1 => 1.0, 2 => 2.0, 3 => 3.0, 4 => 4.0, default => null },
                match ($survey->q2) { 'Ya' => 4.0, 'Tidak' => 2.0, default => null },
                match ($survey->q4) { 1 => 1.0, 2 => 2.0, 3 => 3.0, 4 => 4.0, default => null },
            ];

            $jumlahKosongBaris = 0;
            foreach ($codes as $i => $c) {
                $raw = $survey->{$c};
                if ($raw === null || $raw === '') {
                    $jawab[$c]['kosong']++;
                    $jumlahKosongBaris++;
                } elseif ($c === 'q2') {
                    if (in_array($raw, ['Ya', 'Tidak'], true)) {
                        $jawab[$c][$raw]++;
                    } else {
                        $jawab[$c]['asing']++;
                    }
                } else {
                    if (in_array($raw, [1, 2, 3, 4], true)) {
                        $jawab[$c][(string) $raw]++;
                    } else {
                        $jawab[$c]['asing']++;
                    }
                }

                $v = $tampil[$i];
                if ($v === null) {
                    continue;
                }
                $qStat[$c]['sum'] += $v;
                $qStat[$c]['n']++;
                $qStat[$c]['min'] = min($qStat[$c]['min'], $v);
                $qStat[$c]['max'] = max($qStat[$c]['max'], $v);
                if ($v >= $threshold) {
                    $qStat[$c]['high']++;
                }
                $r = (int) round($v);
                if ($r >= 1 && $r <= 4) {
                    $qStat[$c]['dist'][$r]++;
                }
            }

            if ($jumlahKosongBaris === count($codes)) {
                $semuaKosong++;
            } elseif ($jumlahKosongBaris > 0) {
                $sebagianKosong++;
            }

            $totalBaris = min(100, max(0, $nilaiQ1 + $nilaiQ2 + $nilaiQ4));
            $skor = 1 + ($totalBaris * 3) / 100;
            $isPuas = $skor >= $threshold;
            $pct = $isPuas ? 100 : 0;

            $totalResponden++;
            if ($isPuas) {
                $respondenPuas++;
            }

            $date = Carbon::parse($survey->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $skor;
            $monthlyProgress[$monthKey][] = $pct;
            $dailyAvgBucket[$monthKey][$dayKey][] = $skor;
            $dailyPctBucket[$monthKey][$dayKey][] = $pct;

            $sumAvg += $skor;
            $minAvg = min($minAvg, $skor);
            $maxAvg = max($maxAvg, $skor);

            $bucket = match (true) {
                $skor < 2 => '< 2.0',
                $skor < 2.5 => '2.0 - 2.49',
                $skor < 3 => '2.5 - 2.99',
                $skor < 3.5 => '3.0 - 3.49',
                $skor < 4 => '3.5 - 3.99',
                default => '4.0',
            };
            $buckets[$bucket]++;

            $monthlySummary[$monthKey] ??= ['total' => 0, 'puas' => 0, 'tidak' => 0, 'sum' => 0.0];
            $monthlySummary[$monthKey]['total']++;
            $monthlySummary[$monthKey]['sum'] += $skor;
            $monthlySummary[$monthKey][$isPuas ? 'puas' : 'tidak']++;

            $rows[] = [
                'tanggal' => $date->format('Y-m-d H:i'),
                'scores' => $tampil,
                'avg' => round($skor, 2),
                'puas' => $isPuas,
                'komentar' => '',
            ];
        }

        $progress = round(($respondenPuas / $totalResponden) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = $monthlyProgressAvg = [];
        foreach ($monthlyData as $m => $vals) {
            $monthlyAverages[$m] = round(array_sum($vals) / count($vals), 1);
        }
        foreach ($monthlyProgress as $m => $vals) {
            $monthlyProgressAvg[$m] = round(array_sum($vals) / count($vals), 1);
        }

        $dailyBreakdownPerMonth = $dailyProgressPerMonth = [];
        foreach ($dailyAvgBucket as $m => $days) {
            foreach ($days as $hr => $vals) {
                $dailyBreakdownPerMonth[$m][$hr] = round(array_sum($vals) / count($vals), 1);
            }
        }
        foreach ($dailyPctBucket as $m => $days) {
            foreach ($days as $hr => $vals) {
                $dailyProgressPerMonth[$m][$hr] = round(array_sum($vals) / count($vals), 1);
            }
        }

        ksort($monthlyAverages);
        ksort($monthlyProgressAvg);
        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);
        ksort($monthlySummary);
        foreach ($dailyBreakdownPerMonth as &$hrList) {
            ksort($hrList);
        }
        foreach ($dailyProgressPerMonth as &$hrList) {
            ksort($hrList);
        }
        unset($hrList);

        $monthlyRows = [];
        foreach ($monthlySummary as $m => $v) {
            $monthlyRows[] = [
                'bulan' => $m,
                'total' => $v['total'],
                'puas' => $v['puas'],
                'tidak' => $v['tidak'],
                'avg' => round($v['sum'] / $v['total'], 2),
                'pct' => round(($v['puas'] / $v['total']) * 100, 1),
            ];
        }

        $questionAverages = [];
        $kategoriAgg = [];
        foreach ($codes as $c) {
            $s = $qStat[$c];
            $n = $s['n'];
            $avg = $n > 0 ? $s['sum'] / $n : 0;

            $questionAverages[] = [
                'kode' => $c,
                'kategori' => $questionMeta[$c]['kategori'],
                'label' => $questionMeta[$c]['pertanyaan'],
                'avg' => round($avg, 2),
                'min' => $n > 0 ? $s['min'] : 0,
                'max' => $n > 0 ? $s['max'] : 0,
                'n' => $n,
                'pct_tinggi' => $n > 0 ? round(($s['high'] / $n) * 100, 1) : 0,
                'distribusi' => $s['dist'],
            ];

            $k = $questionMeta[$c]['kategori'];
            $kategoriAgg[$k] ??= ['sum' => 0.0, 'n' => 0, 'jumlah_pertanyaan' => 0];
            $kategoriAgg[$k]['sum'] += $s['sum'];
            $kategoriAgg[$k]['n'] += $n;
            $kategoriAgg[$k]['jumlah_pertanyaan']++;
        }

        $kategoriSummary = [];
        foreach ($kategoriAgg as $k => $v) {
            $kategoriSummary[] = [
                'kategori' => $k,
                'jumlah_pertanyaan' => $v['jumlah_pertanyaan'],
                'avg' => $v['n'] > 0 ? round($v['sum'] / $v['n'], 2) : 0,
            ];
        }

        $puasSebaran = $buckets['3.0 - 3.49'] + $buckets['3.5 - 3.99'] + $buckets['4.0'];
        $puasBulan = array_sum(array_column($monthlyRows, 'puas'));
        $totalBulan = array_sum(array_column($monthlyRows, 'total'));

        $kontrol = [
            ['kunci' => 'total_db', 'a' => $totalResponden, 'b' => $dbTahun],
            ['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => $totalBulan],
            ['kunci' => 'total_sebaran', 'a' => $totalResponden, 'b' => array_sum($buckets)],
            ['kunci' => 'total_q1', 'a' => $totalResponden, 'b' => array_sum($jawab['q1'])],
            ['kunci' => 'total_q2', 'a' => $totalResponden, 'b' => array_sum($jawab['q2'])],
            ['kunci' => 'total_q4', 'a' => $totalResponden, 'b' => array_sum($jawab['q4'])],
            ['kunci' => 'puas_bulan', 'a' => $respondenPuas, 'b' => $puasBulan],
            ['kunci' => 'puas_sebaran', 'a' => $respondenPuas, 'b' => $puasSebaran],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalBulan > 0 ? round(($puasBulan / $totalBulan) * 100, 1) : 0],
        ];

        $asing = $jawab['q1']['asing'] + $jawab['q2']['asing'] + $jawab['q4']['asing'];

        $cek = [
            ['kunci' => 'semua_kosong', 'jumlah' => $semuaKosong],
            ['kunci' => 'sebagian_kosong', 'jumlah' => $sebagianKosong],
            ['kunci' => 'jawaban_asing', 'jumlah' => $asing],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $respondenPuas, 'below' => $totalResponden - $respondenPuas],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'feedback_summary' => [
                'threshold' => $threshold,
                'target' => $nilaiTarget,
                'tahun' => $tahun,
                'total' => $totalResponden,
                'puas' => $respondenPuas,
                'tidak_puas' => $totalResponden - $respondenPuas,
                'avg_overall' => round($sumAvg / $totalResponden, 2),
                'min_avg' => round($minAvg, 2),
                'max_avg' => round($maxAvg, 2),
                'skala_maks' => 4,
            ],
            'question_codes' => $codes,
            'question_averages' => $questionAverages,
            'kategori_summary' => $kategoriSummary,
            'rating_distribution' => $buckets,
            'monthly_summary' => $monthlyRows,
            'feedback_rows' => $rows,
            'analisis' => [
                'tipe' => 'kepuasan_itsm',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'threshold' => $threshold,
                    'total' => $totalResponden,
                    'puas' => $respondenPuas,
                    'tidak' => $totalResponden - $respondenPuas,
                    'avg' => round($sumAvg / $totalResponden, 2),
                    'min' => round($minAvg, 2),
                    'max' => round($maxAvg, 2),
                    'jawaban' => $jawab,
                    'sebaran' => $buckets,
                    'per_bulan' => $monthlyRows,
                    'sumber' => [
                        'total_semua' => $dbSemua,
                        'total_tahun' => $dbTahun,
                        'tahun_lain' => max(0, $dbSemua - $dbTahun - $tanpaTanggal),
                        'tanpa_tanggal' => $tanpaTanggal,
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateAvailabilitySistemInternalKritis($item, $personId)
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

        $stats = activityLog::whereBetween('status', ['100', '599'])
            ->whereBetween('checked_at', [$start, $end])
            ->selectRaw('COUNT(*) as total_checks, SUM(CASE WHEN is_up = 1 THEN 1 ELSE 0 END) as up_checks')
            ->first();

        $totalChecks = $stats->total_checks ?? 0;
        $upChecks = $stats->up_checks ?? 0;

        if ($totalChecks == 0) {
            return 0;
        }

        return round(($upChecks / $totalChecks) * 100, 1);
    }

    public function calculateAvailabilitySistemInternalKritisDetail($itemDetail, $personId = null)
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

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $dasar = fn() => activityLog::whereBetween('status', ['100', '599'])->whereBetween('checked_at', [$start, $end]);
        $sqlUp = 'SUM(CASE WHEN is_up = 1 THEN 1 ELSE 0 END)';

        $tabelLog = (new activityLog)->getTable();
        $kolomSistem = null;
        foreach (['nama_sistem', 'sistem', 'system_name', 'system', 'nama', 'name', 'url', 'endpoint', 'service', 'monitor'] as $kandidat) {
            if (Schema::hasColumn($tabelLog, $kandidat)) {
                $kolomSistem = $kandidat;
                break;
            }
        }

        $harian = $dasar()
            ->selectRaw("DATE(checked_at) as tgl, COUNT(*) as total, {$sqlUp} as up")
            ->groupBy('tgl')
            ->orderBy('tgl')
            ->get();

        if ($harian->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $totalChecks = (int) $harian->sum('total');
        $upChecks = (int) $harian->sum('up');
        $downChecks = $totalChecks - $upChecks;

        $progress = round(($upChecks / $totalChecks) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $bulanAgg = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        $hariBuruk = [];

        foreach ($harian as $h) {
            $dk = (string) $h->tgl;
            $mk = substr($dk, 0, 7);
            $total = (int) $h->total;
            $up = (int) $h->up;

            $bulanAgg[$mk] ??= ['total' => 0, 'up' => 0];
            $bulanAgg[$mk]['total'] += $total;
            $bulanAgg[$mk]['up'] += $up;

            $nilaiHari = round(($up / $total) * 100, 1);
            $dailyBreakdownPerMonth[$mk][$dk] = $nilaiHari;
            $dailyProgressPerMonth[$mk][$dk] = $nilaiHari;

            if ($total - $up > 0) {
                $hariBuruk[] = ['tgl' => $dk, 'total' => $total, 'gagal' => $total - $up, 'ketersediaan' => ($up / $total) * 100];
            }
        }

        ksort($bulanAgg);
        $monthlyAverages = [];
        $monthlyProgressAvg = [];
        $perBulan = [];
        foreach ($bulanAgg as $mk => $v) {
            $nilai = round(($v['up'] / $v['total']) * 100, 1);
            $monthlyAverages[$mk] = $nilai;
            $monthlyProgressAvg[$mk] = $nilai;
            $perBulan[] = ['bulan' => $mk, 'total' => $v['total'], 'up' => $v['up']];
        }

        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);
        foreach ($dailyBreakdownPerMonth as &$hrList) {
            ksort($hrList);
        }
        foreach ($dailyProgressPerMonth as &$hrList) {
            ksort($hrList);
        }
        unset($hrList);

        $jamRows = $dasar()
            ->selectRaw("HOUR(checked_at) as jam, COUNT(*) as total, {$sqlUp} as up")
            ->groupBy('jam')
            ->get()
            ->keyBy('jam');
        $perJam = [];
        for ($j = 0; $j < 24; $j++) {
            $r = $jamRows->get($j);
            $perJam[] = ['jam' => $j, 'total' => $r ? (int) $r->total : 0, 'up' => $r ? (int) $r->up : 0];
        }

        $hariRows = $dasar()
            ->selectRaw("DAYOFWEEK(checked_at) as hari, COUNT(*) as total, {$sqlUp} as up")
            ->groupBy('hari')
            ->get()
            ->keyBy('hari');
        $perHari = [];
        foreach ([2, 3, 4, 5, 6, 7, 1] as $no) {
            $r = $hariRows->get($no);
            $perHari[] = ['hari' => $no, 'total' => $r ? (int) $r->total : 0, 'up' => $r ? (int) $r->up : 0];
        }

        $perStatus = [];
        foreach ($dasar()->selectRaw("status, COUNT(*) as total, {$sqlUp} as up")->groupBy('status')->orderBy('status')->get() as $r) {
            $perStatus[] = ['status' => (string) $r->status, 'total' => (int) $r->total, 'up' => (int) $r->up];
        }

        $perSistem = [];
        if ($kolomSistem) {
            $sistemRows = $dasar()
                ->selectRaw("`{$kolomSistem}` as sistem, COUNT(*) as total, {$sqlUp} as up")
                ->groupBy('sistem')
                ->get()
                ->sortBy(fn($r) => $r->total > 0 ? $r->up / $r->total : 1)
                ->take(20);
            foreach ($sistemRows as $r) {
                $perSistem[] = ['sistem' => (string) ($r->sistem ?? '-'), 'total' => (int) $r->total, 'up' => (int) $r->up];
            }
        }

        usort($hariBuruk, fn($a, $b) => [$a['ketersediaan'], $b['total']] <=> [$b['ketersediaan'], $a['total']]);

        $rentang = $dasar()->selectRaw('MIN(checked_at) as awal, MAX(checked_at) as akhir')->first();
        $detikRentang = max(1, abs(Carbon::parse($rentang->awal)->diffInSeconds(Carbon::parse($rentang->akhir))));
        $intervalDetik = max(1, $detikRentang / max(1, $totalChecks));
        $jedaMaks = max(300, (int) round($intervalDetik * 3));

        $gangguan = [];
        $aktif = [];
        $kolomPilih = $kolomSistem ? ['checked_at', $kolomSistem] : ['checked_at'];
        foreach ($dasar()->whereRaw('(is_up IS NULL OR is_up <> 1)')->select($kolomPilih)->orderBy('checked_at')->cursor() as $row) {
            $t = Carbon::parse($row->checked_at);
            $k = $kolomSistem ? (string) ($row->{$kolomSistem} ?? '-') : '-';
            if (isset($aktif[$k]) && abs($aktif[$k]['akhir']->diffInSeconds($t)) <= $jedaMaks) {
                $aktif[$k]['akhir'] = $t;
                $aktif[$k]['cek']++;
            } else {
                if (isset($aktif[$k])) {
                    $gangguan[] = $aktif[$k];
                }
                $aktif[$k] = ['sistem' => $k, 'awal' => $t, 'akhir' => $t, 'cek' => 1];
            }
        }
        foreach ($aktif as $sisa) {
            $gangguan[] = $sisa;
        }

        foreach ($gangguan as $i => $g) {
            $gangguan[$i]['menit'] = round((abs($g['awal']->diffInSeconds($g['akhir'])) + $intervalDetik) / 60, 1);
        }
        usort($gangguan, fn($a, $b) => $b['menit'] <=> $a['menit']);

        $jumlahGangguan = count($gangguan);
        $terpanjang = $jumlahGangguan > 0 ? $gangguan[0]['menit'] : 0;
        $rataGangguan = $jumlahGangguan > 0 ? round(array_sum(array_column($gangguan, 'menit')) / $jumlahGangguan, 1) : 0;
        $cekDalamGangguan = array_sum(array_column($gangguan, 'cek'));

        $listGangguan = [];
        foreach (array_slice($gangguan, 0, 10) as $g) {
            $listGangguan[] = [
                'sistem' => $g['sistem'],
                'awal' => $g['awal']->format('Y-m-d H:i'),
                'akhir' => $g['akhir']->format('Y-m-d H:i'),
                'menit' => $g['menit'],
                'cek' => $g['cek'],
            ];
        }

        $listBuruk = [];
        foreach (array_slice($hariBuruk, 0, 8) as $h) {
            $listBuruk[] = ['tgl' => $h['tgl'], 'total' => $h['total'], 'gagal' => $h['gagal']];
        }

        $jatah = (int) floor($totalChecks * max(0, 100 - $nilaiTarget) / 100);

        $dbTotal = $dasar()->count();
        $dbUp = $dasar()->where('is_up', 1)->count();
        $isUpKosong = $dasar()->whereNull('is_up')->count();
        $totalSemua = activityLog::count();
        $totalTahun = activityLog::whereBetween('checked_at', [$start, $end])->count();
        $tanpaWaktu = activityLog::whereNull('checked_at')->count();
        $statusLuar = max(0, $totalTahun - $totalChecks);

        $kontrol = [
            ['kunci' => 'total_db', 'a' => $totalChecks, 'b' => $dbTotal],
            ['kunci' => 'up_db', 'a' => $upChecks, 'b' => $dbUp],
            ['kunci' => 'total_bulan', 'a' => $totalChecks, 'b' => array_sum(array_column($perBulan, 'total'))],
            ['kunci' => 'up_bulan', 'a' => $upChecks, 'b' => array_sum(array_column($perBulan, 'up'))],
            ['kunci' => 'total_jam', 'a' => $totalChecks, 'b' => array_sum(array_column($perJam, 'total'))],
            ['kunci' => 'total_hari', 'a' => $totalChecks, 'b' => array_sum(array_column($perHari, 'total'))],
            ['kunci' => 'total_status', 'a' => $totalChecks, 'b' => array_sum(array_column($perStatus, 'total'))],
            ['kunci' => 'gagal_gangguan', 'a' => $downChecks, 'b' => $cekDalamGangguan],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($dbUp / max(1, $dbTotal)) * 100, 1)],
        ];

        $cek = [
            ['kunci' => 'status_luar', 'jumlah' => $statusLuar],
            ['kunci' => 'is_up_kosong', 'jumlah' => $isUpKosong],
            ['kunci' => 'tanpa_waktu', 'jumlah' => $tanpaWaktu],
            ['kunci' => 'tanpa_sistem', 'jumlah' => $kolomSistem ? 0 : 1],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $upChecks, 'below' => $downChecks],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'availability',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'total' => $totalChecks,
                    'up' => $upChecks,
                    'down' => $downChecks,
                    'jatah' => $jatah,
                    'jumlah_gangguan' => $jumlahGangguan,
                    'terpanjang' => $terpanjang,
                    'rata_gangguan' => $rataGangguan,
                    'jeda_maks_menit' => round($jedaMaks / 60, 1),
                    'kolom_sistem' => $kolomSistem,
                    'sumber' => [
                        'total_semua' => $totalSemua,
                        'total_tahun' => $totalTahun,
                        'tanpa_waktu' => $tanpaWaktu,
                        'status_luar' => $statusLuar,
                        'dihitung' => $totalChecks,
                    ],
                    'per_bulan' => $perBulan,
                    'per_jam' => $perJam,
                    'per_hari' => $perHari,
                    'per_status' => $perStatus,
                    'per_sistem' => $perSistem,
                    'hari_buruk' => $listBuruk,
                    'gangguan' => $listGangguan,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    private function ambilSkorTimGap($detailIds)
    {
        return detailPersonKPI::whereIn('detailTargetKey', $detailIds)
            ->whereNotNull('presentase_kemampuan')
            ->where('presentase_standar', '>', 0)
            ->whereHas('karyawan', fn($q) => $q->where('jabatan', '!=', 'Koordinator ITSM'))
            ->get(['id_karyawan', 'presentase_kemampuan', 'presentase_standar']);
    }

    private function hitungGapDariSkor($skor): array
    {
        $avgKemampuan = (float) $skor->avg('presentase_kemampuan');
        $avgStandar = (float) $skor->avg('presentase_standar');

        $gap = $avgStandar > 0 ? round(min(max($avgStandar - $avgKemampuan, 0), 100), 1) : 0;

        return [
            'gap' => $gap,
            'avg_kemampuan' => round($avgKemampuan, 1),
            'avg_standar' => round($avgStandar, 1),
        ];
    }

    public function calculatePersentaseGapKompetensi($item, $personId = null)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail) {
            return 100;
        }

        $skor = $this->ambilSkorTimGap($item->detailTargetKPI->pluck('id'));

        if ($skor->isEmpty()) {
            return 100;
        }

        return $this->hitungGapDariSkor($skor)['gap'];
    }

    public function calculatePersentaseGapKompetensiDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;

        if ($details->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $details->first()->nilai_target;
        if ($nilaiTarget <= 0) {
            return $this->getDefaultDetailResponse();
        }

        $ids = $details->pluck('id');

        $skor = detailPersonKPI::whereIn('detailTargetKey', $ids)
            ->whereNotNull('presentase_kemampuan')
            ->where('presentase_standar', '>', 0)
            ->whereHas('karyawan', fn($q) => $q->where('jabatan', '!=', 'Koordinator ITSM'))
            ->get(['id_karyawan', 'presentase_kemampuan', 'presentase_standar']);

        if ($skor->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $avgKemampuan = (float) $skor->avg('presentase_kemampuan');
        $avgStandar = (float) $skor->avg('presentase_standar');
        $progress = $avgStandar > 0 ? round(min(max($avgStandar - $avgKemampuan, 0), 100), 1) : 0;

        $selisih = round($nilaiTarget - $progress, 1);
        $gapStr = rtrim(rtrim(sprintf('%.1f', $selisih), '0'), '.');
        if ($gapStr === '' || $gapStr === '-0') {
            $gapStr = '0';
        }

        $above = $skor->filter(fn($s) => max($s->presentase_standar - $s->presentase_kemampuan, 0) <= $nilaiTarget)->count();
        $below = $skor->count() - $above;

        $semua = detailPersonKPI::with('karyawan')
            ->whereIn('detailTargetKey', $ids)
            ->whereHas('karyawan', fn($q) => $q->where('jabatan', '!=', 'Koordinator ITSM'))
            ->get();

        $barisTermasukKoordinator = detailPersonKPI::whereIn('detailTargetKey', $ids)->count();

        $perOrang = [];
        foreach ($semua as $row) {
            $id = $row->id_karyawan;
            $perOrang[$id] ??= [
                'nama' => $row->karyawan?->nama_lengkap ?? '-',
                'jabatan' => $row->karyawan?->jabatan ?? '-',
                'baris' => 0,
                'kem' => [],
                'std' => [],
            ];
            $perOrang[$id]['baris']++;
            if (!is_null($row->presentase_kemampuan) && $row->presentase_standar > 0) {
                $perOrang[$id]['kem'][] = (float) $row->presentase_kemampuan;
                $perOrang[$id]['std'][] = (float) $row->presentase_standar;
            }
        }

        $dinilai = [];
        $belumDinilai = [];
        $barisDipakaiOrang = 0;
        $orangGanda = 0;
        foreach ($perOrang as $o) {
            if ($o['baris'] > 1) {
                $orangGanda++;
            }
            if (count($o['kem']) === 0) {
                $belumDinilai[] = ['nama' => $o['nama'], 'jabatan' => $o['jabatan']];
                continue;
            }
            $barisDipakaiOrang += count($o['kem']);
            $kem = array_sum($o['kem']) / count($o['kem']);
            $std = array_sum($o['std']) / count($o['std']);
            $dinilai[] = [
                'nama' => $o['nama'],
                'jabatan' => $o['jabatan'],
                'baris' => count($o['kem']),
                'kemampuan' => round($kem, 1),
                'standar' => round($std, 1),
                'gap' => round(max($std - $kem, 0), 1),
            ];
        }
        usort($dinilai, fn($a, $b) => $b['gap'] <=> $a['gap']);

        $jumlahDinilai = count($dinilai);
        $rataGapIndividu = $jumlahDinilai > 0 ? round(array_sum(array_column($dinilai, 'gap')) / $jumlahDinilai, 1) : 0;
        $avgStdOrang = $jumlahDinilai > 0 ? array_sum(array_column($dinilai, 'standar')) / $jumlahDinilai : 0;
        $avgKemOrang = $jumlahDinilai > 0 ? array_sum(array_column($dinilai, 'kemampuan')) / $jumlahDinilai : 0;
        $gapOrang = $avgStdOrang > 0 ? round(min(max($avgStdOrang - $avgKemOrang, 0), 100), 1) : 0;

        $standarNol = $semua->filter(fn($r) => !($r->presentase_standar > 0))->count();
        $kemampuanKosong = $semua->filter(fn($r) => is_null($r->presentase_kemampuan))->count();
        $luarSkala = $semua->filter(fn($r) => (!is_null($r->presentase_kemampuan) && ($r->presentase_kemampuan < 0 || $r->presentase_kemampuan > 100)) || $r->presentase_standar > 100)->count();

        $kontrol = [
            ['kunci' => 'gap_orang', 'a' => $progress, 'b' => $gapOrang],
            ['kunci' => 'baris_dipakai', 'a' => $skor->count(), 'b' => $barisDipakaiOrang],
            ['kunci' => 'jumlah_orang', 'a' => count($perOrang), 'b' => $jumlahDinilai + count($belumDinilai)],
            ['kunci' => 'rata_kemampuan', 'a' => round($avgKemampuan, 1), 'b' => round($semua->filter(fn($r) => !is_null($r->presentase_kemampuan) && $r->presentase_standar > 0)->avg('presentase_kemampuan') ?? 0, 1)],
        ];

        $cek = [
            ['kunci' => 'belum_dinilai', 'jumlah' => count($belumDinilai)],
            ['kunci' => 'standar_nol', 'jumlah' => $standarNol],
            ['kunci' => 'kemampuan_kosong', 'jumlah' => $kemampuanKosong],
            ['kunci' => 'luar_skala', 'jumlah' => $luarSkala],
            ['kunci' => 'orang_ganda', 'jumlah' => $orangGanda],
        ];

        return [
            'progress' => $progress,
            'gap' => $gapStr,
            'is_inverse' => true,
            'target_maks' => $nilaiTarget,
            'tercapai' => $progress <= $nilaiTarget,
            'avg_kemampuan' => round($avgKemampuan, 1),
            'jumlah_dinilai' => $skor->count(),
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => [],
            'daily_breakdown_per_month' => [],
            'monthly_progress' => [],
            'daily_progress_per_month' => [],
            'analisis' => [
                'tipe' => 'gap_kompetensi',
                'data' => [
                    'target' => $nilaiTarget,
                    'gap_tim' => $progress,
                    'avg_kemampuan' => round($avgKemampuan, 1),
                    'avg_standar' => round($avgStandar, 1),
                    'rata_gap_individu' => $rataGapIndividu,
                    'anggota' => $dinilai,
                    'belum' => $belumDinilai,
                    'sumber' => [
                        'baris_total' => $barisTermasukKoordinator,
                        'baris_koordinator' => max(0, $barisTermasukKoordinator - $semua->count()),
                        'baris_anggota' => $semua->count(),
                        'baris_dipakai' => $skor->count(),
                        'orang' => count($perOrang),
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }
}