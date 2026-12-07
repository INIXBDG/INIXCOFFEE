<?php

namespace App\Services\KPI\Jabatan;

use App\Models\Nilaifeedback;
use App\Models\KomplainPeserta;
use App\Models\RKM;
use App\Models\ChecklistKeperluan;
use App\Models\Feedback;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerCareKPIService
{
    use KPIDefaultResponseTrait;

    public function calculatePesertaPuasDenganPelayananDanFasilitasTraining($item, $personId)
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

        $feedbacks = Nilaifeedback::whereBetween('created_at', [$start, $end])->get();
        
        if ($feedbacks->isEmpty()) {
            return 0;
        }

        $totalResponden = 0;
        $respondenPuas = 0;

        foreach ($feedbacks as $fb) {
            $values = [
                (float)($fb->F1 ?? 0), (float)($fb->F2 ?? 0), (float)($fb->F3 ?? 0),
                (float)($fb->F4 ?? 0), (float)($fb->F5 ?? 0), (float)($fb->P1 ?? 0),
                (float)($fb->P2 ?? 0), (float)($fb->P3 ?? 0), (float)($fb->P4 ?? 0),
                (float)($fb->P5 ?? 0), (float)($fb->P6 ?? 0), (float)($fb->P7 ?? 0)
            ];

            $avg = array_sum($values) / 12;
            $avg = min(4, max(1, $avg));
            
            $totalResponden++;
            if ($avg >= 3.5) {
                $respondenPuas++;
            }
        }

        if ($totalResponden === 0) {
            return 0;
        }

        return round(($respondenPuas / $totalResponden) * 100, 1);
    }

    public function calculatePesertaPuasDenganPelayananDanFasilitasTrainingDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun       = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start     = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end       = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
        $threshold = 3.5;

        $codes = ['F1', 'F2', 'F3', 'F4', 'F5', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'];

        $feedbackByKey = Feedback::whereIn('key', ['F', 'P'])
            ->orderBy('id')
            ->get()
            ->groupBy('key');

        $questionMeta = [];
        foreach ($codes as $c) {
            $prefix = substr($c, 0, 1);
            $index  = (int) substr($c, 1) - 1;

            $q = $feedbackByKey->get($prefix)?->values()->get($index);

            $questionMeta[$c] = [
                'kategori'   => $q?->kategori_feedback ?: 'Lainnya',
                'pertanyaan' => $q?->pertanyaan ?: 'Pertanyaan ' . ($index + 1),
            ];
        }

        $feedbacks = Nilaifeedback::select(
                'id',
                'id_rkm',
                'email',
                'TextP',
                'TextF',
                'F1', 'F2', 'F3', 'F4', 'F5',
                'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7',
                'created_at'
            )
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        if ($feedbacks->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $totalResponden = 0;
        $respondenPuas  = 0;

        $monthlyData = $monthlyProgress = [];
        $dailyAvgBucket = $dailyPctBucket = [];

        $rows           = [];
        $monthlySummary = [];
        $buckets = ['< 2.0' => 0, '2.0 - 2.49' => 0, '2.5 - 2.99' => 0, '3.0 - 3.49' => 0, '3.5 - 3.99' => 0, '4.0' => 0];

        $sumAvg = 0.0;
        $minAvg = PHP_FLOAT_MAX;
        $maxAvg = 0.0;

        $qStat = [];
        foreach ($codes as $c) {
            $qStat[$c] = [
                'sum' => 0.0, 'n' => 0, 'min' => PHP_FLOAT_MAX, 'max' => 0.0, 'high' => 0,
                'dist' => [1 => 0, 2 => 0, 3 => 0, 4 => 0],
            ];
        }

        foreach ($feedbacks as $fb) {
            $scores = [];
            $values = [];

            foreach ($codes as $c) {
                $raw = $fb->{$c};
                $isFilled = $raw !== null && $raw !== '' && is_numeric($raw);
                $v = $isFilled ? (float) $raw : null;

                $scores[] = $v;
                $values[] = $v ?? 0.0;

                if ($isFilled) {
                    $s = &$qStat[$c];
                    $s['sum'] += $v;
                    $s['n']++;
                    $s['min'] = min($s['min'], $v);
                    $s['max'] = max($s['max'], $v);
                    if ($v >= $threshold) $s['high']++;
                    $r = (int) round($v);
                    if ($r >= 1 && $r <= 4) $s['dist'][$r]++;
                    unset($s);
                }
            }

            $avg    = min(4, max(1, array_sum($values) / count($codes)));
            $isPuas = $avg >= $threshold;
            $pct    = $isPuas ? 100 : 0;

            $totalResponden++;
            if ($isPuas) $respondenPuas++;

            $date     = Carbon::parse($fb->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey   = $date->format('Y-m-d');

            $monthlyData[$monthKey][]     = $avg;
            $monthlyProgress[$monthKey][] = $pct;
            $dailyAvgBucket[$monthKey][$dayKey][] = $avg;
            $dailyPctBucket[$monthKey][$dayKey][] = $pct;

            $sumAvg += $avg;
            $minAvg  = min($minAvg, $avg);
            $maxAvg  = max($maxAvg, $avg);

            $bucket = match (true) {
                $avg < 2   => '< 2.0',
                $avg < 2.5 => '2.0 - 2.49',
                $avg < 3   => '2.5 - 2.99',
                $avg < 3.5 => '3.0 - 3.49',
                $avg < 4   => '3.5 - 3.99',
                default    => '4.0',
            };
            $buckets[$bucket]++;

            $monthlySummary[$monthKey] ??= ['total' => 0, 'puas' => 0, 'tidak' => 0, 'sum' => 0.0];
            $monthlySummary[$monthKey]['total']++;
            $monthlySummary[$monthKey]['sum'] += $avg;
            $monthlySummary[$monthKey][$isPuas ? 'puas' : 'tidak']++;

            $komentar = trim(implode(' | ', array_filter([
                $fb->TextF ? 'Fasilitas: ' . trim($fb->TextF) : null,
                $fb->TextP ? 'Pelayanan: ' . trim($fb->TextP) : null,
            ])));

            $rows[] = [
                'id'       => $fb->id,
                'id_rkm'   => $fb->id_rkm,
                'email'    => $fb->email,
                'tanggal'  => $date->format('Y-m-d H:i'),
                'scores'   => $scores,
                'avg'      => round($avg, 2),
                'puas'     => $isPuas,
                'komentar' => $komentar,
            ];
        }

        $progress = $totalResponden > 0 ? round(($respondenPuas / $totalResponden) * 100, 1) : 0;
        $gapRaw   = $progress - $nilaiTarget;
        $gap      = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = $monthlyProgressAverages = [];
        foreach ($monthlyData as $m => $vals)     $monthlyAverages[$m]         = round(array_sum($vals) / count($vals), 1);
        foreach ($monthlyProgress as $m => $vals) $monthlyProgressAverages[$m] = round(array_sum($vals) / count($vals), 1);

        $dailyBreakdownPerMonth = $dailyProgressPerMonth = [];
        foreach ($dailyAvgBucket as $m => $days) {
            foreach ($days as $d => $vals) {
                $dailyBreakdownPerMonth[$m][$d] = round(array_sum($vals) / count($vals), 1);
            }
        }
        foreach ($dailyPctBucket as $m => $days) {
            foreach ($days as $d => $vals) {
                $dailyProgressPerMonth[$m][$d] = round(array_sum($vals) / count($vals), 1);
            }
        }

        ksort($monthlyAverages);
        ksort($monthlyProgressAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);
        ksort($monthlySummary);
        foreach ($dailyBreakdownPerMonth as &$d) ksort($d);
        foreach ($dailyProgressPerMonth as &$d) ksort($d);
        unset($d);

        $monthlyRows = [];
        foreach ($monthlySummary as $m => $v) {
            $monthlyRows[] = [
                'bulan' => $m,
                'total' => $v['total'],
                'puas'  => $v['puas'],
                'tidak' => $v['tidak'],
                'avg'   => round($v['sum'] / $v['total'], 2),
                'pct'   => round(($v['puas'] / $v['total']) * 100, 1),
            ];
        }

        $questionAverages = [];
        $kategoriAgg      = [];

        foreach ($codes as $c) {
            $s   = $qStat[$c];
            $n   = $s['n'];
            $avg = $n > 0 ? $s['sum'] / $n : 0;

            $questionAverages[] = [
                'kode'       => $c,
                'kategori'   => $questionMeta[$c]['kategori'],
                'label'      => $questionMeta[$c]['pertanyaan'],
                'avg'        => round($avg, 2),
                'min'        => $n > 0 ? $s['min'] : 0,
                'max'        => $n > 0 ? $s['max'] : 0,
                'n'          => $n,
                'pct_tinggi' => $n > 0 ? round(($s['high'] / $n) * 100, 1) : 0,
                'distribusi' => $s['dist'],
            ];

            $k = $questionMeta[$c]['kategori'];
            $kategoriAgg[$k] ??= ['sum' => 0.0, 'n' => 0, 'jumlah_pertanyaan' => 0];
            $kategoriAgg[$k]['sum'] += $s['sum'];
            $kategoriAgg[$k]['n']   += $n;
            $kategoriAgg[$k]['jumlah_pertanyaan']++;
        }

        $kategoriSummary = [];
        foreach ($kategoriAgg as $k => $v) {
            $kategoriSummary[] = [
                'kategori'          => $k,
                'jumlah_pertanyaan' => $v['jumlah_pertanyaan'],
                'avg'               => $v['n'] > 0 ? round($v['sum'] / $v['n'], 2) : 0,
            ];
        }

        return [
            'progress' => $progress,
            'gap'      => $gap,
            'pie_chart' => [
                'above' => $respondenPuas,
                'below' => max(0, $totalResponden - $respondenPuas),
            ],
            'monthly_data'              => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress'          => $monthlyProgressAverages,
            'daily_progress_per_month'  => $dailyProgressPerMonth,

            'feedback_summary' => [
                'threshold'   => $threshold,
                'target'      => $nilaiTarget,
                'tahun'       => $tahun,
                'total'       => $totalResponden,
                'puas'        => $respondenPuas,
                'tidak_puas'  => $totalResponden - $respondenPuas,
                'avg_overall' => round($sumAvg / $totalResponden, 2),
                'min_avg'     => round($minAvg, 2),
                'max_avg'     => round($maxAvg, 2),
                'skala_maks'  => 4,
            ],
            'question_codes'      => $codes,
            'question_averages'   => $questionAverages,
            'kategori_summary'    => $kategoriSummary,
            'rating_distribution' => $buckets,
            'monthly_summary'     => $monthlyRows,
            'feedback_rows'       => $rows,
        ];
    }

    public function calculateDorongInovasiPelayanan($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $progress = 0;
        if (!is_null($detail->manual_value) && is_numeric($detail->manual_value)) {
            $manualValue = (float) $detail->manual_value;
            if ($manualValue > 0) {
                $progress = $manualValue;
            }
        }

        return round($progress);
    }

    public function calculateDorongInovasiPelayananDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return array_merge($this->getDefaultDetailResponse(), [
                'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            ]);
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            ]);
        }

        $progress = 0;
        if (!is_null($detail->manual_value) && is_numeric($detail->manual_value)) {
            $manualValue = (float) $detail->manual_value;
            if ($manualValue > 0) {
                $progress = $manualValue;
            }
        }

        $progress = round($progress);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $adaNilai = !is_null($detail->manual_value) && is_numeric($detail->manual_value) && (float) $detail->manual_value > 0;
        $adaDokumen = !empty($detail->manual_document);

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => [
                'manual_document' => $detail->manual_document ?? null,
            ],
            'analisis' => [
                'tipe' => 'inovasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'capaian' => $progress,
                    'ada_nilai' => $adaNilai,
                    'ada_dokumen' => $adaDokumen,
                    'nama_dokumen' => $adaDokumen ? basename((string) $detail->manual_document) : null,
                    'tercapai' => $progress >= $nilaiTarget,
                ],
            ],
        ]);
    }

    public function calculatePenangananKomplainPerseta($item, $personId)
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

        $totalData = KomplainPeserta::whereBetween('created_at', [$start, $end])->count();

        if ($totalData === 0) {
            return 0;
        }

        $dataTepatWaktu = KomplainPeserta::whereBetween('created_at', [$start, $end])
            ->whereNotNull('tanggal_selesai')
            ->whereRaw('DATE(created_at) = DATE(tanggal_selesai)')
            ->count();

        return round(($dataTepatWaktu / $totalData) * 100, 1);
    }

    public function calculatePenangananKomplainPersetaDetail($itemDetail, $personId = null)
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

        $komplainData = KomplainPeserta::select('id', 'created_at', 'tanggal_selesai')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        $totalData = $komplainData->count();

        if ($totalData === 0) {
            return $this->getDefaultDetailResponse();
        }

        $dataTepatWaktu = 0;
        $dataTidakTepatWaktu = 0;
        $dailyValues = [];
        $belumSelesai = 0;
        $terlambatSelesai = 0;
        $durasiList = [];
        $bulanStat = [];
        $hariStat = [];
        $daftarMasalah = [];
        $distribusi = [
            'sama_hari' => 0,
            '1_hari' => 0,
            '2_3_hari' => 0,
            '4_7_hari' => 0,
            'lebih_7_hari' => 0,
            'belum' => 0,
        ];

        foreach ($komplainData as $data) {
            $createdDate = Carbon::parse($data->created_at);
            $dateKey = $createdDate->format('Y-m-d');
            $bulanKey = $createdDate->format('Y-m');
            $hariKey = (int) $createdDate->dayOfWeekIso;

            $isTepatWaktu = 0;
            $durasi = null;

            if ($data->tanggal_selesai) {
                $finishedDate = Carbon::parse($data->tanggal_selesai);
                $durasi = (int) abs($createdDate->copy()->startOfDay()->diffInDays($finishedDate->copy()->startOfDay()));
                $durasiList[] = $durasi;

                if ($createdDate->format('Y-m-d') === $finishedDate->format('Y-m-d')) {
                    $dataTepatWaktu++;
                    $isTepatWaktu = 1;
                } else {
                    $dataTidakTepatWaktu++;
                    $terlambatSelesai++;
                }
            } else {
                $dataTidakTepatWaktu++;
                $belumSelesai++;
            }

            $dailyValues[$dateKey][] = $isTepatWaktu * 100;

            $bulanStat[$bulanKey] ??= ['total' => 0, 'tepat' => 0, 'terlambat' => 0, 'belum' => 0, 'durasi' => []];
            $bulanStat[$bulanKey]['total']++;
            if ($isTepatWaktu) {
                $bulanStat[$bulanKey]['tepat']++;
            } elseif ($durasi === null) {
                $bulanStat[$bulanKey]['belum']++;
            } else {
                $bulanStat[$bulanKey]['terlambat']++;
            }
            if ($durasi !== null) {
                $bulanStat[$bulanKey]['durasi'][] = $durasi;
            }

            $hariStat[$hariKey] ??= ['total' => 0, 'tepat' => 0];
            $hariStat[$hariKey]['total']++;
            if ($isTepatWaktu) {
                $hariStat[$hariKey]['tepat']++;
            }

            $kelompok = match (true) {
                $durasi === null => 'belum',
                $durasi === 0 => 'sama_hari',
                $durasi === 1 => '1_hari',
                $durasi <= 3 => '2_3_hari',
                $durasi <= 7 => '4_7_hari',
                default => 'lebih_7_hari',
            };
            $distribusi[$kelompok]++;

            if (!$isTepatWaktu) {
                $umur = $durasi ?? (int) abs($createdDate->copy()->startOfDay()->diffInDays(now()->startOfDay()));
                $daftarMasalah[] = [
                    'id' => $data->id,
                    'masuk' => $createdDate->format('Y-m-d'),
                    'selesai' => $data->tanggal_selesai ? Carbon::parse($data->tanggal_selesai)->format('Y-m-d') : null,
                    'umur' => $umur,
                    'status' => $durasi === null ? 'belum' : 'terlambat',
                ];
            }
        }

        $progress = round(($dataTepatWaktu / $totalData) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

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
            $monthlyProgress[$monthKey][] = $avg >= 100 ? 100 : 0;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $avg >= 100 ? 100 : 0;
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
        ksort($bulanStat);

        $rataDurasi = count($durasiList) ? round(array_sum($durasiList) / count($durasiList), 1) : 0;
        $tercepat = count($durasiList) ? min($durasiList) : 0;
        $terlama = count($durasiList) ? max($durasiList) : 0;
        $tercapai = $progress >= $nilaiTarget;

        $kurangTepat = 0;
        if (!$tercapai && $nilaiTarget < 100) {
            $kurangTepat = max(0, (int) ceil((($nilaiTarget / 100) * $totalData - $dataTepatWaktu) / (1 - $nilaiTarget / 100)));
        }

        $perBulan = [];
        foreach ($bulanStat as $bk => $v) {
            $perBulan[] = [
                'bulan' => $bk,
                'total' => $v['total'],
                'tepat' => $v['tepat'],
                'terlambat' => $v['terlambat'],
                'belum' => $v['belum'],
                'rata_durasi' => count($v['durasi']) ? round(array_sum($v['durasi']) / count($v['durasi']), 1) : 0,
            ];
        }

        $perHari = [];
        for ($no = 1; $no <= 7; $no++) {
            $v = $hariStat[$no] ?? ['total' => 0, 'tepat' => 0];
            $perHari[] = ['hari' => $no, 'total' => $v['total'], 'tepat' => $v['tepat']];
        }

        usort($daftarMasalah, fn($a, $b) => $b['umur'] <=> $a['umur']);

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $dataTepatWaktu, 'below' => $dataTidakTepatWaktu],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'komplain',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'total' => $totalData,
                    'tepat' => $dataTepatWaktu,
                    'terlambat' => $terlambatSelesai,
                    'belum' => $belumSelesai,
                    'rata_durasi' => $rataDurasi,
                    'tercepat' => $tercepat,
                    'terlama' => $terlama,
                    'kurang_tepat' => $kurangTepat,
                    'per_bulan' => $perBulan,
                    'per_hari' => $perHari,
                    'distribusi' => $distribusi,
                    'masalah' => array_slice($daftarMasalah, 0, 30),
                    'total_masalah' => count($daftarMasalah),
                ],
            ],
        ];
    }

    public function calculateReportPersiapanKelas($item, $personId)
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

        $totalRkm = RKM::where('status', '0')->whereYear('tanggal_awal', $tahun)->count();

        if ($totalRkm === 0) {
            return 0;
        }

        $totalTuntas = ChecklistKeperluan::whereHas('rkm', function ($query) use ($tahun) {
                $query->whereYear('tanggal_awal', $tahun);
            })
            ->whereNotNull('tanggal_keperluan')
            ->where('materi', '1')
            ->where('kelas', '1')
            ->where('cb', '1')
            ->where('maksi', '1')
            ->where('keperluan_kelas', '1')
            ->whereHas('subChecklistKeperluans', function ($subQuery) {
                $subQuery->where('materi_module', '1')
                    ->where('materi_elearning', '1')
                    ->where('cb_instruktur', '1')
                    ->where('cb_peserta', '1')
                    ->where('maksi_instruktur', '1')
                    ->where('maksi_peserta', '1')
                    ->where('kelas_ac', '1')
                    ->where('kelas_jam', '1')
                    ->where('kelas_buku', '1')
                    ->where('kelas_pulpen', '1')
                    ->where('kelas_permen', '1')
                    ->where('kelas_camilan', '1')
                    ->where('kelas_minuman', '1')
                    ->where('kelas_lampu', '1')
                    ->where('kelas_kondisi_kebersihan', '1');
            })
            ->count();

        return round(($totalTuntas / $totalRkm) * 100, 1);
    }

    public function calculateReportPersiapanKelasDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $detail = $details->first();

        $nilaiTarget = (float) optional($detail)->nilai_target;
        $tahun = (int) (optional($detail)->detail_jangka ?? now()->year);

        if ($details->isEmpty() || $nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $totalRkm = RKM::where('status', '0')->whereYear('tanggal_awal', $tahun)->count();

        $checklistItems = ChecklistKeperluan::whereHas('rkm', function ($query) use ($tahun) {
                $query->whereYear('tanggal_awal', $tahun);
            })
            ->whereNotNull('tanggal_keperluan')
            ->where('materi', 1)
            ->where('kelas', 1)
            ->where('cb', 1)
            ->where('maksi', 1)
            ->where('keperluan_kelas', 1)
            ->whereHas('subChecklistKeperluans', function ($subQuery) {
                $subQuery->where('materi_module', 1)
                    ->where('materi_elearning', 1)
                    ->where('cb_instruktur', 1)
                    ->where('cb_peserta', 1)
                    ->where('maksi_instruktur', 1)
                    ->where('maksi_peserta', 1)
                    ->where('kelas_ac', 1)
                    ->where('kelas_jam', 1)
                    ->where('kelas_buku', 1)
                    ->where('kelas_pulpen', 1)
                    ->where('kelas_permen', 1)
                    ->where('kelas_camilan', 1)
                    ->where('kelas_minuman', 1)
                    ->where('kelas_lampu', 1)
                    ->where('kelas_kondisi_kebersihan', 1);
            })
            ->select('tanggal_keperluan', 'created_at')
            ->get();

        $totalTuntas = $checklistItems->count();
        $progress = $totalRkm > 0 ? round(($totalTuntas / $totalRkm) * 100, 1) : 0;

        $dailyBreakdownPerMonth = [];
        $monthlyTotals = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        $monthlyTarget = $nilaiTarget / 12;
        $dailyTarget = $nilaiTarget / 365;

        foreach ($checklistItems as $row) {
            $date = Carbon::parse($row->tanggal_keperluan ?? $row->created_at ?? now());
            $dateKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');

            if (!isset($dailyBreakdownPerMonth[$monthKey])) {
                $dailyBreakdownPerMonth[$monthKey] = [];
                $dailyProgressPerMonth[$monthKey] = [];
            }

            if (!isset($dailyBreakdownPerMonth[$monthKey][$dateKey])) {
                $dailyBreakdownPerMonth[$monthKey][$dateKey] = 0;
                $dailyProgressPerMonth[$monthKey][$dateKey] = 0;
            }

            $dailyBreakdownPerMonth[$monthKey][$dateKey] += 1;
            $dailyProgressPerMonth[$monthKey][$dateKey] = $dailyTarget > 0
                ? round(($dailyBreakdownPerMonth[$monthKey][$dateKey] / $dailyTarget) * 100, 1)
                : 100;

            if (!isset($monthlyTotals[$monthKey])) {
                $monthlyTotals[$monthKey] = 0;
                $monthlyProgress[$monthKey] = 0;
            }

            $monthlyTotals[$monthKey] += 1;
            $monthlyProgress[$monthKey] = $monthlyTarget > 0
                ? round(($monthlyTotals[$monthKey] / $monthlyTarget) * 100, 1)
                : 100;
        }

        ksort($monthlyTotals);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $komponenUtama = ['materi', 'kelas', 'cb', 'maksi', 'keperluan_kelas'];
        $komponenSub = [
            'materi_module', 'materi_elearning', 'cb_instruktur', 'cb_peserta',
            'maksi_instruktur', 'maksi_peserta', 'kelas_ac', 'kelas_jam', 'kelas_buku',
            'kelas_pulpen', 'kelas_permen', 'kelas_camilan', 'kelas_minuman', 'kelas_lampu',
            'kelas_kondisi_kebersihan',
        ];

        $semuaChecklist = ChecklistKeperluan::with(['rkm', 'subChecklistKeperluans'])
            ->whereHas('rkm', function ($query) use ($tahun) {
                $query->whereYear('tanggal_awal', $tahun);
            })
            ->get();

        $rkmList = RKM::where('status', '0')->whereYear('tanggal_awal', $tahun)->get();

        $totalChecklist = $semuaChecklist->count();
        $statUtama = array_fill_keys($komponenUtama, 0);
        $statSub = array_fill_keys($komponenSub, 0);
        $statTanggal = 0;
        $cekPerRkm = [];

        foreach ($semuaChecklist as $cl) {
            $kurangList = [];

            if (is_null($cl->tanggal_keperluan)) {
                $kurangList[] = 'tanggal_keperluan';
            } else {
                $statTanggal++;
            }

            foreach ($komponenUtama as $key) {
                if ((int) $cl->{$key} === 1) {
                    $statUtama[$key]++;
                } else {
                    $kurangList[] = $key;
                }
            }

            $subs = \Illuminate\Support\Collection::wrap($cl->subChecklistKeperluans);
            $subTerbaik = $subs->first();
            $subLengkap = false;
            foreach ($subs as $sub) {
                $semuaOk = true;
                foreach ($komponenSub as $key) {
                    if ((int) $sub->{$key} !== 1) { $semuaOk = false; break; }
                }
                if ($semuaOk) { $subLengkap = true; $subTerbaik = $sub; break; }
            }

            foreach ($komponenSub as $key) {
                if ($subTerbaik && (int) $subTerbaik->{$key} === 1) {
                    $statSub[$key]++;
                } else {
                    $kurangList[] = $key;
                }
            }

            $tuntasCl = empty($kurangList) || (!$subTerbaik ? false : ($subLengkap && count(array_diff($kurangList, [])) === 0));
            $rkmKey = $cl->rkm?->getKey();
            if ($rkmKey !== null) {
                if (!isset($cekPerRkm[$rkmKey]) || (!$cekPerRkm[$rkmKey]['tuntas'] && ($tuntasCl || count($kurangList) < count($cekPerRkm[$rkmKey]['kurang'])))) {
                    $cekPerRkm[$rkmKey] = ['tuntas' => $tuntasCl, 'kurang' => $kurangList];
                }
            }
        }

        $bulanStat = [];
        $daftarBelum = [];

        foreach ($rkmList->sortBy('tanggal_awal') as $rkmRow) {
            $tglAwal = Carbon::parse($rkmRow->tanggal_awal);
            $bk = $tglAwal->format('Y-m');
            $bulanStat[$bk] ??= ['total' => 0, 'tuntas' => 0, 'tanpa' => 0];
            $bulanStat[$bk]['total']++;

            $cek = $cekPerRkm[$rkmRow->getKey()] ?? null;

            if ($cek && $cek['tuntas']) {
                $bulanStat[$bk]['tuntas']++;
                continue;
            }

            if (!$cek) {
                $bulanStat[$bk]['tanpa']++;
                $daftarBelum[] = ['tanggal' => $tglAwal->format('Y-m-d'), 'tanpa_checklist' => true, 'kurang' => []];
            } else {
                $daftarBelum[] = ['tanggal' => $tglAwal->format('Y-m-d'), 'tanpa_checklist' => false, 'kurang' => $cek['kurang']];
            }
        }
        ksort($bulanStat);

        $perBulan = [];
        foreach ($bulanStat as $bk => $v) {
            $perBulan[] = ['bulan' => $bk, 'total' => $v['total'], 'tuntas' => $v['tuntas'], 'tanpa' => $v['tanpa']];
        }

        $utama = [];
        foreach ($komponenUtama as $key) {
            $utama[] = ['key' => $key, 'ok' => $statUtama[$key]];
        }
        $utama[] = ['key' => 'tanggal_keperluan', 'ok' => $statTanggal];

        $sub = [];
        foreach ($komponenSub as $key) {
            $sub[] = ['key' => $key, 'ok' => $statSub[$key]];
        }

        return [
            'progress' => min(100, round($progress, 1)),
            'gap' => $gap,
            'pie_chart' => [
                'above' => $totalTuntas,
                'below' => max(0, $totalRkm - $totalTuntas),
            ],
            'monthly_data' => $monthlyTotals,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'persiapan_kelas',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'total_kelas' => $totalRkm,
                    'tuntas' => $totalTuntas,
                    'total_checklist' => $totalChecklist,
                    'per_bulan' => $perBulan,
                    'utama' => $utama,
                    'sub' => $sub,
                    'belum_list' => array_slice($daftarBelum, 0, 50),
                    'total_belum_list' => count($daftarBelum),
                ],
            ],
        ];
    }
}