<?php

namespace App\Services\KPI\Jabatan;

use App\Models\IdeInovasi;
use App\Models\Nilaifeedback;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DivisiITSMKPIService
{
    use KPIDefaultResponseTrait;

    private function pakaiFeedbackTechnicalSupport(): bool
    {
        $jabatan = strtolower(trim((string) (auth()->user()?->jabatan ?? '')));

        return $jabatan === 'technical support';
    }

    public function calculateProgressKepuasanClientITSM($item, $personId)
    {
        if (!$this->pakaiFeedbackTechnicalSupport()) {
            return app(KoordinatorITSMKPIService::class)
                ->calculateMeningkatkanKepuasanDanLoyalitasPeserta($item, $personId);
        }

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

        $feedbacks = Nilaifeedback::select('F1', 'F2', 'F3', 'F4', 'F5', 'P1')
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
            foreach (['F1', 'F2', 'F3', 'F4', 'F5', 'P1'] as $kolom) {
                $val = $fb->{$kolom};
                if (!is_null($val) && $val !== '' && is_numeric($val)) {
                    $ratings[] = (float) $val;
                }
            }

            $avg = !empty($ratings) ? (array_sum($ratings) / count($ratings)) : 0.0;
            ++$totalResponden;

            if ($avg >= 3.0) {
                ++$respondenPuas;
            }
        }

        return $totalResponden > 0 ? round(($respondenPuas / $totalResponden) * 100, 1) : 0;
    }

    public function calculateProgressKepuasanClientITSMDetail($itemDetail, $personId = null)
    {
        if ($this->pakaiFeedbackTechnicalSupport()) {
            return $this->detailDariFeedback($itemDetail, $personId);
        }

        return app(KoordinatorITSMKPIService::class)
            ->calculateMeningkatkanKepuasanDanLoyalitasPesertaDetail($itemDetail, $personId);
    }

    private function detailDariFeedback($itemDetail, $personId = null)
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

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $feedbacks = Nilaifeedback::with(['rkm.materi', 'rkm.perusahaan'])
            ->select('id_rkm', 'F1', 'F2', 'F3', 'F4', 'F5', 'P1', 'created_at')
            ->has('rkm')
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'asc')
            ->get();

        if ($feedbacks->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $totalSemuaDb = Nilaifeedback::has('rkm')->count();
        $tanpaTanggalDb = Nilaifeedback::has('rkm')->whereNull('created_at')->count();

        $totalResponden = 0;
        $respondenPuas = 0;
        $totalAvgSum = 0.0;
        $monthlyData = [];
        $monthlyProgress = [];
        $dailyDataRaw = [];
        $dailyProgressRaw = [];

        $indikatorKeys = ['F1', 'F2', 'F3', 'F4', 'F5', 'P1'];
        $perIndikator = [];
        foreach ($indikatorKeys as $k) {
            $perIndikator[$k] = [
                'sum' => 0.0,
                'count' => 0,
                'puas' => 0,
                'kosong' => 0,
                'di_luar_skala' => 0,
                'distribusi' => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, 'kosong' => 0, 'lain' => 0],
            ];
        }

        $sebaran = [
            '< 2.0' => 0,
            '2.0 - 2.49' => 0,
            '2.5 - 2.99' => 0,
            '3.0 - 3.49' => 0,
            '3.5 - 3.99' => 0,
            '4.0' => 0,
        ];

        $perBulanStats = [];
        $kelasGrouped = [];

        $semuaKosongCount = 0;
        $sebagianKosongCount = 0;
        $nilaiDiLuarSkalaCount = 0;

        foreach ($feedbacks as $fb) {
            $rawVals = [
                'F1' => $fb->F1,
                'F2' => $fb->F2,
                'F3' => $fb->F3,
                'F4' => $fb->F4,
                'F5' => $fb->F5,
                'P1' => $fb->P1,
            ];

            $ratings = [];
            $kosongDiBaris = 0;
            $asingDiBaris = 0;

            foreach ($rawVals as $ik => $val) {
                if ($val === null || $val === '' || !is_numeric($val)) {
                    $kosongDiBaris++;
                    $perIndikator[$ik]['kosong']++;
                    $perIndikator[$ik]['distribusi']['kosong']++;
                    continue;
                }

                $num = (float) $val;
                $ratings[] = $num;
                $perIndikator[$ik]['sum'] += $num;
                $perIndikator[$ik]['count']++;
                if ($num >= 3.0) {
                    $perIndikator[$ik]['puas']++;
                }

                if (in_array((string) ((int) $num), ['1', '2', '3', '4'], true) && (float) ((int) $num) === $num) {
                    $perIndikator[$ik]['distribusi'][(string) ((int) $num)]++;
                } elseif ($num < 1 || $num > 4) {
                    $asingDiBaris++;
                    $perIndikator[$ik]['di_luar_skala']++;
                    $perIndikator[$ik]['distribusi']['lain']++;
                } else {
                    $perIndikator[$ik]['distribusi']['lain']++;
                }
            }

            $avg = !empty($ratings) ? (array_sum($ratings) / count($ratings)) : 0.0;
            $isPuas = $avg >= 3.0;

            ++$totalResponden;
            $totalAvgSum += $avg;

            if ($isPuas) {
                ++$respondenPuas;
            }

            if ($kosongDiBaris === 6) {
                $semuaKosongCount++;
            } elseif ($kosongDiBaris > 0) {
                $sebagianKosongCount++;
            }

            if ($asingDiBaris > 0) {
                $nilaiDiLuarSkalaCount++;
            }

            if ($avg < 2.0) {
                $sebaran['< 2.0']++;
            } elseif ($avg < 2.5) {
                $sebaran['2.0 - 2.49']++;
            } elseif ($avg < 3.0) {
                $sebaran['2.5 - 2.99']++;
            } elseif ($avg < 3.5) {
                $sebaran['3.0 - 3.49']++;
            } elseif ($avg < 4.0) {
                $sebaran['3.5 - 3.99']++;
            } else {
                $sebaran['4.0']++;
            }

            $date = Carbon::parse($fb->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $progressVal = $isPuas ? 100 : round(($avg / 4) * 100, 1);

            $monthlyData[$monthKey][] = $avg;
            $monthlyProgress[$monthKey][] = $progressVal;
            $dailyDataRaw[$monthKey][$dayKey][] = $avg;
            $dailyProgressRaw[$monthKey][$dayKey][] = $progressVal;

            $perBulanStats[$monthKey] ??= [
                'total' => 0,
                'puas' => 0,
                'sum_avg' => 0.0,
                'sum_ind' => ['F1' => 0.0, 'F2' => 0.0, 'F3' => 0.0, 'F4' => 0.0, 'F5' => 0.0, 'P1' => 0.0],
                'cnt_ind' => ['F1' => 0, 'F2' => 0, 'F3' => 0, 'F4' => 0, 'F5' => 0, 'P1' => 0],
            ];
            $perBulanStats[$monthKey]['total']++;
            if ($isPuas) {
                $perBulanStats[$monthKey]['puas']++;
            }
            $perBulanStats[$monthKey]['sum_avg'] += $avg;

            foreach ($rawVals as $ik => $val) {
                if ($val !== null && $val !== '' && is_numeric($val)) {
                    $perBulanStats[$monthKey]['sum_ind'][$ik] += (float) $val;
                    $perBulanStats[$monthKey]['cnt_ind'][$ik]++;
                }
            }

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
                    'sum_avg' => 0.0,
                    'sum_ind' => ['F1' => 0.0, 'F2' => 0.0, 'F3' => 0.0, 'F4' => 0.0, 'F5' => 0.0, 'P1' => 0.0],
                    'cnt_ind' => ['F1' => 0, 'F2' => 0, 'F3' => 0, 'F4' => 0, 'F5' => 0, 'P1' => 0],
                ];
            } elseif ($namaPerusahaan !== '-' && !str_contains($kelasGrouped[$kunciKelas]['perusahaan'], $namaPerusahaan)) {
                $kelasGrouped[$kunciKelas]['perusahaan'] = $kelasGrouped[$kunciKelas]['perusahaan'] === '-'
                    ? $namaPerusahaan
                    : $kelasGrouped[$kunciKelas]['perusahaan'].' | '.$namaPerusahaan;
            }
            $kelasGrouped[$kunciKelas]['jumlah_peserta']++;
            $kelasGrouped[$kunciKelas]['sum_avg'] += $avg;
            foreach ($rawVals as $ik => $val) {
                if ($val !== null && $val !== '' && is_numeric($val)) {
                    $kelasGrouped[$kunciKelas]['sum_ind'][$ik] += (float) $val;
                    $kelasGrouped[$kunciKelas]['cnt_ind'][$ik]++;
                }
            }
        }

        $progress = $totalResponden > 0 ? round(($respondenPuas / $totalResponden) * 100, 1) : 0;
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = [];
        $monthlyProgressAvg = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
        }

        foreach ($monthlyProgress as $month => $vals) {
            $monthlyProgressAvg[$month] = round(array_sum($vals) / count($vals), 1);
        }

        foreach ($dailyDataRaw as $month => $days) {
            foreach ($days as $day => $vals) {
                $dailyBreakdownPerMonth[$month][$day] = round(array_sum($vals) / count($vals), 1);
            }
        }

        foreach ($dailyProgressRaw as $month => $days) {
            foreach ($days as $day => $vals) {
                $dailyProgressPerMonth[$month][$day] = round(array_sum($vals) / count($vals), 1);
            }
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAvg);
        ksort($dailyProgressPerMonth);
        ksort($perBulanStats);

        $perBulanRows = [];
        $sumBulanTotal = 0;
        $sumBulanPuas = 0;
        foreach ($perBulanStats as $bk => $st) {
            $t = $st['total'];
            $p = $st['puas'];
            $sumBulanTotal += $t;
            $sumBulanPuas += $p;
            $perBulanRows[] = [
                'bulan' => $bk,
                'total' => $t,
                'puas' => $p,
                'tidak' => $t - $p,
                'pct' => $t > 0 ? round(($p / $t) * 100, 1) : 0,
                'avg' => $t > 0 ? round($st['sum_avg'] / $t, 1) : 0,
                'f1' => $st['cnt_ind']['F1'] > 0 ? round($st['sum_ind']['F1'] / $st['cnt_ind']['F1'], 1) : 0,
                'f2' => $st['cnt_ind']['F2'] > 0 ? round($st['sum_ind']['F2'] / $st['cnt_ind']['F2'], 1) : 0,
                'f3' => $st['cnt_ind']['F3'] > 0 ? round($st['sum_ind']['F3'] / $st['cnt_ind']['F3'], 1) : 0,
                'f4' => $st['cnt_ind']['F4'] > 0 ? round($st['sum_ind']['F4'] / $st['cnt_ind']['F4'], 1) : 0,
                'f5' => $st['cnt_ind']['F5'] > 0 ? round($st['sum_ind']['F5'] / $st['cnt_ind']['F5'], 1) : 0,
                'p1' => $st['cnt_ind']['P1'] > 0 ? round($st['sum_ind']['P1'] / $st['cnt_ind']['P1'], 1) : 0,
            ];
        }

        $indikatorRows = [];
        foreach ($indikatorKeys as $ik) {
            $st = $perIndikator[$ik];
            $indikatorRows[] = [
                'kode' => $ik,
                'terisi' => $st['count'],
                'kosong' => $st['kosong'],
                'rata_terisi' => $st['count'] > 0 ? round($st['sum'] / $st['count'], 1) : 0,
                'rata_semua' => $totalResponden > 0 ? round($st['sum'] / $totalResponden, 1) : 0,
                'puas' => $st['puas'],
                'pct_puas' => $totalResponden > 0 ? round(($st['puas'] / $totalResponden) * 100, 1) : 0,
                'distribusi' => $st['distribusi'],
            ];
        }

        $daftarResponden = collect($kelasGrouped)
            ->map(function ($k) {
                $rataKelas = $k['jumlah_peserta'] > 0 ? ($k['sum_avg'] / $k['jumlah_peserta']) : 0.0;
                $puasKelas = $rataKelas >= 3.0;

                return [
                    'nama_materi' => $k['nama_materi'],
                    'perusahaan' => $k['perusahaan'],
                    'tanggal_awal' => $k['tanggal_awal'],
                    'tanggal_akhir' => $k['tanggal_akhir'],
                    'jumlah_peserta' => $k['jumlah_peserta'],
                    'f1' => $k['cnt_ind']['F1'] > 0 ? round($k['sum_ind']['F1'] / $k['cnt_ind']['F1'], 1) : null,
                    'f2' => $k['cnt_ind']['F2'] > 0 ? round($k['sum_ind']['F2'] / $k['cnt_ind']['F2'], 1) : null,
                    'f3' => $k['cnt_ind']['F3'] > 0 ? round($k['sum_ind']['F3'] / $k['cnt_ind']['F3'], 1) : null,
                    'f4' => $k['cnt_ind']['F4'] > 0 ? round($k['sum_ind']['F4'] / $k['cnt_ind']['F4'], 1) : null,
                    'f5' => $k['cnt_ind']['F5'] > 0 ? round($k['sum_ind']['F5'] / $k['cnt_ind']['F5'], 1) : null,
                    'p1' => $k['cnt_ind']['P1'] > 0 ? round($k['sum_ind']['P1'] / $k['cnt_ind']['P1'], 1) : null,
                    'rata_rata' => round($rataKelas, 1),
                    'puas' => $puasKelas,
                    'skor_progress' => $puasKelas ? 100 : round(($rataKelas / 4) * 100, 1),
                ];
            })
            ->sortBy([
                ['rata_rata', 'asc'],
                ['tanggal_awal', 'desc'],
            ])
            ->values()
            ->all();

        $sumSebaran = array_sum($sebaran);
        $kontrol = [
            ['kunci' => 'total_db', 'a' => $totalResponden, 'b' => $feedbacks->count()],
            ['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => $sumBulanTotal],
            ['kunci' => 'total_sebaran', 'a' => $totalResponden, 'b' => $sumSebaran],
            ['kunci' => 'puas_bulan', 'a' => $respondenPuas, 'b' => $sumBulanPuas],
            ['kunci' => 'puas_sebaran', 'a' => $respondenPuas, 'b' => $sebaran['3.0 - 3.49'] + $sebaran['3.5 - 3.99'] + $sebaran['4.0']],
            ['kunci' => 'persen', 'a' => $progress, 'b' => $totalResponden > 0 ? round(($respondenPuas / $totalResponden) * 100, 1) : 0],
        ];

        $cek = [
            ['kunci' => 'semua_kosong', 'jumlah' => $semuaKosongCount],
            ['kunci' => 'sebagian_kosong', 'jumlah' => $sebagianKosongCount],
            ['kunci' => 'nilai_luar_skala', 'jumlah' => $nilaiDiLuarSkalaCount],
            ['kunci' => 'responden_belum_puas', 'jumlah' => max(0, $totalResponden - $respondenPuas)],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggalDb],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $respondenPuas,
                'below' => max(0, $totalResponden - $respondenPuas),
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'itsm_kepuasan_client',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total' => $totalResponden,
                    'puas' => $respondenPuas,
                    'tidak' => max(0, $totalResponden - $respondenPuas),
                    'avg' => $totalResponden > 0 ? round($totalAvgSum / $totalResponden, 1) : 0,
                    'sebaran' => $sebaran,
                    'indikator' => $indikatorRows,
                    'per_bulan' => $perBulanRows,
                    'daftar_responden' => $daftarResponden,
                    'sumber' => [
                        'total_semua' => $totalSemuaDb,
                        'total_tahun' => $totalResponden,
                        'tahun_lain' => max(0, $totalSemuaDb - $totalResponden - $tanpaTanggalDb),
                        'tanpa_tanggal' => $tanpaTanggalDb,
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateInovationAdaptionRate($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");

            return 0;
        }

        $tahun = (int) $detail->detail_jangka;
        $target = (int) $detail->nilai_target;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");

            return 0;
        }

        $totalIde = IdeInovasi::whereYear('created_at', $tahun)->count();

        return $totalIde > 0 ? 100.0 : 0.0;
    }

    public function calculateInovationAdaptionRateDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) ($detail->detail_jangka ?? now()->year);

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = "$tahun-01-01 00:00:00";
        $end = "$tahun-12-31 23:59:59";

        $ideInovasi = IdeInovasi::select(
            'judul',
            'deskripsi',
            'created_at'
        )
            ->whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'asc')
            ->get();

        if ($ideInovasi->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $totalSemuaDb = IdeInovasi::count();
        $tanpaTanggalDb = IdeInovasi::whereNull('created_at')->count();

        $tanggalInovasi = $ideInovasi
            ->map(function ($row) {
                return Carbon::parse($row->created_at)->format('Y-m-d');
            })
            ->unique()
            ->values();

        $totalDays = $tanggalInovasi->count();

        $progress = 100.0;

        $gapRaw = $progress - $nilaiTarget;

        $gap = $progress > $nilaiTarget
            ? 0
            : rtrim(
                rtrim(sprintf('%.1f', $gapRaw), '0'),
                '.'
            );

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($tanggalInovasi as $tanggal) {
            $date = Carbon::parse($tanggal);

            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = 100;

            $dailyBreakdownPerMonth[$monthKey][$dayKey] = 100;

            $monthlyProgress[$monthKey][] = 100;

            $dailyProgressPerMonth[$monthKey][$dayKey] = 100;
        }

        $monthlyAverages = [];
        $monthlyProgressAvg = [];

        foreach ($monthlyData as $month => $values) {
            $monthlyAverages[$month] = 100.0;
        }

        foreach ($monthlyProgress as $month => $values) {
            $monthlyProgressAvg[$month] = 100.0;
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAvg);
        ksort($dailyProgressPerMonth);

        $perBulanStats = [];
        $perKuartal = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $daftarIde = [];
        $judulCounts = [];
        $judulKosong = 0;
        $deskripsiKosong = 0;
        $denganDeskripsi = 0;

        foreach ($ideInovasi as $idx => $row) {
            $date = Carbon::parse($row->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');
            $kuartal = (int) ceil($date->month / 3);

            $judul = trim((string) ($row->judul ?? ''));
            $deskripsi = trim((string) ($row->deskripsi ?? ''));

            if ($judul === '') {
                $judulKosong++;
            } else {
                $keyJudul = mb_strtolower($judul);
                $judulCounts[$keyJudul] = ($judulCounts[$keyJudul] ?? 0) + 1;
            }

            $adaDesk = $deskripsi !== '';
            if ($adaDesk) {
                $denganDeskripsi++;
            } else {
                $deskripsiKosong++;
            }

            $perKuartal[$kuartal]++;
            $perBulanStats[$monthKey] ??= [
                'jumlah' => 0,
                'hari' => [],
                'dengan_deskripsi' => 0,
                'tanpa_deskripsi' => 0,
            ];
            $perBulanStats[$monthKey]['jumlah']++;
            $perBulanStats[$monthKey]['hari'][$dayKey] = true;
            if ($adaDesk) {
                $perBulanStats[$monthKey]['dengan_deskripsi']++;
            } else {
                $perBulanStats[$monthKey]['tanpa_deskripsi']++;
            }

            $daftarIde[] = [
                'no' => $idx + 1,
                'tanggal' => $dayKey,
                'bulan' => $monthKey,
                'kuartal' => 'Q' . $kuartal,
                'judul' => $judul !== '' ? $judul : 'N/A',
                'deskripsi' => $deskripsi !== '' ? $deskripsi : 'N/A',
                'ada_deskripsi' => $adaDesk,
                'panjang_deskripsi' => mb_strlen($deskripsi),
            ];
        }

        ksort($perBulanStats);
        $perBulanRows = [];
        $sumBulanIde = 0;
        foreach ($perBulanStats as $bk => $st) {
            $sumBulanIde += $st['jumlah'];
            $perBulanRows[] = [
                'bulan' => $bk,
                'jumlah' => $st['jumlah'],
                'hari_aktif' => count($st['hari']),
                'dengan_deskripsi' => $st['dengan_deskripsi'],
                'tanpa_deskripsi' => $st['tanpa_deskripsi'],
            ];
        }

        $judulDuplikat = 0;
        foreach ($judulCounts as $cnt) {
            if ($cnt > 1) {
                $judulDuplikat += ($cnt - 1);
            }
        }

        $bulanAktif = count($perBulanRows);
        $bulanTanpaIde = max(0, 12 - $bulanAktif);

        $kontrol = [
            ['kunci' => 'total_ide_db', 'a' => $ideInovasi->count(), 'b' => $sumBulanIde],
            ['kunci' => 'ide_kuartal', 'a' => $ideInovasi->count(), 'b' => array_sum($perKuartal)],
            ['kunci' => 'hari_unik', 'a' => $totalDays, 'b' => count(array_unique(array_column($daftarIde, 'tanggal')))],
        ];

        $cek = [
            ['kunci' => 'judul_kosong', 'jumlah' => $judulKosong],
            ['kunci' => 'deskripsi_kosong', 'jumlah' => $deskripsiKosong],
            ['kunci' => 'judul_duplikat', 'jumlah' => $judulDuplikat],
            ['kunci' => 'bulan_tanpa_ide', 'jumlah' => $bulanTanpaIde],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggalDb],
        ];

        return [
            'progress' => $progress,

            'gap' => $gap,

            'pie_chart' => [
                'above' => $totalDays,
                'below' => 0,
            ],

            'monthly_data' => $monthlyAverages,

            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,

            'monthly_progress' => $monthlyProgressAvg,

            'daily_progress_per_month' => $dailyProgressPerMonth,

            'dataInovasi' => $ideInovasi->map(function ($row) {
                return [
                    'judul' => $row->judul ?? 'N/A',
                    'deskripsi' => $row->deskripsi ?? 'N/A',
                ];
            })->values(),

            'analisis' => [
                'tipe' => 'itsm_inovasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_ide' => $ideInovasi->count(),
                    'total_hari' => $totalDays,
                    'bulan_aktif' => $bulanAktif,
                    'bulan_tanpa_ide' => $bulanTanpaIde,
                    'dengan_deskripsi' => $denganDeskripsi,
                    'tanpa_deskripsi' => $deskripsiKosong,
                    'per_bulan' => $perBulanRows,
                    'per_kuartal' => [
                        'Q1' => $perKuartal[1],
                        'Q2' => $perKuartal[2],
                        'Q3' => $perKuartal[3],
                        'Q4' => $perKuartal[4],
                    ],
                    'daftar_ide' => array_reverse($daftarIde),
                    'sumber' => [
                        'total_semua' => $totalSemuaDb,
                        'total_tahun' => $ideInovasi->count(),
                        'tahun_lain' => max(0, $totalSemuaDb - $ideInovasi->count() - $tanpaTanggalDb),
                        'tanpa_tanggal' => $tanpaTanggalDb,
                    ],
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }
}