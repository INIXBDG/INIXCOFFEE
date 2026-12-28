<?php

namespace App\Services\KPI\Jabatan;

use App\Models\DokumentasiExam;
use App\Models\HariLibur;
use App\Models\NomorModul;
use App\Models\registexam;
use App\Models\Registrasi;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AdminHoldingKPIService
{
    use KPIDefaultResponseTrait;

    private function skorDariKeterlambatan($actual, $deadline)
    {
        if (!$actual || !$deadline) {
            return 0;
        }

        if ($actual->lte($deadline)) {
            return 100;
        }

        $daysLate = $deadline->diffInDays($actual);

        if ($daysLate <= 3) {
            return 80;
        } elseif ($daysLate <= 7) {
            return 60;
        }

        return 0;
    }

    private function hitungSkorKetepatan($po, $awalTrainingDate, $holidaySet)
    {
        if (!$po->uploaded) {
            return 0;
        }

        $uploaded = Carbon::parse($po->uploaded)->startOfDay();

        if ($po->type !== 'Authorize') {
            if (!$po->created_at) {
                return 0;
            }

            $tenggat = Carbon::parse($po->created_at)->startOfWeek()->addWeek();

            while (isset($holidaySet[$tenggat->toDateString()])) {
                $tenggat = $tenggat->copy()->addDay();
            }

            return $this->skorDariKeterlambatan($uploaded, $tenggat);
        }

        if (!$awalTrainingDate) {
            return 0;
        }

        $awalTraining = Carbon::parse($awalTrainingDate)->startOfDay();

        $poScore = $this->skorDariKeterlambatan($uploaded, $awalTraining);

        $subscodeScore = 0;
        if ($po->tanggal_subscode_masuk) {
            $subscode = Carbon::parse($po->tanggal_subscode_masuk)->startOfDay();
            $subscodeScore = $this->skorDariKeterlambatan($subscode, $awalTraining);
        }

        return ($poScore + $subscodeScore) / 2;
    }

    private function rincianSkorKetepatan($po, $awalTrainingDate, $holidaySet)
    {
        $uploaded = Carbon::parse($po->uploaded)->startOfDay();

        if ($po->type !== 'Authorize') {
            $tenggat = $po->created_at ? Carbon::parse($po->created_at)->startOfWeek()->addWeek() : null;
            if ($tenggat) {
                while (isset($holidaySet[$tenggat->toDateString()])) {
                    $tenggat = $tenggat->copy()->addDay();
                }
            }
            $poScore = $this->skorDariKeterlambatan($uploaded, $tenggat);
            $telatPo = ($tenggat && $uploaded->gt($tenggat)) ? $tenggat->diffInDays($uploaded) : 0;

            return [
                'tenggat_efektif' => $tenggat ? $tenggat->format('Y-m-d') : null,
                'skor_po' => $poScore,
                'skor_subscode' => null,
                'telat_po' => $telatPo,
                'telat_subscode' => null,
                'skor' => $poScore,
            ];
        }

        $awalTraining = Carbon::parse($awalTrainingDate)->startOfDay();
        $poScore = $this->skorDariKeterlambatan($uploaded, $awalTraining);
        $telatPo = $uploaded->gt($awalTraining) ? $awalTraining->diffInDays($uploaded) : 0;

        $subscodeScore = 0;
        $telatSubscode = null;
        if ($po->tanggal_subscode_masuk) {
            $subscode = Carbon::parse($po->tanggal_subscode_masuk)->startOfDay();
            $subscodeScore = $this->skorDariKeterlambatan($subscode, $awalTraining);
            $telatSubscode = $subscode->gt($awalTraining) ? $awalTraining->diffInDays($subscode) : 0;
        }

        return [
            'tenggat_efektif' => $awalTraining->format('Y-m-d'),
            'skor_po' => $poScore,
            'skor_subscode' => $subscodeScore,
            'telat_po' => $telatPo,
            'telat_subscode' => $telatSubscode,
            'skor' => ($poScore + $subscodeScore) / 2,
        ];
    }

    public function calculateKetepatanWaktuPo($item, $personId = null)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return 0;
        }

        $pos = NomorModul::with('moduls')->whereYear('created_at', $tahun)->get();
        if ($pos->isEmpty()) {
            return 0.0;
        }

        $holidaySet = HariLibur::pluck('tanggal')->mapWithKeys(fn($t) => [Carbon::parse($t)->toDateString() => true]);

        $totalPercent = 0;
        $count = 0;

        foreach ($pos as $po) {
            if (!$po->uploaded) {
                continue;
            }

            $tenggatEfektif = $po->moduls->min('awal_training');
            if (!$tenggatEfektif) {
                continue;
            }

            $percent = $this->hitungSkorKetepatan($po, $tenggatEfektif, $holidaySet);
            $totalPercent += $percent;
            $count++;
        }

        if ($count === 0) {
            return 0.0;
        }

        return round($totalPercent / $count, 1);
    }

    public function calculateKetepatanWaktuPoDetail($itemDetail, $personId = null)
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

        $tahun = (int) $detail->detail_jangka;
        $nilaiTarget = (float) $detail->nilai_target;

        if ($tahun < 2000 || $tahun > now()->year + 5 || $nilaiTarget <= 0) {
            return $emptyResponse;
        }

        $pos = NomorModul::with('moduls')->whereYear('created_at', $tahun)->get();
        if ($pos->isEmpty()) {
            return $emptyResponse;
        }

        $holidaySet = HariLibur::pluck('tanggal')->mapWithKeys(fn($t) => [Carbon::parse($t)->toDateString() => true]);

        $totalPercent = 0;
        $count = 0;
        $aboveTarget = 0;
        $tepatPenuh = 0;

        $monthlyDataRaw = [];
        $dailyDataRaw = [];

        $belumUpload = 0;
        $tanpaTraining = 0;
        $belumUploadList = [];
        $tanpaTrainingList = [];
        $perBulanPo = [];
        $perBulanDibuat = [];
        $perTipe = [];
        $sebaran = ['100' => 0, '80 - 99' => 0, '60 - 79' => 0, '1 - 59' => 0, '0' => 0];
        $daftar = [];

        $keterlambatan = [
            'tepat_waktu' => 0,
            'telat_1_3' => 0,
            'telat_4_7' => 0,
            'telat_lebih_7' => 0,
            'sum_telat' => 0,
            'count_telat' => 0,
            'maks_telat' => 0,
        ];

        $authorizeStats = [
            'total' => 0,
            'tanpa_subscode' => 0,
            'sum_skor' => 0,
            'sum_po' => 0,
            'sum_subscode' => 0,
            'po_tepat' => 0,
            'subscode_tepat' => 0,
            'sum_telat_po' => 0,
            'sum_telat_subscode' => 0,
            'count_subscode_ada' => 0,
        ];

        $nonAuthorizeStats = [
            'total' => 0,
            'sum_skor' => 0,
            'tepat' => 0,
            'sum_telat' => 0,
        ];

        $skorNolCount = 0;
        $uploadSebelumDibuat = 0;

        foreach ($pos as $po) {
            $tipe = $po->type ?: '-';
            $dibuatStr = $po->created_at ? Carbon::parse($po->created_at)->format('Y-m-d') : '-';
            $tenggatEfektif = $po->moduls->min('awal_training');

            if (!$po->uploaded) {
                $belumUpload++;
                $belumUploadList[] = [
                    'id' => $po->id,
                    'tipe' => $tipe,
                    'dibuat' => $dibuatStr,
                    'training' => $tenggatEfektif ? Carbon::parse($tenggatEfektif)->format('Y-m-d') : '-',
                    'subscode' => $po->tanggal_subscode_masuk ? Carbon::parse($po->tanggal_subscode_masuk)->format('Y-m-d') : '-',
                ];
                continue;
            }

            if (!$tenggatEfektif) {
                $tanpaTraining++;
                $tanpaTrainingList[] = [
                    'id' => $po->id,
                    'tipe' => $tipe,
                    'dibuat' => $dibuatStr,
                    'upload' => Carbon::parse($po->uploaded)->format('Y-m-d'),
                    'subscode' => $po->tanggal_subscode_masuk ? Carbon::parse($po->tanggal_subscode_masuk)->format('Y-m-d') : '-',
                ];
                continue;
            }

            $rincian = $this->rincianSkorKetepatan($po, $tenggatEfektif, $holidaySet);
            $percent = $rincian['skor'];
            $telatPo = (int) ($rincian['telat_po'] ?? 0);

            $date = Carbon::parse($po->uploaded);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');
            $createdMonthKey = $po->created_at ? Carbon::parse($po->created_at)->format('Y-m') : $monthKey;

            if ($po->created_at && $date->copy()->startOfDay()->lt(Carbon::parse($po->created_at)->startOfDay())) {
                $uploadSebelumDibuat++;
            }
            if ($percent == 0) {
                $skorNolCount++;
            }

            $totalPercent += $percent;
            $count++;

            if ($percent >= $nilaiTarget) {
                $aboveTarget++;
            }
            if ($percent >= 100) {
                $tepatPenuh++;
            }

            if ($telatPo <= 0) {
                $keterlambatan['tepat_waktu']++;
            } elseif ($telatPo <= 3) {
                $keterlambatan['telat_1_3']++;
                $keterlambatan['sum_telat'] += $telatPo;
                $keterlambatan['count_telat']++;
            } elseif ($telatPo <= 7) {
                $keterlambatan['telat_4_7']++;
                $keterlambatan['sum_telat'] += $telatPo;
                $keterlambatan['count_telat']++;
            } else {
                $keterlambatan['telat_lebih_7']++;
                $keterlambatan['sum_telat'] += $telatPo;
                $keterlambatan['count_telat']++;
            }
            if ($telatPo > $keterlambatan['maks_telat']) {
                $keterlambatan['maks_telat'] = $telatPo;
            }

            $monthlyDataRaw[$monthKey][] = $percent;
            $dailyDataRaw[$monthKey][$dayKey][] = $percent;

            $perBulanPo[$monthKey] ??= ['jumlah' => 0, 'sum' => 0, 'tepat' => 0];
            $perBulanPo[$monthKey]['jumlah']++;
            $perBulanPo[$monthKey]['sum'] += $percent;
            if ($percent >= 100) {
                $perBulanPo[$monthKey]['tepat']++;
            }

            $perBulanDibuat[$createdMonthKey] ??= ['jumlah' => 0, 'sum' => 0, 'tepat' => 0];
            $perBulanDibuat[$createdMonthKey]['jumlah']++;
            $perBulanDibuat[$createdMonthKey]['sum'] += $percent;
            if ($percent >= 100) {
                $perBulanDibuat[$createdMonthKey]['tepat']++;
            }

            $perTipe[$tipe] ??= ['jumlah' => 0, 'sum' => 0, 'tepat' => 0];
            $perTipe[$tipe]['jumlah']++;
            $perTipe[$tipe]['sum'] += $percent;
            if ($percent >= 100) {
                $perTipe[$tipe]['tepat']++;
            }

            if ($tipe === 'Authorize') {
                $authorizeStats['total']++;
                $authorizeStats['sum_skor'] += $percent;
                $authorizeStats['sum_po'] += $rincian['skor_po'];
                $authorizeStats['sum_subscode'] += $rincian['skor_subscode'];
                $authorizeStats['sum_telat_po'] += $telatPo;
                if ($rincian['skor_po'] >= 100) {
                    $authorizeStats['po_tepat']++;
                }
                if ($rincian['skor_subscode'] >= 100) {
                    $authorizeStats['subscode_tepat']++;
                }
                if (!$po->tanggal_subscode_masuk) {
                    $authorizeStats['tanpa_subscode']++;
                } else {
                    $authorizeStats['count_subscode_ada']++;
                    $authorizeStats['sum_telat_subscode'] += (int) ($rincian['telat_subscode'] ?? 0);
                }
            } else {
                $nonAuthorizeStats['total']++;
                $nonAuthorizeStats['sum_skor'] += $percent;
                $nonAuthorizeStats['sum_telat'] += $telatPo;
                if ($percent >= 100) {
                    $nonAuthorizeStats['tepat']++;
                }
            }

            $kelompok = $percent >= 100 ? '100' : ($percent >= 80 ? '80 - 99' : ($percent >= 60 ? '60 - 79' : ($percent > 0 ? '1 - 59' : '0')));
            $sebaran[$kelompok]++;

            $daftar[] = [
                'id' => $po->id,
                'tipe' => $tipe,
                'dibuat' => $dibuatStr,
                'upload' => $dayKey,
                'subscode' => $po->tanggal_subscode_masuk ? Carbon::parse($po->tanggal_subscode_masuk)->format('Y-m-d') : '-',
                'training' => Carbon::parse($tenggatEfektif)->format('Y-m-d'),
                'tenggat_efektif' => $rincian['tenggat_efektif'] ?: '-',
                'skor_po' => $rincian['skor_po'],
                'skor_subscode' => $rincian['skor_subscode'],
                'telat_po' => $rincian['telat_po'],
                'telat_subscode' => $rincian['telat_subscode'],
                'skor' => $percent,
            ];
        }

        if ($count === 0) {
            return $emptyResponse;
        }

        $progress = round($totalPercent / $count, 1);

        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        if ($gap === '') {
            $gap = '0';
        }

        $monthlyAverages = [];
        $dailyBreakdownPerMonth = [];

        foreach ($monthlyDataRaw as $month => $values) {
            $monthlyAverages[$month] = round(array_sum($values) / count($values), 1);
        }

        foreach ($dailyDataRaw as $month => $days) {
            foreach ($days as $day => $values) {
                $dailyBreakdownPerMonth[$month][$day] = round(array_sum($values) / count($values), 1);
            }
            ksort($dailyBreakdownPerMonth[$month]);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($perBulanPo);
        ksort($perBulanDibuat);

        $perBulanRows = [];
        $sumBulanCount = 0;
        $bulanTerbaik = null;
        $bulanTerendah = null;

        foreach ($perBulanPo as $bk => $v) {
            $sumBulanCount += $v['jumlah'];
            $rataBulan = round($v['sum'] / $v['jumlah'], 1);
            $row = [
                'bulan' => $bk,
                'jumlah' => $v['jumlah'],
                'rata' => $rataBulan,
                'tepat' => $v['tepat'],
                'kurang' => $v['jumlah'] - $v['tepat'],
            ];
            $perBulanRows[] = $row;

            if ($bulanTerbaik === null || $rataBulan > $bulanTerbaik['rata']) {
                $bulanTerbaik = ['bulan' => $bk, 'rata' => $rataBulan, 'jumlah' => $v['jumlah']];
            }
            if ($bulanTerendah === null || $rataBulan < $bulanTerendah['rata']) {
                $bulanTerendah = ['bulan' => $bk, 'rata' => $rataBulan, 'jumlah' => $v['jumlah']];
            }
        }

        $perBulanDibuatRows = [];
        foreach ($perBulanDibuat as $bk => $v) {
            $perBulanDibuatRows[] = [
                'bulan' => $bk,
                'jumlah' => $v['jumlah'],
                'rata' => round($v['sum'] / $v['jumlah'], 1),
                'tepat' => $v['tepat'],
                'kurang' => $v['jumlah'] - $v['tepat'],
            ];
        }

        $perTipeRows = [];
        $sumTipeCount = 0;
        foreach ($perTipe as $tp => $v) {
            $sumTipeCount += $v['jumlah'];
            $perTipeRows[] = [
                'tipe' => $tp,
                'jumlah' => $v['jumlah'],
                'rata' => round($v['sum'] / $v['jumlah'], 1),
                'tepat' => $v['tepat'],
                'kurang' => $v['jumlah'] - $v['tepat'],
            ];
        }

        usort($daftar, fn($a, $b) => $a['skor'] <=> $b['skor'] ?: $a['id'] <=> $b['id']);

        $kontrol = [
            ['kunci' => 'total_po_db', 'a' => $pos->count(), 'b' => $count + $belumUpload + $tanpaTraining],
            ['kunci' => 'dihitung_bulan', 'a' => $count, 'b' => $sumBulanCount],
            ['kunci' => 'dihitung_tipe', 'a' => $count, 'b' => $sumTipeCount],
            ['kunci' => 'skor_rata', 'a' => $progress, 'b' => round($totalPercent / $count, 1)],
        ];

        $cek = [
            ['kunci' => 'belum_upload', 'jumlah' => $belumUpload],
            ['kunci' => 'tanpa_training', 'jumlah' => $tanpaTraining],
            ['kunci' => 'authorize_tanpa_subscode', 'jumlah' => $authorizeStats['tanpa_subscode']],
            ['kunci' => 'skor_nol', 'jumlah' => $skorNolCount],
            ['kunci' => 'upload_sebelum_dibuat', 'jumlah' => $uploadSebelumDibuat],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $aboveTarget,
                'below' => max(0, $count - $aboveTarget),
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyAverages,
            'daily_progress_per_month' => $dailyBreakdownPerMonth,
            'analisis' => [
                'tipe' => 'ah_ketepatan_po',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_po' => $pos->count(),
                    'dihitung' => $count,
                    'above_target' => $aboveTarget,
                    'tepat_penuh' => $tepatPenuh,
                    'belum_upload' => $belumUpload,
                    'tanpa_training' => $tanpaTraining,
                    'bulan_terbaik' => $bulanTerbaik,
                    'bulan_terendah' => $bulanTerendah,
                    'keterlambatan' => [
                        'tepat_waktu' => $keterlambatan['tepat_waktu'],
                        'telat_1_3' => $keterlambatan['telat_1_3'],
                        'telat_4_7' => $keterlambatan['telat_4_7'],
                        'telat_lebih_7' => $keterlambatan['telat_lebih_7'],
                        'rata_hari_telat' => $keterlambatan['count_telat'] > 0 ? round($keterlambatan['sum_telat'] / $keterlambatan['count_telat'], 1) : 0,
                        'maks_hari_telat' => $keterlambatan['maks_telat'],
                    ],
                    'non_authorize' => [
                        'total' => $nonAuthorizeStats['total'],
                        'rata' => $nonAuthorizeStats['total'] > 0 ? round($nonAuthorizeStats['sum_skor'] / $nonAuthorizeStats['total'], 1) : 0,
                        'tepat' => $nonAuthorizeStats['tepat'],
                        'kurang' => $nonAuthorizeStats['total'] - $nonAuthorizeStats['tepat'],
                        'rata_telat' => $nonAuthorizeStats['total'] > 0 ? round($nonAuthorizeStats['sum_telat'] / $nonAuthorizeStats['total'], 1) : 0,
                    ],
                    'per_bulan' => $perBulanRows,
                    'per_bulan_dibuat' => $perBulanDibuatRows,
                    'per_tipe' => $perTipeRows,
                    'sebaran' => $sebaran,
                    'authorize' => [
                        'total' => $authorizeStats['total'],
                        'tanpa_subscode' => $authorizeStats['tanpa_subscode'],
                        'rata' => $authorizeStats['total'] > 0 ? round($authorizeStats['sum_skor'] / $authorizeStats['total'], 1) : 0,
                        'rata_po' => $authorizeStats['total'] > 0 ? round($authorizeStats['sum_po'] / $authorizeStats['total'], 1) : 0,
                        'rata_subscode' => $authorizeStats['total'] > 0 ? round($authorizeStats['sum_subscode'] / $authorizeStats['total'], 1) : 0,
                        'po_tepat' => $authorizeStats['po_tepat'],
                        'subscode_tepat' => $authorizeStats['subscode_tepat'],
                        'rata_telat_po' => $authorizeStats['total'] > 0 ? round($authorizeStats['sum_telat_po'] / $authorizeStats['total'], 1) : 0,
                        'rata_telat_subscode' => $authorizeStats['count_subscode_ada'] > 0 ? round($authorizeStats['sum_telat_subscode'] / $authorizeStats['count_subscode_ada'], 1) : 0,
                    ],
                    'semua_po' => $daftar,
                    'belum_upload_list' => $belumUploadList,
                    'tanpa_training_list' => $tanpaTrainingList,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculatekualitasDokumentasiSupportDanProctor($item, $personId)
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

        $registrasi = registexam::whereYear('created_at', $tahun)->count();

        if ($registrasi === 0) {
            return 0.0;
        }

        $dataTerdokumentasi = DokumentasiExam::whereYear('created_at', $tahun)
            ->where(function ($q) {
                $q->whereNotNull('skor')->orWhereNotNull('dokumentasi');
            })
            ->count();

        $progress = ($dataTerdokumentasi / $registrasi) * 100;

        return round($progress, 2);
    }

    public function calculatekualitasDokumentasiSupportDanProctorDetail($itemDetail)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return [
                'progress' => 0,
                'gap' => 0,
                'pie_chart' => ['above' => 0, 'below' => 0],
                'monthly_data' => [],
                'daily_breakdown_per_month' => [],
                'monthly_progress' => [],
                'daily_progress_per_month' => [],
            ];
        }

        $tahun = (int) $detail->detail_jangka;
        $nilaiTarget = (float) $detail->nilai_target;

        if ($tahun < 2000 || $tahun > now()->year + 5 || $nilaiTarget <= 0) {
            return [
                'progress' => 0,
                'gap' => 0,
                'pie_chart' => ['above' => 0, 'below' => 0],
                'monthly_data' => [],
                'daily_breakdown_per_month' => [],
                'monthly_progress' => [],
                'daily_progress_per_month' => [],
            ];
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $registrasi = registexam::whereBetween('created_at', [$start, $end])->get();

        if ($registrasi->isEmpty()) {
            return [
                'progress' => 0,
                'gap' => 0,
                'pie_chart' => ['above' => 0, 'below' => 0],
                'monthly_data' => [],
                'daily_breakdown_per_month' => [],
                'monthly_progress' => [],
                'daily_progress_per_month' => [],
            ];
        }

        $semuaDokumentasi = DokumentasiExam::whereBetween('created_at', [$start, $end])
            ->orderBy('created_at')
            ->get();

        $dokumentasi = $semuaDokumentasi->filter(fn($d) => !is_null($d->skor) || !is_null($d->dokumentasi));

        $totalRegistrasi = $registrasi->count();
        $totalDokumentasi = $dokumentasi->count();
        $totalDokumentasiSemua = $semuaDokumentasi->count();

        $progress = ($totalDokumentasi / $totalRegistrasi) * 100;
        $progress = round($progress, 2);

        if ($progress > $nilaiTarget) {
            $gapRaw = 0;
        } else {
            $gapRaw = $progress - $nilaiTarget;
        }
        $gap = rtrim(rtrim(sprintf('%.2f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $monthlyKomp = [];

        $adaSkorSaja = 0;
        $adaDokSaja = 0;
        $adaKeduanya = 0;
        $tanpaKeduanya = 0;
        $daftarDokumentasi = [];

        foreach ($semuaDokumentasi as $doc) {
            $date = Carbon::parse($doc->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $adaSkor = !is_null($doc->skor);
            $adaDok = !is_null($doc->dokumentasi);

            if ($adaSkor && $adaDok) {
                $adaKeduanya++;
                $statusKel = 'lengkap';
            } elseif ($adaSkor) {
                $adaSkorSaja++;
                $statusKel = 'hanya_skor';
            } elseif ($adaDok) {
                $adaDokSaja++;
                $statusKel = 'hanya_dokumentasi';
            } else {
                $tanpaKeduanya++;
                $statusKel = 'kosong';
            }

            $daftarDokumentasi[] = [
                'id' => $doc->id,
                'tanggal' => $dayKey,
                'bulan' => $monthKey,
                'ada_skor' => $adaSkor,
                'ada_dokumentasi' => $adaDok,
                'status' => $statusKel,
            ];

            if (!$adaSkor && !$adaDok) {
                continue;
            }

            $monthlyKomp[$monthKey] ??= ['keduanya' => 0, 'hanya_skor' => 0, 'hanya_dok' => 0];
            if ($adaSkor && $adaDok) {
                $monthlyKomp[$monthKey]['keduanya']++;
            } elseif ($adaSkor) {
                $monthlyKomp[$monthKey]['hanya_skor']++;
            } else {
                $monthlyKomp[$monthKey]['hanya_dok']++;
            }

            if (!isset($monthlyData[$monthKey])) {
                $monthlyData[$monthKey] = 0;
                $monthlyProgress[$monthKey] = 0;
            }
            $monthlyData[$monthKey]++;
            $monthlyProgress[$monthKey]++;

            if (!isset($dailyBreakdownPerMonth[$monthKey])) {
                $dailyBreakdownPerMonth[$monthKey] = [];
                $dailyProgressPerMonth[$monthKey] = [];
            }
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = ($dailyBreakdownPerMonth[$monthKey][$dayKey] ?? 0) + 1;
            $dailyProgressPerMonth[$monthKey][$dayKey] = ($dailyProgressPerMonth[$monthKey][$dayKey] ?? 0) + 1;
        }

        $registrasiByMonth = $registrasi
            ->groupBy(fn($r) => Carbon::parse($r->created_at)->format('Y-m'))
            ->map->count();

        $monthlyPercentages = [];
        $monthlyProgressPercentages = [];

        foreach ($monthlyData as $month => $countDok) {
            $registrasiPerMonth = $registrasiByMonth[$month] ?? 0;

            if ($registrasiPerMonth > 0) {
                $monthlyPercentages[$month] = round(($countDok / $registrasiPerMonth) * 100, 2);
                $monthlyProgressPercentages[$month] = round(($countDok / $registrasiPerMonth) * 100, 2);
            } else {
                $monthlyPercentages[$month] = 0;
                $monthlyProgressPercentages[$month] = 0;
            }
        }

        ksort($monthlyPercentages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressPercentages);
        ksort($dailyProgressPerMonth);

        $semuaBulan = array_unique(array_merge($registrasiByMonth->keys()->all(), array_keys($monthlyData)));
        sort($semuaBulan);
        $perBulanRows = [];
        $sumRegBulan = 0;
        $sumDokBulan = 0;
        $bulanMelebihi = 0;
        $bulanGapTerbesar = null;
        $bulanMelebihiList = [];

        foreach ($semuaBulan as $bk) {
            $r = (int) ($registrasiByMonth[$bk] ?? 0);
            $d = (int) ($monthlyData[$bk] ?? 0);
            $selisihBulan = $r - $d;
            $sumRegBulan += $r;
            $sumDokBulan += $d;
            if ($d > $r) {
                $bulanMelebihi++;
                $bulanMelebihiList[] = $bk;
            }
            if ($selisihBulan > 0 && ($bulanGapTerbesar === null || $selisihBulan > $bulanGapTerbesar['selisih'])) {
                $bulanGapTerbesar = ['bulan' => $bk, 'registrasi' => $r, 'dokumentasi' => $d, 'selisih' => $selisihBulan];
            }
            $mk = $monthlyKomp[$bk] ?? ['keduanya' => 0, 'hanya_skor' => 0, 'hanya_dok' => 0];
            $perBulanRows[] = [
                'bulan' => $bk,
                'registrasi' => $r,
                'dokumentasi' => $d,
                'selisih' => $selisihBulan,
                'pct' => $r > 0 ? round(($d / $r) * 100, 1) : 0,
                'keduanya' => $mk['keduanya'],
                'hanya_skor' => $mk['hanya_skor'],
                'hanya_dok' => $mk['hanya_dok'],
            ];
        }

        $rasioLengkapPenuh = $totalRegistrasi > 0 ? round(($adaKeduanya / $totalRegistrasi) * 100, 1) : 0;
        $persenKualitasIsi = $totalDokumentasiSemua > 0 ? round(($adaKeduanya / $totalDokumentasiSemua) * 100, 1) : 0;

        $kontrol = [
            ['kunci' => 'registrasi_db', 'a' => $totalRegistrasi, 'b' => $sumRegBulan],
            ['kunci' => 'dokumentasi_db', 'a' => $totalDokumentasi, 'b' => $sumDokBulan],
            ['kunci' => 'persen', 'a' => round($progress, 1), 'b' => $totalRegistrasi > 0 ? round(($totalDokumentasi / $totalRegistrasi) * 100, 1) : 0],
        ];

        $cek = [
            ['kunci' => 'dokumentasi_kosong', 'jumlah' => $tanpaKeduanya],
            ['kunci' => 'hanya_skor', 'jumlah' => $adaSkorSaja],
            ['kunci' => 'hanya_dokumentasi', 'jumlah' => $adaDokSaja],
            ['kunci' => 'bulan_melebihi_registrasi', 'jumlah' => $bulanMelebihi],
            ['kunci' => 'dokumentasi_melebihi_registrasi', 'jumlah' => $totalDokumentasi > $totalRegistrasi ? ($totalDokumentasi - $totalRegistrasi) : 0],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $totalDokumentasi,
                'below' => max(0, $totalRegistrasi - $totalDokumentasi),
            ],
            'monthly_data' => $monthlyPercentages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressPercentages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'ah_dokumentasi_exam',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_registrasi' => $totalRegistrasi,
                    'total_dokumentasi' => $totalDokumentasi,
                    'total_dokumentasi_semua' => $totalDokumentasiSemua,
                    'selisih' => $totalRegistrasi - $totalDokumentasi,
                    'keduanya' => $adaKeduanya,
                    'hanya_skor' => $adaSkorSaja,
                    'hanya_dok' => $adaDokSaja,
                    'tanpa_keduanya' => $tanpaKeduanya,
                    'rasio_lengkap_penuh' => $rasioLengkapPenuh,
                    'persen_kualitas_isi' => $persenKualitasIsi,
                    'bulan_gap_terbesar' => $bulanGapTerbesar,
                    'bulan_melebihi_list' => $bulanMelebihiList,
                    'per_bulan' => $perBulanRows,
                    'daftar_dokumentasi' => $daftarDokumentasi,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }
}