<?php

namespace App\Services\KPI\Jabatan;

use App\Models\outstanding;
use App\Models\PengajuanBarang;
use App\Models\AnalysisReport;
use App\Models\AnalysisFinanceInitiative;
use App\Models\ApprovalPendapatan;
use App\Models\trackingTagihanPerusahaan;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FinanceAccountingKPIService
{
    use KPIDefaultResponseTrait;

    private const SLA_PENCAIRAN_HARI = 7;
    private const SLA_PENCAIRAN_MULAI = '2026-06-01';

    private function getStatus($data)
    {
        if ($data->status_pembayaran == 1 && !empty($data->tanggal_bayar) && !empty($data->due_date)) {
            return Carbon::parse($data->tanggal_bayar)->lte(Carbon::parse($data->due_date))
                ? 'tepat'
                : 'terlambat';
        }

        if ($data->status_pembayaran != 1 && !empty($data->due_date)
            && now()->lte(Carbon::parse($data->due_date)->addMonths(6))) {
            return 'on_track';
        }

        return 'terlambat';
    }

    private function slaPencairan($row): ?string
    {
        if (empty($row->no_kk) || empty($row->tanggal_pencairan)) {
            return null;
        }

        $cair = Carbon::parse($row->tanggal_pencairan);

        if ($cair->lt(Carbon::parse(self::SLA_PENCAIRAN_MULAI)->startOfDay())) {
            return null;
        }

        if (empty($row->tanggal_terima_finance)) {
            return null;
        }

        $finance = Carbon::parse($row->tanggal_terima_finance);
        $selisihHari = (int) (($cair->getTimestamp() - $finance->getTimestamp()) / 86400);

        return $selisihHari <= self::SLA_PENCAIRAN_HARI ? 'berhasil' : 'gagal';
    }

    private function evaluasiPencairan(int $tahun)
    {
        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        return PengajuanBarang::whereBetween('created_at', [$start, $end])
            ->whereNotNull('no_kk')
            ->whereNotNull('tanggal_pencairan')
            ->whereNotNull('tanggal_terima_finance')
            ->get()
            ->map(function ($p) {
                $status = $this->slaPencairan($p);
                $cair = Carbon::parse($p->tanggal_pencairan);
                $finance = Carbon::parse($p->tanggal_terima_finance);
                $selisih = (int) (($cair->getTimestamp() - $finance->getTimestamp()) / 86400);

                return [
                    'id'              => $p->id,
                    'no_kk'           => $p->no_kk,
                    'date'            => Carbon::parse($p->created_at),
                    'tanggal_terima'  => $finance->format('Y-m-d'),
                    'tanggal_cair'    => $cair->format('Y-m-d'),
                    'selisih_hari'    => $selisih,
                    'status'          => $status,
                ];
            })
            ->filter(fn ($r) => $r['status'] !== null)
            ->values();
    }

    private function tagihanSelesai($row): bool
    {
        return in_array(strtolower(trim($row->status ?? '')), ['selesai', 'on_time'], true);
    }

    public function calculateOutstanding($item, $personId)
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

        if ((float) $detail->nilai_target <= 0) {
            return 0;
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $grouped = outstanding::whereBetween('created_at', [$start, $end])
            ->get()
            ->groupBy(fn($d) => $this->getStatus($d));

        $tepat = $grouped->get('tepat', collect())->count();
        $terlambat = $grouped->get('terlambat', collect())->count();

        $totalData = $tepat + $terlambat;
        if ($totalData === 0) {
            return 0;
        }

        return round(($tepat / $totalData) * 100, 1);
    }

    public function calculateOutstandingDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->nilai_target) || !is_numeric($detail->detail_jangka)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $rawAll = outstanding::whereBetween('created_at', [$start, $end])
            ->orderBy('created_at', 'desc')
            ->get();

        $allMapped = $rawAll->map(function ($d) {
            $status = $this->getStatus($d);
            $created = Carbon::parse($d->created_at);
            $selisihHari = null;
            if (!empty($d->tanggal_bayar) && !empty($d->due_date)) {
                $selisihHari = Carbon::parse($d->due_date)->startOfDay()->diffInDays(Carbon::parse($d->tanggal_bayar)->startOfDay(), false);
            }

            return [
                'id'            => $d->id,
                'date'          => $created,
                'dibuat'        => $created->format('Y-m-d'),
                'bulan'         => $created->format('Y-m'),
                'due_date'      => !empty($d->due_date) ? Carbon::parse($d->due_date)->format('Y-m-d') : '-',
                'tanggal_bayar' => !empty($d->tanggal_bayar) ? Carbon::parse($d->tanggal_bayar)->format('Y-m-d') : '-',
                'lunas'         => (int) $d->status_pembayaran === 1,
                'selisih_hari'  => $selisihHari,
                'status'        => $status,
            ];
        });

        $onTrackRows = $allMapped->where('status', 'on_track')->values();
        $rows = $allMapped
            ->reject(fn($r) => $r['status'] === 'on_track')
            ->map(fn($r) => $r + ['pct' => $r['status'] === 'tepat' ? 100 : 0])
            ->values();

        if ($rows->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $totalData = $rows->count();
        $above = $rows->where('status', 'tepat')->count();
        $below = $totalData - $above;

        $progress = round(($above / $totalData) * 100, 1);

        $gap = $progress < $nilaiTarget
            ? rtrim(rtrim(sprintf('%.1f', $nilaiTarget - $progress), '0'), '.')
            : 0;
        if ($gap === '') $gap = '0';

        $byMonth = $rows->groupBy(fn($r) => $r['date']->format('Y-m'));

        $monthlyAverages = $byMonth
            ->map(fn($g) => round($g->avg('pct'), 1))
            ->sortKeys()
            ->all();

        $dailyPerMonth = $byMonth
            ->map(fn($g) => $g
                ->groupBy(fn($r) => $r['date']->format('Y-m-d'))
                ->map(fn($d) => round($d->avg('pct'), 1))
                ->sortKeys()
                ->all()
            )
            ->sortKeys()
            ->all();

        $perBulanRows = [];
        foreach ($byMonth->sortKeys() as $bk => $g) {
            $t = $g->count();
            $tp = $g->where('status', 'tepat')->count();
            $perBulanRows[] = [
                'bulan'     => $bk,
                'total'     => $t,
                'tepat'     => $tp,
                'terlambat' => $t - $tp,
                'pct'       => $t > 0 ? round(($tp / $t) * 100, 1) : 0,
            ];
        }

        $tanpaDueDate = $rawAll->filter(fn($d) => empty($d->due_date))->count();
        $lunasTanpaTgl = $rawAll->filter(fn($d) => (int) $d->status_pembayaran === 1 && empty($d->tanggal_bayar))->count();

        $kontrol = [
            ['kunci' => 'total_dihitung', 'a' => $totalData, 'b' => array_sum(array_column($perBulanRows, 'total'))],
            ['kunci' => 'tepat_bulan', 'a' => $above, 'b' => array_sum(array_column($perBulanRows, 'tepat'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($above / $totalData) * 100, 1)],
        ];
        $cek = [
            ['kunci' => 'terlambat', 'jumlah' => $below],
            ['kunci' => 'on_track', 'jumlah' => $onTrackRows->count()],
            ['kunci' => 'tanpa_due_date', 'jumlah' => $tanpaDueDate],
            ['kunci' => 'lunas_tanpa_tgl_bayar', 'jumlah' => $lunasTanpaTgl],
        ];

        $daftarSemua = $allMapped->map(fn($r) => [
            'id'            => $r['id'],
            'dibuat'        => $r['dibuat'],
            'due_date'      => $r['due_date'],
            'tanggal_bayar' => $r['tanggal_bayar'],
            'lunas'         => $r['lunas'],
            'selisih_hari'  => $r['selisih_hari'],
            'status'        => $r['status'],
        ])->values()->all();

        return [
            'progress'                  => $progress,
            'gap'                       => $gap,
            'pie_chart'                 => ['above' => $above, 'below' => $below],
            'monthly_data'              => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyPerMonth,
            'monthly_progress'          => $monthlyAverages,
            'daily_progress_per_month'  => $dailyPerMonth,
            'analisis'                  => [
                'tipe' => 'fin_outstanding',
                'data' => [
                    'tahun'        => $tahun,
                    'target'       => $nilaiTarget,
                    'progress'     => $progress,
                    'total_semua'  => $rawAll->count(),
                    'total'        => $totalData,
                    'tepat'        => $above,
                    'terlambat'    => $below,
                    'on_track'     => $onTrackRows->count(),
                    'per_bulan'    => $perBulanRows,
                    'daftar'       => $daftarSemua,
                    'kontrol'      => $kontrol,
                    'cek'          => $cek,
                ],
            ],
        ];
    }

    public function calculateInisiatifEfisiensiKeuangan($item, $personId)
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

        $targetValue = (float) $detail->nilai_target;
        if ($targetValue == 0) return 0;

        $diterapkan = AnalysisFinanceInitiative::where('tahun', $tahun)
            ->where('is_implemented', true)
            ->count();

        return round((float) $diterapkan, 1);
    }

    public function calculateInisiatifEfisiensiKeuanganDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            ]);
        }

        $semuaInisiatif = AnalysisFinanceInitiative::where('tahun', $tahun)
            ->orderBy('created_at', 'desc')
            ->get();

        $diterapkan = $semuaInisiatif->where('is_implemented', true)->count();
        $belumDiterapkan = $semuaInisiatif->count() - $diterapkan;

        $progress = round((float) $diterapkan, 1);

        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.') : 0;
        if ($gap === '') $gap = '0';

        $daftarInisiatif = $semuaInisiatif->map(fn($r) => [
            'id'             => $r->id,
            'tanggal'        => $r->created_at ? Carbon::parse($r->created_at)->format('Y-m-d') : '-',
            'is_implemented' => (bool) $r->is_implemented,
        ])->values()->all();

        $manualDoc = $detail->manual_document ?? null;
        $kontrol = [
            ['kunci' => 'diterapkan', 'a' => $diterapkan, 'b' => count(array_filter($daftarInisiatif, fn($x) => $x['is_implemented']))],
            ['kunci' => 'total_inisiatif', 'a' => $semuaInisiatif->count(), 'b' => $diterapkan + $belumDiterapkan],
        ];
        $cek = [
            ['kunci' => 'belum_diterapkan', 'jumlah' => $belumDiterapkan],
            ['kunci' => 'tanpa_dokumen_manual', 'jumlah' => empty($manualDoc) ? 1 : 0],
        ];

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => ['manual_document' => $manualDoc],
            'pie_chart' => ['above' => $diterapkan, 'below' => max(0, $nilaiTarget - $diterapkan)],
            'analisis' => [
                'tipe' => 'fin_inisiatif',
                'data' => [
                    'tahun'             => $tahun,
                    'target'            => $nilaiTarget,
                    'progress'          => $progress,
                    'total_inisiatif'   => $semuaInisiatif->count(),
                    'diterapkan'        => $diterapkan,
                    'belum_diterapkan'  => $belumDiterapkan,
                    'sisa_target'       => max(0, $nilaiTarget - $diterapkan),
                    'ada_dokumen'       => !empty($manualDoc),
                    'nama_dokumen'      => $manualDoc ? basename((string) $manualDoc) : '-',
                    'daftar_inisiatif'  => $daftarInisiatif,
                    'kontrol'           => $kontrol,
                    'cek'               => $cek,
                ],
            ],
        ]);
    }

    public function calculateMengurangiManualWorkDanError($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");
            return 0;
        }

        $targetValue = (float) $detail->nilai_target;
        if ($targetValue == 0) return 0;

        $manualValue = (float) ($detail->manual_value ?? 0);
        return $manualValue > 0 ? round($manualValue, 1) : 0;
    }

    public function calculateMengurangiManualWorkDanErrorDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            ]);
        }

        $manualValue = (float) ($detail->manual_value ?? 0);
        $progress = $manualValue > 0 ? round($manualValue, 1) : 0;

        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.') : 0;
        if ($gap === '') $gap = '0';

        $manualDoc = $detail->manual_document ?? null;

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => ['manual_document' => $manualDoc],
            'analisis' => [
                'tipe' => 'fin_manual_work',
                'data' => [
                    'tahun'        => $tahun,
                    'target'       => $nilaiTarget,
                    'progress'     => $progress,
                    'kurang'       => max(0, $nilaiTarget - $progress),
                    'ada_nilai'    => $manualValue > 0,
                    'ada_dokumen'  => !empty($manualDoc),
                    'nama_dokumen' => $manualDoc ? basename((string) $manualDoc) : '-',
                ],
            ],
        ]);
    }

    public function calculateLaporanAnalisisKeuangan($item, $personId)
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

        $analisisData = AnalysisReport::where('year', $tahun)->count();
        return $analisisData > 0 ? round((float) $analisisData, 1) : 0;
    }

    public function calculateLaporanAnalisisKeuanganDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = array_merge($this->getDefaultDetailResponse(), ['analisa_data' => []]);

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $analisaData = AnalysisReport::where('year', $tahun)->orderBy('created_at', 'desc')->get();
        $analisisData = $analisaData->count();

        $above = $analisisData;
        $below = max(0, $nilaiTarget - $analisisData);
        $progress = $analisisData > 0 ? round((float) $analisisData, 1) : 0;

        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.') : 0;
        if ($gap === '') $gap = '0';

        $perBulan = [];
        $daftarLaporan = [];
        $tanpaTanggal = 0;

        foreach ($analisaData as $rep) {
            $tgl = $rep->created_at ? Carbon::parse($rep->created_at) : null;
            if (!$tgl) {
                $tanpaTanggal++;
            } else {
                $mk = $tgl->format('Y-m');
                $perBulan[$mk] = ($perBulan[$mk] ?? 0) + 1;
            }
            $daftarLaporan[] = [
                'id'      => $rep->id,
                'tahun'   => $rep->year,
                'tanggal' => $tgl ? $tgl->format('Y-m-d') : '-',
                'bulan'   => $tgl ? $tgl->format('Y-m') : '-',
            ];
        }
        ksort($perBulan);

        $perBulanRows = [];
        foreach ($perBulan as $mk => $jml) {
            $perBulanRows[] = ['bulan' => $mk, 'jumlah' => $jml];
        }

        $manualDoc = $detail->manual_document ?? null;
        $kontrol = [
            ['kunci' => 'total_laporan', 'a' => $analisisData, 'b' => count($daftarLaporan)],
            ['kunci' => 'laporan_bulan', 'a' => $analisisData, 'b' => array_sum($perBulan) + $tanpaTanggal],
        ];
        $cek = [
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal],
            ['kunci' => 'sisa_target', 'jumlah' => max(0, $nilaiTarget - $analisisData)],
        ];

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => ['manual_document' => $manualDoc],
            'pie_chart' => ['above' => $above, 'below' => $below],
            'analisa_data' => $analisaData,
            'analisis' => [
                'tipe' => 'fin_laporan_analisis',
                'data' => [
                    'tahun'          => $tahun,
                    'target'         => $nilaiTarget,
                    'progress'       => $progress,
                    'total_laporan'  => $analisisData,
                    'sisa_target'    => max(0, $nilaiTarget - $analisisData),
                    'ada_dokumen'    => !empty($manualDoc),
                    'per_bulan'      => $perBulanRows,
                    'daftar_laporan' => $daftarLaporan,
                    'kontrol'        => $kontrol,
                    'cek'            => $cek,
                ],
            ],
        ]);
    }

    public function calculatePencairanBiayaOperasional($item, $personId)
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

        $rows = $this->evaluasiPencairan($tahun);

        $total = $rows->count();
        if ($total === 0) {
            return 0;
        }

        $berhasil = $rows->where('status', 'berhasil')->count();

        return round(($berhasil / $total) * 100, 1);
    }

    public function calculatePencairanBiayaOperasionalDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $tahun = (int) $detail->detail_jangka;
        $nilaiTarget = (float) $detail->nilai_target;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $rows = $this->evaluasiPencairan($tahun);
        $total = $rows->count();

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
        $totalPengajuanDb = PengajuanBarang::whereBetween('created_at', [$start, $end])->count();

        if ($total === 0) {
            $gapKosong = $nilaiTarget > 0 ? rtrim(rtrim(sprintf('%.1f', $nilaiTarget), '0'), '.') : 0;
            if ($gapKosong === '') $gapKosong = '0';

            return array_merge($this->getDefaultDetailResponse(), [
                'progress' => 0,
                'gap' => $gapKosong,
            ]);
        }

        $above = $rows->where('status', 'berhasil')->count();
        $below = $total - $above;

        $progress = round(($above / $total) * 100, 1);
        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.') : 0;
        if ($gap === '') $gap = '0';

        $byMonth = $rows->groupBy(fn ($r) => $r['date']->format('Y-m'));

        $monthlyAverages = $byMonth
            ->map(fn ($g) => round($g->where('status', 'berhasil')->count() / $g->count() * 100, 1))
            ->sortKeys()
            ->all();

        $dailyPerMonth = $byMonth
            ->map(fn ($g) => $g
                ->groupBy(fn ($r) => $r['date']->format('Y-m-d'))
                ->map(fn ($d) => round($d->where('status', 'berhasil')->count() / $d->count() * 100, 1))
                ->sortKeys()
                ->all()
            )
            ->sortKeys()
            ->all();

        $sebaranHari = ['≤ 3 hari' => 0, '4 - 7 hari' => 0, '8 - 14 hari' => 0, '> 14 hari' => 0];
        $sumHari = 0;
        $maxHari = 0;
        foreach ($rows as $r) {
            $h = $r['selisih_hari'];
            $sumHari += $h;
            if ($h > $maxHari) {
                $maxHari = $h;
            }
            if ($h <= 3) {
                $sebaranHari['≤ 3 hari']++;
            } elseif ($h <= 7) {
                $sebaranHari['4 - 7 hari']++;
            } elseif ($h <= 14) {
                $sebaranHari['8 - 14 hari']++;
            } else {
                $sebaranHari['> 14 hari']++;
            }
        }

        $perBulanRows = [];
        foreach ($byMonth->sortKeys() as $bk => $g) {
            $t = $g->count();
            $b = $g->where('status', 'berhasil')->count();
            $perBulanRows[] = [
                'bulan'     => $bk,
                'total'     => $t,
                'berhasil'  => $b,
                'gagal'     => $t - $b,
                'rata_hari' => round($g->avg('selisih_hari'), 1),
                'pct'       => round(($b / $t) * 100, 1),
            ];
        }

        $daftarPencairan = $rows->sortByDesc('selisih_hari')->map(fn($r) => [
            'id'             => $r['id'],
            'no_kk'          => $r['no_kk'],
            'dibuat'         => $r['date']->format('Y-m-d'),
            'tanggal_terima' => $r['tanggal_terima'],
            'tanggal_cair'   => $r['tanggal_cair'],
            'selisih_hari'   => $r['selisih_hari'],
            'berhasil'       => $r['status'] === 'berhasil',
        ])->values()->all();

        $kontrol = [
            ['kunci' => 'total_sla', 'a' => $total, 'b' => array_sum(array_column($perBulanRows, 'total'))],
            ['kunci' => 'berhasil_sla', 'a' => $above, 'b' => array_sum(array_column($perBulanRows, 'berhasil'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($above / $total) * 100, 1)],
        ];
        $cek = [
            ['kunci' => 'gagal_sla', 'jumlah' => $below],
            ['kunci' => 'tidak_masuk_sla', 'jumlah' => max(0, $totalPengajuanDb - $total)],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyPerMonth,
            'monthly_progress' => $monthlyAverages,
            'daily_progress_per_month' => $dailyPerMonth,
            'analisis' => [
                'tipe' => 'fin_pencairan_sla',
                'data' => [
                    'tahun'           => $tahun,
                    'target'          => $nilaiTarget,
                    'sla_hari'        => self::SLA_PENCAIRAN_HARI,
                    'sla_mulai'       => self::SLA_PENCAIRAN_MULAI,
                    'progress'        => $progress,
                    'total_pengajuan' => $totalPengajuanDb,
                    'total'           => $total,
                    'berhasil'        => $above,
                    'gagal'           => $below,
                    'rata_hari'       => round($sumHari / $total, 1),
                    'maks_hari'       => $maxHari,
                    'sebaran_hari'    => $sebaranHari,
                    'per_bulan'       => $perBulanRows,
                    'daftar'          => $daftarPencairan,
                    'kontrol'         => $kontrol,
                    'cek'             => $cek,
                ],
            ],
        ];
    }

    public function calculatePenyelesaianTagihanPerusahaan($item, $personId = null)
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

        $latestTagihan = trackingTagihanPerusahaan::whereYear('tanggal_perkiraan_mulai', $tahun)->get();

        $totalTagihan = $latestTagihan->count();
        if ($totalTagihan <= 0) {
            return 0;
        }

        $tagihanSelesai = $latestTagihan->filter(fn ($row) => $this->tagihanSelesai($row))->count();

        return round(($tagihanSelesai / $totalTagihan) * 100, 1);
    }

    public function calculatePenyelesaianTagihanPerusahaanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = [
            'progress' => 0, 'gap' => 0, 'pie_chart' => ['above' => 0, 'below' => 0],
            'monthly_data' => [], 'daily_breakdown_per_month' => [],
            'monthly_progress' => [], 'daily_progress_per_month' => [],
        ];

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $emptyResponse;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $latestTagihan = trackingTagihanPerusahaan::with('tagihanPerusahaan')
            ->whereYear('tanggal_perkiraan_mulai', $tahun)
            ->orderBy('id', 'desc')
            ->get();

        $tanpaTglMulai = trackingTagihanPerusahaan::whereNull('tanggal_perkiraan_mulai')->count();

        $totalTagihan = $latestTagihan->count();

        if ($totalTagihan <= 0) {
            return $emptyResponse;
        }

        $tagihanSelesai = $latestTagihan->filter(fn ($row) => $this->tagihanSelesai($row))->count();

        $progress = round(($tagihanSelesai / $totalTagihan) * 100, 1);
        $nilaiTarget = (float) $detail->nilai_target;
        $gap = $progress < $nilaiTarget ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.') : 0;
        if ($gap === '') $gap = '0';

        $above = $tagihanSelesai;
        $below = max(0, $totalTagihan - $tagihanSelesai);

        $monthlyDataRaw = [];
        $dailyDataRaw = [];
        $perStatus = [];
        $daftarTagihan = [];

        foreach ($latestTagihan as $tagihan) {
            $isSelesai = $this->tagihanSelesai($tagihan);
            $st = trim((string) ($tagihan->status ?? '')) ?: '-';
            $tr = trim((string) ($tagihan->tracking ?? '')) ?: '-';
            $kombinasi = $st;
            $perStatus[$kombinasi] = ($perStatus[$kombinasi] ?? 0) + 1;

            $date = $tagihan->tanggal_perkiraan_mulai ? Carbon::parse($tagihan->tanggal_perkiraan_mulai) : null;
            $daftarTagihan[] = [
                'kegiatan'        => $tagihan->tagihanPerusahaan?->kegiatan ?? $tagihan->kegiatan,
                'tipe'            => $tagihan->tagihanPerusahaan?->tipe ?? $tagihan->tipe,
                'nominal'         => $tagihan->nominal,
                'due_date'        => Carbon::parse($tagihan->tanggal_perkiraan_selesai ?: $tagihan->tanggal_perkiraan_mulai)->format('Y-m-d'),
                'tracking'        => $tr,
                'keterangan'      => $tagihan->keterangan,
                'tanggal_selesai' => $tagihan->tanggal_selesai,
                'status'          => $st,
                'selesai'         => $isSelesai,
            ];

            if (!$date) {
                continue;
            }

            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyDataRaw[$monthKey]['total'] = ($monthlyDataRaw[$monthKey]['total'] ?? 0) + 1;
            $monthlyDataRaw[$monthKey]['selesai'] = ($monthlyDataRaw[$monthKey]['selesai'] ?? 0) + ($isSelesai ? 1 : 0);

            $dailyDataRaw[$monthKey][$dayKey]['total'] = ($dailyDataRaw[$monthKey][$dayKey]['total'] ?? 0) + 1;
            $dailyDataRaw[$monthKey][$dayKey]['selesai'] = ($dailyDataRaw[$monthKey][$dayKey]['selesai'] ?? 0) + ($isSelesai ? 1 : 0);
        }

        $monthlyAverages = [];
        $monthlyProgress = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        $perBulanRows = [];

        ksort($monthlyDataRaw);
        foreach ($monthlyDataRaw as $month => $data) {
            $total = $data['total'];
            $selesai = $data['selesai'];
            $rate = $total > 0 ? round(($selesai / $total) * 100, 1) : 0;
            $monthlyAverages[$month] = $rate;
            $monthlyProgress[$month] = $rate;
            $perBulanRows[] = [
                'bulan'   => $month,
                'total'   => $total,
                'selesai' => $selesai,
                'belum'   => $total - $selesai,
                'pct'     => $rate,
            ];
        }

        foreach ($dailyDataRaw as $month => $days) {
            foreach ($days as $day => $data) {
                $total = $data['total'];
                $selesai = $data['selesai'];
                $rate = $total > 0 ? round(($selesai / $total) * 100, 1) : 0;
                $dailyBreakdownPerMonth[$month][$day] = $rate;
                $dailyProgressPerMonth[$month][$day] = $rate;
            }
            ksort($dailyBreakdownPerMonth[$month]);
            ksort($dailyProgressPerMonth[$month]);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);
        arsort($perStatus);

        $perStatusRows = [];
        foreach ($perStatus as $komb => $jml) {
            $perStatusRows[] = [
                'kombinasi' => $komb,
                'jumlah'    => $jml,
                'persen'    => round(($jml / $totalTagihan) * 100, 1),
            ];
        }

        $kontrol = [
            ['kunci' => 'total_tagihan', 'a' => $totalTagihan, 'b' => array_sum(array_column($perBulanRows, 'total'))],
            ['kunci' => 'selesai_bulan', 'a' => $tagihanSelesai, 'b' => array_sum(array_column($perBulanRows, 'selesai'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($tagihanSelesai / $totalTagihan) * 100, 1)],
        ];
        $cek = [
            ['kunci' => 'belum_selesai', 'jumlah' => $below],
            ['kunci' => 'tanpa_tgl_mulai', 'jumlah' => $tanpaTglMulai],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'fin_tagihan',
                'data' => [
                    'tahun'          => $tahun,
                    'target'         => $nilaiTarget,
                    'progress'       => $progress,
                    'total_riwayat'  => $latestTagihan->count(),
                    'total'          => $totalTagihan,
                    'selesai'        => $above,
                    'belum'          => $below,
                    'per_bulan'      => $perBulanRows,
                    'per_status'     => $perStatusRows,
                    'daftar_tagihan' => $daftarTagihan,
                    'kontrol'        => $kontrol,
                    'cek'            => $cek,
                ],
            ],
        ];
    }

    public function calculateAkurasiPencatatanMasuk($item, $personId)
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

        $startOfYear = Carbon::create($tahun, 1, 1)->startOfDay();
        $endDate = $tahun === now()->year
            ? now()->endOfMonth()
            : Carbon::create($tahun, 12, 31)->endOfDay();

        $data = ApprovalPendapatan::whereBetween('tanggal_mulai', [$startOfYear, $endDate])->get();

        $total = $data->count();
        if ($total === 0) {
            return 0;
        }

        $sesuai = $data->filter(function ($row) {
            $pembayaran = (float) ($row->jumlah_pembayaran ?? 0);
            $ppn        = (float) ($row->PPN ?? 0);
            $pph        = (float) ($row->PPH ?? 0);
            $kotor      = (float) ($row->total_pemasukan_kotor ?? 0);

            if ($pembayaran === 0.0) {
                $totalDenganPajak = $pembayaran + $ppn + $pph;

                return abs($totalDenganPajak - $kotor) < 0.01
                    || abs($pembayaran - $kotor) < 0.01;
            }

            return optional($row->total_pemasukan_kotor) !== null;
        })->count();

        return round(($sesuai / $total) * 100, 1);
    }

    public function calculateAkurasiPencatatanMasukDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $startOfYear = Carbon::create($tahun, 1, 1)->startOfDay();
        $endDate = $tahun === now()->year
            ? now()->endOfMonth()
            : Carbon::create($tahun, 12, 31)->endOfDay();

        $data = ApprovalPendapatan::whereBetween('tanggal_mulai', [$startOfYear, $endDate])
            ->orderBy('tanggal_mulai', 'desc')
            ->get();

        $total = $data->count();
        if ($total === 0) {
            return $this->getDefaultDetailResponse();
        }

        $accurateCount = 0;
        $notAccurateCount = 0;
        $dailyResult = [];
        $perBulanRaw = [];
        $daftarTransaksi = [];
        $pembayaranNol = 0;
        $kotorNull = 0;
        $sumKotor = 0.0;
        $sumPpn = 0.0;
        $sumPph = 0.0;

        foreach ($data as $row) {
            $pembayaran = (float) ($row->jumlah_pembayaran ?? 0);
            $ppn        = (float) ($row->PPN ?? 0);
            $pph        = (float) ($row->PPH ?? 0);
            $kotor      = (float) ($row->total_pemasukan_kotor ?? 0);

            if ($row->total_pemasukan_kotor === null) {
                $kotorNull++;
            }

            if ($pembayaran === 0.0) {
                $pembayaranNol++;
                $totalDenganPajak = $pembayaran + $ppn + $pph;

                $isAkurat = abs($totalDenganPajak - $kotor) < 0.01
                    || abs($pembayaran - $kotor) < 0.01;
            } else {
                $isAkurat = optional($row->total_pemasukan_kotor) !== null;
            }

            $sumKotor += $kotor;
            $sumPpn += $ppn;
            $sumPph += $pph;

            $tgl = Carbon::parse($row->tanggal_mulai);
            $tanggalKey = $tgl->format('Y-m-d');
            $monthKey = $tgl->format('Y-m');
            $dailyResult[$tanggalKey][] = $isAkurat ? 1 : 0;

            $perBulanRaw[$monthKey] ??= ['total' => 0, 'akurat' => 0, 'kotor' => 0.0];
            $perBulanRaw[$monthKey]['total']++;
            if ($isAkurat) {
                $accurateCount++;
                $perBulanRaw[$monthKey]['akurat']++;
            } else {
                $notAccurateCount++;
            }
            $perBulanRaw[$monthKey]['kotor'] += $kotor;

            $daftarTransaksi[] = [
                'id'            => $row->id,
                'tanggal'       => $tanggalKey,
                'pembayaran'    => $pembayaran,
                'ppn'           => $ppn,
                'pph'           => $pph,
                'kotor'         => $row->total_pemasukan_kotor !== null ? $kotor : null,
                'akurat'        => $isAkurat,
            ];
        }

        $progress = round(($accurateCount / $total) * 100, 1);
        $nilaiTarget = (float) $detail->nilai_target;

        $gap = $progress < $nilaiTarget
            ? rtrim(rtrim(sprintf('%.1f', abs($progress - $nilaiTarget)), '0'), '.')
            : 0;
        if ($gap === '') $gap = '0';

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyResult as $dateStr => $values) {
            $monthKey = Carbon::parse($dateStr)->format('Y-m');
            $avg = round((array_sum($values) / count($values)) * 100, 1);

            $monthlyData[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dateStr] = $avg;
            $dailyProgressPerMonth[$monthKey][$dateStr] = $avg;
        }

        $monthlyAverages = [];
        foreach ($monthlyData as $month => $values) {
            $monthlyAverages[$month] = round(array_sum($values) / count($values), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);
        ksort($perBulanRaw);

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            ksort($dailyBreakdownPerMonth[$month]);
        }
        foreach ($dailyProgressPerMonth as $month => $days) {
            ksort($dailyProgressPerMonth[$month]);
        }

        $perBulanRows = [];
        foreach ($perBulanRaw as $mk => $v) {
            $perBulanRows[] = [
                'bulan'  => $mk,
                'total'  => $v['total'],
                'akurat' => $v['akurat'],
                'tidak'  => $v['total'] - $v['akurat'],
                'kotor'  => $v['kotor'],
                'pct'    => $v['total'] > 0 ? round(($v['akurat'] / $v['total']) * 100, 1) : 0,
            ];
        }

        $kontrol = [
            ['kunci' => 'total_transaksi', 'a' => $total, 'b' => array_sum(array_column($perBulanRows, 'total'))],
            ['kunci' => 'akurat_bulan', 'a' => $accurateCount, 'b' => array_sum(array_column($perBulanRows, 'akurat'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($accurateCount / $total) * 100, 1)],
        ];
        $cek = [
            ['kunci' => 'tidak_akurat', 'jumlah' => $notAccurateCount],
            ['kunci' => 'pembayaran_nol', 'jumlah' => $pembayaranNol],
            ['kunci' => 'kotor_kosong', 'jumlah' => $kotorNull],
        ];

        return [
            'progress'                  => $progress,
            'gap'                       => $gap,
            'pie_chart'                 => ['above' => $accurateCount, 'below' => $notAccurateCount],
            'monthly_data'              => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress'          => $monthlyAverages,
            'daily_progress_per_month'  => $dailyProgressPerMonth,
            'analisis'                  => [
                'tipe' => 'fin_akurasi_masuk',
                'data' => [
                    'tahun'           => $tahun,
                    'target'          => $nilaiTarget,
                    'progress'        => $progress,
                    'total'           => $total,
                    'akurat'          => $accurateCount,
                    'tidak_akurat'    => $notAccurateCount,
                    'total_kotor'     => $sumKotor,
                    'total_ppn'       => $sumPpn,
                    'total_pph'       => $sumPph,
                    'per_bulan'       => $perBulanRows,
                    'daftar'          => $daftarTransaksi,
                    'kontrol'         => $kontrol,
                    'cek'             => $cek,
                ],
            ],
        ];
    }
}