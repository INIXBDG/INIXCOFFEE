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

        $feedbacks = Nilaifeedback::select('F2', 'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7')
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($feedbacks->isEmpty()) {
            return 0;
        }

        $totalResponden = 0;
        $respondenPuas = 0;

        foreach ($feedbacks as $fb) {
            $ratings = [];
            foreach (['F2','P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'] as $kolom) {
                $val = $fb->{$kolom};
                if (!is_null($val) && $val !== '' && is_numeric($val)) {
                    $ratings[] = (float) $val;
                }
            }

            $avg = !empty($ratings) ? (array_sum($ratings) / count($ratings)) : 0.0;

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

        $codesF = ['F2'];
        $codesP = ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7'];
        $codes  = array_merge($codesF, $codesP);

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
                'kategori'   => $q?->kategori_feedback ?: ($prefix === 'F' ? 'Fasilitas' : 'Pelayanan'),
                'pertanyaan' => $q?->pertanyaan ?: 'Pertanyaan ' . ($index + 1),
            ];
        }

        $feedbacks = Nilaifeedback::select(
                'id',
                'id_rkm',
                'email',
                'TextP',
                'TextF',
                'F2',
                'P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'P7',
                'created_at'
            )
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        if ($feedbacks->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $rkmIds = $feedbacks->pluck('id_rkm')
            ->filter(fn($id) => !is_null($id) && $id !== '')
            ->unique()
            ->values();

        $rkmMap = $rkmIds->isNotEmpty()
            ? RKM::with(['materi', 'perusahaan'])
                ->whereIn('id', $rkmIds)
                ->get(['id', 'materi_key', 'perusahaan_key', 'tanggal_awal', 'tanggal_akhir', 'status'])
                ->keyBy('id')
            : collect();

        $totalResponden = 0;
        $respondenPuas  = 0;

        $monthlyData = $monthlyProgress = [];
        $dailyAvgBucket = $dailyPctBucket = [];

        $rows           = [];
        $komentarRows   = [];
        $monthlySummary = [];
        $rkmAgg         = [];
        $buckets = ['< 2.0' => 0, '2.0 - 2.49' => 0, '2.5 - 2.99' => 0, '3.0 - 3.49' => 0, '3.5 - 3.99' => 0, '4.0' => 0];

        $sumAvg = 0.0;
        $minAvg = PHP_FLOAT_MAX;
        $maxAvg = 0.0;

        $qStat = [];
        foreach ($codes as $c) {
            $qStat[$c] = [
                'sum' => 0.0, 'n' => 0, 'kosong' => 0, 'min' => PHP_FLOAT_MAX, 'max' => 0.0, 'high' => 0,
                'dist' => [1 => 0, 2 => 0, 3 => 0, 4 => 0],
            ];
        }

        $dimF = ['sum' => 0.0, 'n' => 0, 'high' => 0];
        $dimP = ['sum' => 0.0, 'n' => 0, 'high' => 0];
        $kuadran = [
            'puas_keduanya'         => 0,
            'hanya_fasilitas_puas'  => 0,
            'hanya_pelayanan_puas'  => 0,
            'belum_puas_keduanya'   => 0,
        ];

        $komentarSummary = [
            'total_dengan_komentar' => 0,
            'dengan_text_f'         => 0,
            'dengan_text_p'         => 0,
            'dengan_keduanya'       => 0,
            'komentar_puas'         => 0,
            'komentar_belum_puas'   => 0,
        ];

        $cekCount = [
            'semua_kosong'    => 0,
            'sebagian_kosong' => 0,
            'luar_skala'      => 0,
            'tanpa_rkm'       => 0,
            'tanpa_email'     => 0,
            'tanpa_komentar'  => 0,
        ];

        foreach ($feedbacks as $fb) {
            $scores = [];
            $values = [];
            $fValues = [];
            $pValues = [];
            $filledCount = 0;
            $hasOutOfScale = false;

            foreach ($codes as $c) {
                $raw = $fb->{$c};
                $isFilled = $raw !== null && $raw !== '' && is_numeric($raw);
                $v = $isFilled ? (float) $raw : null;

                $scores[] = $v;
                $values[] = $v ?? 0.0;

                if ($isFilled) {
                    $filledCount++;
                    if ($v < 1 || $v > 4) {
                        $hasOutOfScale = true;
                    }
                    $s = &$qStat[$c];
                    $s['sum'] += $v;
                    $s['n']++;
                    $s['min'] = min($s['min'], $v);
                    $s['max'] = max($s['max'], $v);
                    if ($v >= $threshold) $s['high']++;
                    $r = (int) round($v);
                    if ($r >= 1 && $r <= 4) $s['dist'][$r]++;
                    unset($s);

                    if (str_starts_with($c, 'F')) {
                        $fValues[] = $v;
                        $dimF['sum'] += $v;
                        $dimF['n']++;
                        if ($v >= $threshold) $dimF['high']++;
                    } else {
                        $pValues[] = $v;
                        $dimP['sum'] += $v;
                        $dimP['n']++;
                        if ($v >= $threshold) $dimP['high']++;
                    }
                } else {
                    $qStat[$c]['kosong']++;
                }
            }

            if ($filledCount === 0) {
                $cekCount['semua_kosong']++;
            } elseif ($filledCount < count($codes)) {
                $cekCount['sebagian_kosong']++;
            }
            if ($hasOutOfScale) {
                $cekCount['luar_skala']++;
            }
            if (is_null($fb->id_rkm) || $fb->id_rkm === '') {
                $cekCount['tanpa_rkm']++;
            }
            if (is_null($fb->email) || trim((string) $fb->email) === '') {
                $cekCount['tanpa_email']++;
            }

            $avg    = $filledCount > 0 ? (array_sum($values) / $filledCount) : 0.0;
            $avgF   = count($fValues) > 0 ? round(array_sum($fValues) / count($fValues), 1) : 0.0;
            $avgP   = count($pValues) > 0 ? round(array_sum($pValues) / count($pValues), 1) : 0.0;
            $isPuas = $avg >= $threshold;
            $pct    = $isPuas ? 100 : 0;

            $fOk = $avgF >= $threshold;
            $pOk = $avgP >= $threshold;
            if ($fOk && $pOk) {
                $kuadran['puas_keduanya']++;
            } elseif ($fOk) {
                $kuadran['hanya_fasilitas_puas']++;
            } elseif ($pOk) {
                $kuadran['hanya_pelayanan_puas']++;
            } else {
                $kuadran['belum_puas_keduanya']++;
            }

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

            $monthlySummary[$monthKey] ??= [
                'total' => 0, 'puas' => 0, 'tidak' => 0, 'sum' => 0.0,
                'sum_f' => 0.0, 'n_f' => 0, 'sum_p' => 0.0, 'n_p' => 0, 'komentar' => 0,
            ];
            $monthlySummary[$monthKey]['total']++;
            $monthlySummary[$monthKey]['sum'] += $avg;
            $monthlySummary[$monthKey][$isPuas ? 'puas' : 'tidak']++;
            if (count($fValues) > 0) {
                $monthlySummary[$monthKey]['sum_f'] += array_sum($fValues);
                $monthlySummary[$monthKey]['n_f'] += count($fValues);
            }
            if (count($pValues) > 0) {
                $monthlySummary[$monthKey]['sum_p'] += array_sum($pValues);
                $monthlySummary[$monthKey]['n_p'] += count($pValues);
            }

            $textF = trim((string) ($fb->TextF ?? ''));
            $textP = trim((string) ($fb->TextP ?? ''));
            $hasTextF = $textF !== '';
            $hasTextP = $textP !== '';

            $hasRkmId = !is_null($fb->id_rkm) && $fb->id_rkm !== '';
            $rkmModel = $hasRkmId ? $rkmMap->get($fb->id_rkm) : null;
            $namaMateri = $rkmModel?->materi?->nama_materi ?? (!$hasRkmId ? 'Tanpa Materi' : 'Materi tidak diketahui');
            $namaPerusahaan = $rkmModel?->perusahaan?->nama_perusahaan ?? '-';
            $tglAwalRkm = $rkmModel && $rkmModel->tanggal_awal ? Carbon::parse($rkmModel->tanggal_awal)->format('Y-m-d') : null;
            $tglAkhirRkm = $rkmModel && $rkmModel->tanggal_akhir ? Carbon::parse($rkmModel->tanggal_akhir)->format('Y-m-d') : null;
            $rkmKey = (!$hasRkmId && !$tglAwalRkm) ? 'tanpa_rkm' : ($namaMateri.'|'.($tglAwalRkm ?? '-'));

            if ($hasTextF || $hasTextP) {
                $monthlySummary[$monthKey]['komentar']++;
                $komentarSummary['total_dengan_komentar']++;
                if ($hasTextF) $komentarSummary['dengan_text_f']++;
                if ($hasTextP) $komentarSummary['dengan_text_p']++;
                if ($hasTextF && $hasTextP) $komentarSummary['dengan_keduanya']++;
                $komentarSummary[$isPuas ? 'komentar_puas' : 'komentar_belum_puas']++;

                $komentarRows[] = [
                    'id'            => $fb->id,
                    'id_rkm'        => $fb->id_rkm,
                    'nama_materi'   => $namaMateri,
                    'perusahaan'    => $namaPerusahaan,
                    'tanggal_awal'  => $tglAwalRkm,
                    'tanggal_akhir' => $tglAkhirRkm,
                    'email'         => $fb->email,
                    'tanggal'       => $date->format('Y-m-d H:i'),
                    'bulan'         => $monthKey,
                    'avg'           => round($avg, 1),
                    'avg_f'         => $avgF,
                    'avg_p'         => $avgP,
                    'puas'          => $isPuas,
                    'text_f'        => $hasTextF ? $textF : null,
                    'text_p'        => $hasTextP ? $textP : null,
                ];
            } else {
                $cekCount['tanpa_komentar']++;
            }

            $komentar = trim(implode(' | ', array_filter([
                $hasTextF ? 'Fasilitas: ' . $textF : null,
                $hasTextP ? 'Pelayanan: ' . $textP : null,
            ])));

            if (!isset($rkmAgg[$rkmKey])) {
                $rkmAgg[$rkmKey] = [
                    'id_rkm'          => $rkmKey === 'tanpa_rkm' ? null : $fb->id_rkm,
                    'nama_materi'     => $namaMateri,
                    'perusahaan'      => $namaPerusahaan,
                    'tanggal_awal'    => $tglAwalRkm,
                    'tanggal_akhir'   => $tglAkhirRkm,
                    'total'           => 0,
                    'puas'            => 0,
                    'tidak'           => 0,
                    'sum'             => 0.0,
                    'sum_f'           => 0.0,
                    'n_f'             => 0,
                    'sum_p'           => 0.0,
                    'n_p'             => 0,
                    'jumlah_komentar' => 0,
                ];
            } elseif ($namaPerusahaan !== '-' && !str_contains($rkmAgg[$rkmKey]['perusahaan'], $namaPerusahaan)) {
                $rkmAgg[$rkmKey]['perusahaan'] = $rkmAgg[$rkmKey]['perusahaan'] === '-'
                    ? $namaPerusahaan
                    : $rkmAgg[$rkmKey]['perusahaan'].' | '.$namaPerusahaan;
            }
            $rkmAgg[$rkmKey]['total']++;
            $rkmAgg[$rkmKey][$isPuas ? 'puas' : 'tidak']++;
            $rkmAgg[$rkmKey]['sum'] += $avg;
            if (count($fValues) > 0) {
                $rkmAgg[$rkmKey]['sum_f'] += array_sum($fValues);
                $rkmAgg[$rkmKey]['n_f'] += count($fValues);
            }
            if (count($pValues) > 0) {
                $rkmAgg[$rkmKey]['sum_p'] += array_sum($pValues);
                $rkmAgg[$rkmKey]['n_p'] += count($pValues);
            }
            if ($hasTextF || $hasTextP) {
                $rkmAgg[$rkmKey]['jumlah_komentar']++;
            }

            $rows[] = [
                'id'            => $fb->id,
                'id_rkm'        => $fb->id_rkm,
                'nama_materi'   => $namaMateri,
                'perusahaan'    => $namaPerusahaan,
                'tanggal_awal'  => $tglAwalRkm,
                'tanggal_akhir' => $tglAkhirRkm,
                'email'         => $fb->email,
                'tanggal'       => $date->format('Y-m-d H:i'),
                'bulan'         => $monthKey,
                'scores'        => $scores,
                'avg'           => round($avg, 1),
                'avg_f'         => $avgF,
                'avg_p'         => $avgP,
                'jumlah_kosong' => count($codes) - $filledCount,
                'puas'          => $isPuas,
                'komentar'      => $komentar,
                'komentar_f'    => $hasTextF ? $textF : null,
                'komentar_p'    => $hasTextP ? $textP : null,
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
        $sumBulanTotal = 0;
        $sumBulanPuas  = 0;
        foreach ($monthlySummary as $m => $v) {
            $sumBulanTotal += $v['total'];
            $sumBulanPuas  += $v['puas'];
            $monthlyRows[] = [
                'bulan'    => $m,
                'total'    => $v['total'],
                'puas'     => $v['puas'],
                'tidak'    => $v['tidak'],
                'avg'      => round($v['sum'] / $v['total'], 1),
                'avg_f'    => $v['n_f'] > 0 ? round($v['sum_f'] / $v['n_f'], 1) : 0,
                'avg_p'    => $v['n_p'] > 0 ? round($v['sum_p'] / $v['n_p'], 1) : 0,
                'pct'      => round(($v['puas'] / $v['total']) * 100, 1),
                'komentar' => $v['komentar'],
            ];
        }

        $rkmSummary = [];
        $sumRkmTotal = 0;
        foreach ($rkmAgg as $v) {
            $sumRkmTotal += $v['total'];
            $rkmSummary[] = [
                'id_rkm'          => $v['id_rkm'],
                'nama_materi'     => $v['nama_materi'],
                'perusahaan'      => $v['perusahaan'],
                'tanggal_awal'    => $v['tanggal_awal'],
                'tanggal_akhir'   => $v['tanggal_akhir'],
                'total'           => $v['total'],
                'puas'            => $v['puas'],
                'tidak'           => $v['tidak'],
                'pct'             => $v['total'] > 0 ? round(($v['puas'] / $v['total']) * 100, 1) : 0,
                'avg'             => $v['total'] > 0 ? round($v['sum'] / $v['total'], 1) : 0,
                'avg_f'           => $v['n_f'] > 0 ? round($v['sum_f'] / $v['n_f'], 1) : 0,
                'avg_p'           => $v['n_p'] > 0 ? round($v['sum_p'] / $v['n_p'], 1) : 0,
                'jumlah_komentar' => $v['jumlah_komentar'],
            ];
        }
        usort($rkmSummary, fn($a, $b) => $a['avg'] <=> $b['avg'] ?: $b['total'] <=> $a['total']);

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
                'avg'        => round($avg, 1),
                'min'        => $n > 0 ? $s['min'] : 0,
                'max'        => $n > 0 ? $s['max'] : 0,
                'n'          => $n,
                'kosong'     => $s['kosong'],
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
                'avg'               => $v['n'] > 0 ? round($v['sum'] / $v['n'], 1) : 0,
            ];
        }

        $avgDimF = $dimF['n'] > 0 ? round($dimF['sum'] / $dimF['n'], 1) : 0;
        $avgDimP = $dimP['n'] > 0 ? round($dimP['sum'] / $dimP['n'], 1) : 0;

        $dimensiSummary = [
            'fasilitas' => [
                'avg'        => $avgDimF,
                'n'          => $dimF['n'],
                'pct_tinggi' => $dimF['n'] > 0 ? round(($dimF['high'] / $dimF['n']) * 100, 1) : 0,
            ],
            'pelayanan' => [
                'avg'        => $avgDimP,
                'n'          => $dimP['n'],
                'pct_tinggi' => $dimP['n'] > 0 ? round(($dimP['high'] / $dimP['n']) * 100, 1) : 0,
            ],
            'selisih_f_p' => round($avgDimF - $avgDimP, 1),
            'kuadran'     => $kuadran,
        ];

        $totalDb = Nilaifeedback::has('rkm')->whereBetween('created_at', [$start, $end])->count();
        $feedbackKontrol = [
            ['kunci' => 'total_db', 'a' => $totalResponden, 'b' => $totalDb],
            ['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => $sumBulanTotal],
            ['kunci' => 'total_rkm', 'a' => $totalResponden, 'b' => $sumRkmTotal],
            ['kunci' => 'puas_bulan', 'a' => $respondenPuas, 'b' => $sumBulanPuas],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalResponden > 0 ? round(($respondenPuas / $totalResponden) * 100, 1) : 0],
        ];

        $feedbackCek = [
            ['kunci' => 'semua_kosong', 'jumlah' => $cekCount['semua_kosong']],
            ['kunci' => 'sebagian_kosong', 'jumlah' => $cekCount['sebagian_kosong']],
            ['kunci' => 'luar_skala', 'jumlah' => $cekCount['luar_skala']],
            ['kunci' => 'tanpa_rkm', 'jumlah' => $cekCount['tanpa_rkm']],
            ['kunci' => 'tanpa_email', 'jumlah' => $cekCount['tanpa_email']],
            ['kunci' => 'tanpa_komentar', 'jumlah' => $cekCount['tanpa_komentar']],
        ];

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
                'avg_overall' => round($sumAvg / $totalResponden, 1),
                'min_avg'     => round($minAvg, 1),
                'max_avg'     => round($maxAvg, 1),
                'skala_maks'  => 4,
            ],
            'question_codes'      => $codes,
            'question_averages'   => $questionAverages,
            'kategori_summary'    => $kategoriSummary,
            'dimensi_summary'     => $dimensiSummary,
            'rating_distribution' => $buckets,
            'monthly_summary'     => $monthlyRows,
            'rkm_summary'         => $rkmSummary,
            'komentar_summary'    => $komentarSummary,
            'komentar_rows'       => $komentarRows,
            'feedback_rows'       => $rows,
            'feedback_kontrol'    => $feedbackKontrol,
            'feedback_cek'        => $feedbackCek,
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
        $persentase = $nilaiTarget > 0 ? round(($progress / $nilaiTarget) * 100, 1) : 0;
        $kurang = max(0, $nilaiTarget - $progress);
        $ekstensi = $adaDokumen ? strtolower(pathinfo((string) $detail->manual_document, PATHINFO_EXTENSION)) : null;
        $statusKelengkapan = ($adaNilai && $adaDokumen) ? 'lengkap' : (($adaNilai || $adaDokumen) ? 'parsial' : 'kosong');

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
                    'persentase' => $persentase,
                    'kurang' => $kurang,
                    'selisih' => $progress - $nilaiTarget,
                    'ada_nilai' => $adaNilai,
                    'ada_dokumen' => $adaDokumen,
                    'nama_dokumen' => $adaDokumen ? basename((string) $detail->manual_document) : null,
                    'ekstensi_dokumen' => $ekstensi,
                    'status_kelengkapan' => $statusKelengkapan,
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
        $jamStat = [];
        $daftarMasalah = [];
        $semuaList = [];
        $selesaiSebelumMasuk = 0;
        $lebihTujuhHari = 0;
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
            $jamKey = (int) $createdDate->hour;

            $isTepatWaktu = 0;
            $durasi = null;

            if ($data->tanggal_selesai) {
                $finishedDate = Carbon::parse($data->tanggal_selesai);
                if ($finishedDate->lt($createdDate)) {
                    $selesaiSebelumMasuk++;
                }
                $durasi = (int) abs($createdDate->copy()->startOfDay()->diffInDays($finishedDate->copy()->startOfDay()));
                $durasiList[] = $durasi;
                if ($durasi > 7) {
                    $lebihTujuhHari++;
                }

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

            $hariStat[$hariKey] ??= ['total' => 0, 'tepat' => 0, 'terlambat' => 0, 'belum' => 0];
            $hariStat[$hariKey]['total']++;
            if ($isTepatWaktu) {
                $hariStat[$hariKey]['tepat']++;
            } elseif ($durasi === null) {
                $hariStat[$hariKey]['belum']++;
            } else {
                $hariStat[$hariKey]['terlambat']++;
            }

            $jamStat[$jamKey] ??= ['total' => 0, 'tepat' => 0, 'terlambat' => 0, 'belum' => 0];
            $jamStat[$jamKey]['total']++;
            if ($isTepatWaktu) {
                $jamStat[$jamKey]['tepat']++;
            } elseif ($durasi === null) {
                $jamStat[$jamKey]['belum']++;
            } else {
                $jamStat[$jamKey]['terlambat']++;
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

            $umur = $durasi ?? (int) abs($createdDate->copy()->startOfDay()->diffInDays(now()->startOfDay()));
            $statusItem = $isTepatWaktu ? 'tepat' : ($durasi === null ? 'belum' : 'terlambat');
            $selesaiStr = $data->tanggal_selesai ? Carbon::parse($data->tanggal_selesai)->format('Y-m-d') : null;
            $jamSelesaiStr = $data->tanggal_selesai ? Carbon::parse($data->tanggal_selesai)->format('H:i') : null;

            $semuaList[] = [
                'id' => $data->id,
                'masuk' => $dateKey,
                'jam_masuk' => $createdDate->format('H:i'),
                'selesai' => $selesaiStr,
                'jam_selesai' => $jamSelesaiStr,
                'bulan' => $bulanKey,
                'hari' => $hariKey,
                'durasi' => $durasi,
                'umur' => $umur,
                'status' => $statusItem,
            ];

            if (!$isTepatWaktu) {
                $daftarMasalah[] = [
                    'id' => $data->id,
                    'masuk' => $dateKey,
                    'jam_masuk' => $createdDate->format('H:i'),
                    'selesai' => $selesaiStr,
                    'bulan' => $bulanKey,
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
        $sumBulanTotal = 0;
        $sumBulanTepat = 0;
        foreach ($bulanStat as $bk => $v) {
            $sumBulanTotal += $v['total'];
            $sumBulanTepat += $v['tepat'];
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
        $sumHariTotal = 0;
        for ($no = 1; $no <= 7; $no++) {
            $v = $hariStat[$no] ?? ['total' => 0, 'tepat' => 0, 'terlambat' => 0, 'belum' => 0];
            $sumHariTotal += $v['total'];
            $perHari[] = [
                'hari' => $no,
                'total' => $v['total'],
                'tepat' => $v['tepat'],
                'terlambat' => $v['terlambat'],
                'belum' => $v['belum'],
            ];
        }

        $perJam = [];
        ksort($jamStat);
        foreach ($jamStat as $jam => $v) {
            $perJam[] = [
                'jam' => $jam,
                'total' => $v['total'],
                'tepat' => $v['tepat'],
                'terlambat' => $v['terlambat'],
                'belum' => $v['belum'],
            ];
        }

        usort($daftarMasalah, fn($a, $b) => $b['umur'] <=> $a['umur']);
        usort($semuaList, fn($a, $b) => strcmp($b['masuk'], $a['masuk']) ?: $b['id'] <=> $a['id']);

        $totalDb = KomplainPeserta::whereBetween('created_at', [$start, $end])->count();
        $tepatDb = KomplainPeserta::whereBetween('created_at', [$start, $end])
            ->whereNotNull('tanggal_selesai')
            ->whereRaw('DATE(created_at) = DATE(tanggal_selesai)')
            ->count();

        $kontrol = [
            ['kunci' => 'total_db', 'a' => $totalData, 'b' => $totalDb],
            ['kunci' => 'tepat_db', 'a' => $dataTepatWaktu, 'b' => $tepatDb],
            ['kunci' => 'total_bulan', 'a' => $totalData, 'b' => $sumBulanTotal],
            ['kunci' => 'tepat_bulan', 'a' => $dataTepatWaktu, 'b' => $sumBulanTepat],
            ['kunci' => 'total_hari', 'a' => $totalData, 'b' => $sumHariTotal],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalData > 0 ? round(($dataTepatWaktu / $totalData) * 100, 1) : 0],
        ];

        $cek = [
            ['kunci' => 'belum_selesai', 'jumlah' => $belumSelesai],
            ['kunci' => 'selesai_sebelum_masuk', 'jumlah' => $selesaiSebelumMasuk],
            ['kunci' => 'durasi_lebih_7_hari', 'jumlah' => $lebihTujuhHari],
        ];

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
                    'per_jam' => $perJam,
                    'distribusi' => $distribusi,
                    'masalah' => $daftarMasalah,
                    'semua_list' => $semuaList,
                    'total_masalah' => count($daftarMasalah),
                    'kontrol' => $kontrol,
                    'cek' => $cek,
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
        $totalItemChecklist = count($komponenUtama) + 1 + count($komponenSub);

        $semuaChecklist = ChecklistKeperluan::with(['rkm', 'subChecklistKeperluans'])
            ->whereHas('rkm', function ($query) use ($tahun) {
                $query->whereYear('tanggal_awal', $tahun);
            })
            ->get();

        $rkmList = RKM::with('materi')->where('status', '0')->whereYear('tanggal_awal', $tahun)->get();

        $totalChecklist = $semuaChecklist->count();
        $statUtama = array_fill_keys($komponenUtama, 0);
        $statSub = array_fill_keys($komponenSub, 0);
        $statTanggal = 0;
        $cekPerRkm = [];
        $checklistCountPerRkm = [];
        $checklistRkmNonAktif = 0;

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

            $tuntasCl = empty($kurangList) || (!$subTerbaik ? false : ($subLengkap && count($kurangList) === 0));
            $rkmKey = $cl->rkm?->getKey();
            if ($cl->rkm && (string) $cl->rkm->status !== '0') {
                $checklistRkmNonAktif++;
            }
            if ($rkmKey !== null) {
                $checklistCountPerRkm[$rkmKey] = ($checklistCountPerRkm[$rkmKey] ?? 0) + 1;
                if (!isset($cekPerRkm[$rkmKey]) || (!$cekPerRkm[$rkmKey]['tuntas'] && ($tuntasCl || count($kurangList) < count($cekPerRkm[$rkmKey]['kurang'])))) {
                    $cekPerRkm[$rkmKey] = [
                        'tuntas' => $tuntasCl,
                        'kurang' => $kurangList,
                        'tanggal_keperluan' => $cl->tanggal_keperluan ? Carbon::parse($cl->tanggal_keperluan)->format('Y-m-d') : null,
                    ];
                }
            }
        }

        $rkmChecklistGanda = count(array_filter($checklistCountPerRkm, fn($c) => $c > 1));

        $bulanStat = [];
        $daftarBelum = [];
        $semuaKelas = [];
        $tanpaChecklistCount = 0;

        foreach ($rkmList->sortBy('tanggal_awal') as $rkmRow) {
            $tglAwal = Carbon::parse($rkmRow->tanggal_awal);
            $bk = $tglAwal->format('Y-m');
            $bulanStat[$bk] ??= ['total' => 0, 'tuntas' => 0, 'belum' => 0, 'tanpa' => 0];
            $bulanStat[$bk]['total']++;

            $rkmId = $rkmRow->getKey();
            $namaMateri = $rkmRow->materi?->nama_materi ?? 'Materi tidak diketahui';
            $tglAkhir = $rkmRow->tanggal_akhir ? Carbon::parse($rkmRow->tanggal_akhir)->format('Y-m-d') : null;
            $cek = $cekPerRkm[$rkmId] ?? null;

            if ($cek && $cek['tuntas']) {
                $bulanStat[$bk]['tuntas']++;
                $semuaKelas[] = [
                    'rkm_id' => $rkmId,
                    'nama_materi' => $namaMateri,
                    'tanggal' => $tglAwal->format('Y-m-d'),
                    'tanggal_akhir' => $tglAkhir,
                    'bulan' => $bk,
                    'tanggal_keperluan' => $cek['tanggal_keperluan'],
                    'tuntas' => true,
                    'tanpa_checklist' => false,
                    'kurang' => [],
                    'jumlah_kurang' => 0,
                    'persen_kelengkapan' => 100.0,
                ];
                continue;
            }

            $bulanStat[$bk]['belum']++;
            if (!$cek) {
                $tanpaChecklistCount++;
                $bulanStat[$bk]['tanpa']++;
                $itemBelum = [
                    'rkm_id' => $rkmId,
                    'nama_materi' => $namaMateri,
                    'tanggal' => $tglAwal->format('Y-m-d'),
                    'tanggal_akhir' => $tglAkhir,
                    'bulan' => $bk,
                    'tanggal_keperluan' => null,
                    'tuntas' => false,
                    'tanpa_checklist' => true,
                    'kurang' => [],
                    'jumlah_kurang' => $totalItemChecklist,
                    'persen_kelengkapan' => 0.0,
                ];
                $daftarBelum[] = $itemBelum;
                $semuaKelas[] = $itemBelum;
            } else {
                $jmlKurang = count($cek['kurang']);
                $persenLengkap = round((($totalItemChecklist - $jmlKurang) / $totalItemChecklist) * 100, 1);
                $itemBelum = [
                    'rkm_id' => $rkmId,
                    'nama_materi' => $namaMateri,
                    'tanggal' => $tglAwal->format('Y-m-d'),
                    'tanggal_akhir' => $tglAkhir,
                    'bulan' => $bk,
                    'tanggal_keperluan' => $cek['tanggal_keperluan'],
                    'tuntas' => false,
                    'tanpa_checklist' => false,
                    'kurang' => $cek['kurang'],
                    'jumlah_kurang' => $jmlKurang,
                    'persen_kelengkapan' => $persenLengkap,
                ];
                $daftarBelum[] = $itemBelum;
                $semuaKelas[] = $itemBelum;
            }
        }
        ksort($bulanStat);

        $perBulan = [];
        $sumBulanTotal = 0;
        $sumBulanTuntas = 0;
        foreach ($bulanStat as $bk => $v) {
            $sumBulanTotal += $v['total'];
            $sumBulanTuntas += $v['tuntas'];
            $perBulan[] = [
                'bulan' => $bk,
                'total' => $v['total'],
                'tuntas' => $v['tuntas'],
                'belum' => $v['belum'],
                'tanpa' => $v['tanpa'],
            ];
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

        $tuntasRkmAktif = count(array_filter($semuaKelas, fn($k) => $k['tuntas']));
        $kontrol = [
            ['kunci' => 'total_kelas_db', 'a' => $totalRkm, 'b' => $sumBulanTotal],
            ['kunci' => 'tuntas_vs_rkm_aktif', 'a' => $totalTuntas, 'b' => $tuntasRkmAktif],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalRkm > 0 ? round(($totalTuntas / $totalRkm) * 100, 1) : 0],
        ];

        $cekList = [
            ['kunci' => 'tanpa_checklist', 'jumlah' => $tanpaChecklistCount],
            ['kunci' => 'checklist_belum_tuntas', 'jumlah' => max(0, count($daftarBelum) - $tanpaChecklistCount)],
            ['kunci' => 'tanpa_tanggal_keperluan', 'jumlah' => max(0, $totalChecklist - $statTanggal)],
            ['kunci' => 'rkm_checklist_ganda', 'jumlah' => $rkmChecklistGanda],
            ['kunci' => 'checklist_rkm_nonaktif', 'jumlah' => $checklistRkmNonAktif],
            ['kunci' => 'tuntas_melebihi_kelas', 'jumlah' => $totalTuntas > $totalRkm ? ($totalTuntas - $totalRkm) : 0],
        ];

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
                    'tuntas_rkm_aktif' => $tuntasRkmAktif,
                    'total_checklist' => $totalChecklist,
                    'per_bulan' => $perBulan,
                    'utama' => $utama,
                    'sub' => $sub,
                    'belum_list' => $daftarBelum,
                    'semua_kelas' => $semuaKelas,
                    'total_belum_list' => count($daftarBelum),
                    'kontrol' => $kontrol,
                    'cek' => $cekList,
                ],
            ],
        ];
    }
}