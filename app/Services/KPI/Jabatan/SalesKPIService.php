<?php

namespace App\Services\KPI\Jabatan;

use App\Models\ApprovalPendapatanSales;
use App\Models\karyawan;
use App\Models\detailPersonKPI;
use App\Models\targetKPI;
use App\Models\target as ModelsTarget;
use App\Models\TargetPenjualan;
use App\Models\User;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SalesKPIService
{
    use KPIDefaultResponseTrait;

    public function calculateTargetPenjualanTahunan($item, $personId)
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

        $query = ApprovalPendapatanSales::where('status', 'valid')->whereYear('tanggal_mulai', $tahun);
        $targetPersonal = 0.0;

        if ($personId !== null) {
            $karyawanData = karyawan::find($personId);
            if (!$karyawanData || !$karyawanData->kode_karyawan) {
                return 0;
            }
            $kode = $karyawanData->kode_karyawan;
            $query->whereHas('rkm', fn($q) => $q->where('sales_key', $kode));

            $kandidat = array_values(array_filter([$kode, User::where('id', $personId)->value('id_sales')]));
            $targetPersonal = (float) (TargetPenjualan::where('tahun', $tahun)->whereIn('id_sales', $kandidat)->value('nilai_target') ?? 0);
            if ($targetPersonal <= 0) {
                $targetPersonal = (float) (detailPersonKPI::where('detailTargetKey', $detail->id)->where('id_karyawan', $personId)->value('presentase_kemampuan') ?? 0);
            }
        }

        $totalSales = (float) ($query->selectRaw('SUM(CAST(harga_net AS UNSIGNED) * CAST(pax AS UNSIGNED)) as total')->value('total') ?? 0);

        if ($detail->tipe_target === 'rupiah') {
            return round($totalSales, 1);
        }

        $dataTargetGM = targetKPI::with('detailTargetKPI')
            ->whereHas('dataTarget', fn($q) => $q->where('asistant_route', 'pemasukan kotor'))
            ->whereYear('created_at', $tahun)
            ->first()
            ?? targetKPI::with('detailTargetKPI')
                ->whereHas('dataTarget', fn($q) => $q->where('asistant_route', 'pemasukan kotor'))
                ->first();

        $targetGM = (float) ($dataTargetGM?->detailTargetKPI->first()?->nilai_target ?? ModelsTarget::where('quartal', 'All')->first()?->target ?? 0);
        $target = $targetPersonal > 0 ? $targetPersonal : $targetGM;

        return $target > 0 ? round(($totalSales / $target) * 100, 1) : 0;
    }

    public function calculateTargetPenjualanTahunanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $kosong = array_merge($this->getDefaultDetailResponse(), [
            'triwulan_data' => [],
            'sales_performance' => null,
        ]);

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $kosong;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $kosong;
        }

        $pakaiRupiah = $detail->tipe_target === 'rupiah';

        $karyawanData = $personId !== null ? karyawan::find($personId) : null;
        $kodeKaryawan = $karyawanData?->kode_karyawan;

        $query = ApprovalPendapatanSales::with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
            ->where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun);

        $queryBelumValid = ApprovalPendapatanSales::with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
            ->where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
            ->whereYear('tanggal_mulai', $tahun);

        if ($personId !== null) {
            $query->whereHas('rkm', fn($q) => $q->where('sales_key', $kodeKaryawan));
            $queryBelumValid->whereHas('rkm', fn($q) => $q->where('sales_key', $kodeKaryawan));
        }

        $approvals = ($personId !== null && !$kodeKaryawan) ? collect() : $query->get();
        $belumValid = ($personId !== null && !$kodeKaryawan) ? collect() : $queryBelumValid->get();

        $targetPersonal = 0.0;
        $sumberTarget = 'gm';
        if ($personId !== null) {
            $kandidat = array_values(array_filter([$kodeKaryawan, User::where('id', $personId)->value('id_sales')]));
            $targetPersonal = (float) (TargetPenjualan::where('tahun', $tahun)->whereIn('id_sales', $kandidat)->value('nilai_target') ?? 0);
            if ($targetPersonal > 0) {
                $sumberTarget = 'laporan';
            } else {
                $targetPersonal = (float) (detailPersonKPI::where('detailTargetKey', $detail->id)->where('id_karyawan', $personId)->value('presentase_kemampuan') ?? 0);
                if ($targetPersonal > 0) {
                    $sumberTarget = 'manual';
                }
            }
        }

        $dataTargetGM = targetKPI::with('detailTargetKPI')
            ->whereHas('dataTarget', fn($q) => $q->where('asistant_route', 'pemasukan kotor'))
            ->whereYear('created_at', $tahun)
            ->first()
            ?? targetKPI::with('detailTargetKPI')
                ->whereHas('dataTarget', fn($q) => $q->where('asistant_route', 'pemasukan kotor'))
                ->first();

        $targetGM = (float) ($dataTargetGM?->detailTargetKPI->first()?->nilai_target ?? ModelsTarget::where('quartal', 'All')->first()?->target ?? 0);
        $targetEfektif = $targetPersonal > 0 ? $targetPersonal : $targetGM;

        $totalSales = 0;
        $totalPax = 0;
        $dailyBreakdownPerMonth = [];
        $monthlyDataTemp = [];
        $triwulanDataTemp = [1 => 0, 2 => 0, 3 => 0, 4 => 0];
        $perBulanTrx = [];
        $perSales = [];
        $perMateri = [];
        $transaksi = [];

        foreach ($approvals as $row) {
            $kotor = (float) $row->harga_net * (int) $row->pax;
            $date = Carbon::parse($row->tanggal_mulai);
            $monthKey = $date->format('Y-m');
            $dateKey = $date->format('Y-m-d');

            $totalSales += $kotor;
            $totalPax += (int) $row->pax;
            $dailyBreakdownPerMonth[$monthKey][$dateKey] = ($dailyBreakdownPerMonth[$monthKey][$dateKey] ?? 0) + $kotor;
            $monthlyDataTemp[$monthKey] = ($monthlyDataTemp[$monthKey] ?? 0) + $kotor;
            $perBulanTrx[$monthKey] = ($perBulanTrx[$monthKey] ?? 0) + 1;
            $triwulanDataTemp[(int) ceil($date->month / 3)] += $kotor;

            $salesKey = $row->rkm?->sales_key ?? '-';
            $namaSales = $row->rkm?->sales?->nama_lengkap ?? $salesKey;
            $perSales[$salesKey] ??= ['nama' => $namaSales, 'revenue' => 0, 'transaksi' => 0, 'pax' => 0];
            $perSales[$salesKey]['revenue'] += $kotor;
            $perSales[$salesKey]['transaksi']++;
            $perSales[$salesKey]['pax'] += (int) $row->pax;

            $namaMateri = $row->dataMateri?->nama_materi ?? 'Materi tidak diketahui';
            $perMateri[$namaMateri] ??= ['nama' => $namaMateri, 'nilai' => 0, 'transaksi' => 0, 'pax' => 0];
            $perMateri[$namaMateri]['nilai'] += $kotor;
            $perMateri[$namaMateri]['transaksi']++;
            $perMateri[$namaMateri]['pax'] += (int) $row->pax;

            $transaksi[] = [
                'tanggal' => $dateKey,
                'materi' => $namaMateri,
                'perusahaan' => $row->dataPerusahaan?->nama_perusahaan ?? null,
                'sales' => $namaSales,
                'pax' => (int) $row->pax,
                'harga' => (float) $row->harga_net,
                'kotor' => $kotor,
            ];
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

        $progressRupiah = round($totalSales, 1);
        $progressPersen = $targetEfektif > 0 ? round(($totalSales / $targetEfektif) * 100, 1) : 0;
        $progress = $pakaiRupiah ? $progressRupiah : $progressPersen;
        $tercapai = $pakaiRupiah ? $totalSales >= $nilaiTarget : $progressPersen >= $nilaiTarget;
        $gap = min(0, $progress - $nilaiTarget);

        $monthlyProgress = [];
        foreach ($monthlyData as $month => $value) {
            $monthlyProgress[$month] = $pakaiRupiah ? $value : ($targetEfektif > 0 ? round(($value / $targetEfektif) * 100, 1) : 0);
        }

        $dailyProgressPerMonth = [];
        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $value) {
                $dailyProgressPerMonth[$month][$day] = $pakaiRupiah ? $value : ($targetEfektif > 0 ? round(($value / $targetEfektif) * 100, 1) : 0);
            }
        }

        $salesPerformance = null;
        $allSalesData = null;

        if ($personId === null) {
            $allKaryawan = karyawan::where('status_aktif', '1')
                ->whereIn('jabatan', ['Sales', 'Sales Executive', 'Account Manager'])
                ->whereNotNull('kode_karyawan')
                ->where('kode_karyawan', 'NOT LIKE', 'OL%')
                ->whereNotNull('nip')
                ->get();

            $idSalesUser = User::whereIn('id', $allKaryawan->pluck('id'))->pluck('id_sales', 'id');
            $targetLaporan = TargetPenjualan::where('tahun', $tahun)->pluck('nilai_target', 'id_sales');
            $detailPersons = detailPersonKPI::where('id_target', $itemDetail->id)
                ->whereIn('id_karyawan', $allKaryawan->pluck('id'))
                ->get()
                ->keyBy('id_karyawan');

            $allSalesData = [];
            foreach ($allKaryawan as $k) {
                $salesKey = $k->kode_karyawan;
                $salesRevenue = (float) ($perSales[$salesKey]['revenue'] ?? 0);
                $detailPerson = $detailPersons->get($k->id);

                $targetLap = $targetLaporan[$salesKey] ?? $targetLaporan[$idSalesUser[$k->id] ?? ''] ?? null;
                $dariLaporan = $targetLap !== null && (float) $targetLap > 0;
                $targetSales = $dariLaporan ? (float) $targetLap : (float) ($detailPerson?->presentase_kemampuan ?? 0);
                $percentage = $targetSales > 0 ? ($salesRevenue / $targetSales) * 100 : 0;

                $allSalesData[] = [
                    'kode_karyawan' => (string) $salesKey,
                    'nama' => (string) ($k->nama_lengkap ?? $salesKey),
                    'revenue' => (float) number_format($salesRevenue, 1, '.', ''),
                    'id_detailPerson' => $detailPerson?->id,
                    'presentase_kemampuan' => (float) number_format($targetSales, 1, '.', ''),
                    'target_dari_laporan' => $dariLaporan,
                    'percentage' => (float) number_format($percentage, 1, '.', ''),
                    'status' => ($targetSales > 0 && $salesRevenue >= $targetSales) ? 'achieved' : 'pending',
                    'transaksi' => (int) ($perSales[$salesKey]['transaksi'] ?? 0),
                ];
            }

            usort($allSalesData, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
            $salesPerformance = ['type' => 'all', 'data' => $allSalesData];
        } else {
            $detailPerson = detailPersonKPI::where('detailTargetKey', $detail->id)->where('id_karyawan', $personId)->first()
                ?? detailPersonKPI::where('id_target', $itemDetail->id)->where('id_karyawan', $personId)->first();
            $percentage = $targetPersonal > 0 ? ($totalSales / $targetPersonal) * 100 : 0;

            $salesPerformance = [
                'type' => 'individual',
                'data' => [
                    'kode_karyawan' => (string) $kodeKaryawan,
                    'nama' => (string) ($karyawanData?->nama_lengkap ?? ''),
                    'revenue' => (float) number_format($totalSales, 1, '.', ''),
                    'id_detailPerson' => $detailPerson?->id,
                    'presentase_kemampuan' => (float) number_format($targetPersonal, 1, '.', ''),
                    'target_dari_laporan' => $sumberTarget === 'laporan',
                    'percentage' => (float) number_format($percentage, 1, '.', ''),
                    'status' => ($targetPersonal > 0 && $totalSales >= $targetPersonal) ? 'achieved' : 'pending',
                ],
            ];
        }

        $bulanBerjalan = $tahun < now()->year ? 12 : ($tahun == now()->year ? now()->month : 0);

        $perBulan = [];
        foreach ($monthlyDataTemp as $key => $nilai) {
            $perBulan[$key] = ['nilai' => $nilai, 'transaksi' => $perBulanTrx[$key] ?? 0];
        }
        ksort($perBulan);

        usort($transaksi, fn($a, $b) => $b['kotor'] <=> $a['kotor']);
        uasort($perMateri, fn($a, $b) => $b['nilai'] <=> $a['nilai']);

        $listBelumValid = [];
        foreach ($belumValid->sortByDesc(fn($r) => (float) $r->harga_net * (int) $r->pax)->take(10) as $r) {
            $listBelumValid[] = [
                'tanggal' => Carbon::parse($r->tanggal_mulai)->format('Y-m-d'),
                'materi' => $r->dataMateri?->nama_materi ?? null,
                'perusahaan' => $r->dataPerusahaan?->nama_perusahaan ?? null,
                'sales' => $r->rkm?->sales?->nama_lengkap ?? null,
                'nilai' => (float) $r->harga_net * (int) $r->pax,
            ];
        }

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => (float) number_format($gap, 1, '.', ''),
            'dataManual' => ['manual_document' => $detail->manual_document ?? null],
            'pie_chart' => ['above' => $tercapai ? 1 : 0, 'below' => $tercapai ? 0 : 1],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'triwulan_data' => $triwulanData,
            'sales_performance' => $salesPerformance,
            'analisis' => [
                'tipe' => 'target_penjualan',
                'data' => [
                    'tahun' => $tahun,
                    'target_efektif' => $targetEfektif,
                    'target_gm' => $targetGM,
                    'sumber_target' => $sumberTarget,
                    'total_sales' => $totalSales,
                    'total_pax' => $totalPax,
                    'jumlah_transaksi' => $approvals->count(),
                    'bulan_berjalan' => $bulanBerjalan,
                    'untuk_person' => $personId !== null,
                    'nama_orang' => $karyawanData?->nama_lengkap ?? '-',
                    'kode_karyawan' => $kodeKaryawan,
                    'per_bulan' => $perBulan,
                    'transaksi' => array_slice($transaksi, 0, 10),
                    'per_materi' => array_slice(array_values($perMateri), 0, 8),
                    'per_sales' => $allSalesData,
                    'belum_valid' => [
                        'jumlah' => $belumValid->count(),
                        'nilai' => $belumValid->sum(fn($r) => (float) $r->harga_net * (int) $r->pax),
                        'list' => $listBelumValid,
                    ],
                ],
            ],
        ]);
    }

    public function calculateBiayaAkuisisiClient($item, $personId)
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

        $query = ApprovalPendapatanSales::where('status', 'valid')->whereYear('tanggal_mulai', $tahun);

        if ($personId !== null) {
            $karyawanData = karyawan::find($personId);
            if (!$karyawanData || !$karyawanData->kode_karyawan) {
                return 0;
            }
            $kode = $karyawanData->kode_karyawan;
            $query->whereHas('rkm', fn($q) => $q->where('sales_key', $kode));
        }

        $data = $query->get();
        if ($data->isEmpty()) {
            return 0;
        }

        $lolos = 0;
        foreach ($data as $row) {
            $kotor = (float) $row->harga_net * (int) $row->pax;
            $biaya = (float) ($row->total_pa + $row->oleh_oleh + $row->entertainment + $row->total_cashback + $row->total_uang_saku + $row->total_akomodasi + $row->biaya_transport);
            if ($biaya <= 0 || ($kotor > 0 && ($biaya / $kotor) * 100 <= 10)) {
                $lolos++;
            }
        }

        return round(($lolos / $data->count()) * 100, 2);
    }

    public function calculateBiayaAkuisisiClientDetail($itemDetail, $personId = null)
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

        $batas = 10;

        $karyawanData = $personId !== null ? karyawan::find($personId) : null;
        $kodeKaryawan = $karyawanData?->kode_karyawan;

        $query = ApprovalPendapatanSales::with(['rkm.sales', 'dataMateri', 'dataPerusahaan'])
            ->where('status', 'valid')
            ->whereYear('tanggal_mulai', $tahun);
        $queryBelumValid = ApprovalPendapatanSales::where(fn($q) => $q->where('status', '!=', 'valid')->orWhereNull('status'))
            ->whereYear('tanggal_mulai', $tahun);

        if ($personId !== null) {
            $query->whereHas('rkm', fn($q) => $q->where('sales_key', $kodeKaryawan));
            $queryBelumValid->whereHas('rkm', fn($q) => $q->where('sales_key', $kodeKaryawan));
        }

        $data = ($personId !== null && !$kodeKaryawan) ? collect() : $query->get();
        $jumlahBelumValid = ($personId !== null && !$kodeKaryawan) ? 0 : $queryBelumValid->count();

        $totalCount = $data->count();
        $achieve = 0;
        $sumKotor = 0;
        $sumBiaya = 0;
        $totalKomp = [];
        $totalPerMonth = [];
        $achievedPerMonth = [];
        $totalPerDay = [];
        $achievedPerDay = [];
        $perSales = [];
        $melewati = [];
        $kotorNol = 0;

        foreach ($data as $row) {
            $date = Carbon::parse($row->tanggal_mulai);
            $dateKey = $date->format('Y-m-d');
            $monthKey = $date->format('Y-m');

            $kotor = (float) $row->harga_net * (int) $row->pax;
            $komp = [
                'total_pa' => (float) $row->total_pa,
                'oleh_oleh' => (float) $row->oleh_oleh,
                'entertainment' => (float) $row->entertainment,
                'cashback' => (float) $row->total_cashback,
                'uang_saku' => (float) $row->total_uang_saku,
                'akomodasi' => (float) $row->total_akomodasi,
                'transportasi' => (float) $row->biaya_transport,
            ];
            $biaya = array_sum($komp);
            foreach ($komp as $nama => $v) {
                $totalKomp[$nama] = ($totalKomp[$nama] ?? 0) + $v;
            }

            $persen = $kotor > 0 ? ($biaya / $kotor) * 100 : 0;
            $isLolos = $biaya <= 0 || ($kotor > 0 && $persen <= $batas);

            $sumKotor += $kotor;
            $sumBiaya += $biaya;
            if ($kotor <= 0) {
                $kotorNol++;
            }

            $totalPerMonth[$monthKey] = ($totalPerMonth[$monthKey] ?? 0) + 1;
            $totalPerDay[$monthKey][$dateKey] = ($totalPerDay[$monthKey][$dateKey] ?? 0) + 1;
            $achievedPerMonth[$monthKey] = $achievedPerMonth[$monthKey] ?? 0;
            $achievedPerDay[$monthKey][$dateKey] = $achievedPerDay[$monthKey][$dateKey] ?? 0;

            $salesKey = $row->rkm?->sales_key ?? '-';
            $namaSales = $row->rkm?->sales?->nama_lengkap ?? $salesKey;
            $perSales[$salesKey] ??= ['nama' => $namaSales, 'transaksi' => 0, 'lolos' => 0, 'kotor' => 0, 'biaya' => 0];
            $perSales[$salesKey]['transaksi']++;
            $perSales[$salesKey]['kotor'] += $kotor;
            $perSales[$salesKey]['biaya'] += $biaya;

            if ($isLolos) {
                $achieve++;
                $achievedPerMonth[$monthKey]++;
                $achievedPerDay[$monthKey][$dateKey]++;
                $perSales[$salesKey]['lolos']++;
            } else {
                $urut = $komp;
                arsort($urut);
                $komponenTerbesar = array_key_first($urut);
                $melewati[] = [
                    'tanggal' => $dateKey,
                    'materi' => $row->dataMateri?->nama_materi ?? null,
                    'perusahaan' => $row->dataPerusahaan?->nama_perusahaan ?? null,
                    'sales' => $namaSales,
                    'kotor' => $kotor,
                    'biaya' => $biaya,
                    'persen' => $kotor > 0 ? $persen : 100,
                    'penyebab' => $kotor > 0 ? $komponenTerbesar : null,
                    'penyebab_nilai' => $kotor > 0 ? $komp[$komponenTerbesar] : 0,
                ];
            }
        }

        $progress = $totalCount > 0 ? round(($achieve / $totalCount) * 100, 2) : 0;

        $monthlyData = [];
        $monthlyProgress = [];
        foreach ($totalPerMonth as $month => $total) {
            $monthlyData[$month] = $achievedPerMonth[$month];
            $monthlyProgress[$month] = $total > 0 ? round(($achievedPerMonth[$month] / $total) * 100, 2) : 0;
        }
        ksort($monthlyData);
        ksort($monthlyProgress);

        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        foreach ($totalPerDay as $month => $days) {
            foreach ($days as $date => $total) {
                $dailyBreakdownPerMonth[$month][$date] = $achievedPerDay[$month][$date];
                $dailyProgressPerMonth[$month][$date] = $total > 0 ? round(($achievedPerDay[$month][$date] / $total) * 100, 2) : 0;
            }
        }
        ksort($dailyBreakdownPerMonth);

        $gapRaw = ($progress > $nilaiTarget) ? 0 : ($progress - $nilaiTarget);
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        $gap = $gap === '' || $gap === '-' ? '0' : $gap;

        $jumlahMelewati = $totalCount - $achieve;

        $perBulan = [];
        foreach ($totalPerMonth as $month => $total) {
            $perBulan[$month] = ['total' => $total, 'lolos' => $achievedPerMonth[$month]];
        }
        ksort($perBulan);

        usort($melewati, fn($a, $b) => $b['persen'] <=> $a['persen']);
        uasort($perSales, fn($a, $b) => $b['transaksi'] <=> $a['transaksi']);

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => round($progress, 1),
            'gap' => $gap,
            'pie_chart' => ['above' => $achieve, 'below' => max(0, $jumlahMelewati)],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'biaya_akuisisi_client',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'batas' => $batas,
                    'progress' => $progress,
                    'total' => $totalCount,
                    'berhasil' => $achieve,
                    'melewati' => $jumlahMelewati,
                    'sum_kotor' => $sumKotor,
                    'sum_biaya' => $sumBiaya,
                    'kotor_nol' => $kotorNol,
                    'belum_valid' => $jumlahBelumValid,
                    'untuk_person' => $personId !== null,
                    'nama_orang' => $karyawanData?->nama_lengkap ?? '-',
                    'kode_karyawan' => $kodeKaryawan,
                    'komponen' => $totalKomp,
                    'per_bulan' => $perBulan,
                    'per_sales' => array_values($perSales),
                    'melewati_list' => array_slice($melewati, 0, 15),
                ],
            ],
        ]);
    }
    public function calculatePeningkatanKemampuanKompetensiSales($item, $personId)
    {
        $nilaiUkur = 90;
        $jabatanSales = ['Sales', 'SPV Sales', 'Adm Sales'];

        $allowedUsernames = User::whereIn('jabatan', $jabatanSales)
            ->whereNotNull('username')
            ->pluck('username')
            ->map(fn($username) => strtolower(trim($username)))
            ->toArray();

        if (empty($allowedUsernames)) return 0;

        $response = Http::get('https://inixcoffee.inixindobdg.co.id/api/moodle-grades-sharingknowledge');
        if (!$response->successful()) {
            return 0;
        }

        $dataKnowledge = json_decode($response->body(), true);
        if (json_last_error() !== JSON_ERROR_NONE || !isset($dataKnowledge['data']['data'])) {
            return 0;
        }

        $collection = collect($dataKnowledge['data']['data'])->map(function ($row) {
            if (isset($row['username'])) {
                $row['username'] = strtolower(trim($row['username']));
            }
            return $row;
        });

        if ($personId !== null) {
            $userLogin = User::find($personId);
            if (!$userLogin || empty($userLogin->username)) return 0;

            $loginUsername = strtolower(trim($userLogin->username));
            if (!in_array($loginUsername, $allowedUsernames)) return 0;

            $filteredData = $collection->where('username', $loginUsername);
        } else {
            $filteredData = $collection->whereIn('username', $allowedUsernames);
        }

        $totalPenilaian = $filteredData->count();
        if ($totalPenilaian === 0) return 0;

        $totalMelebihiNilaiUkur = $filteredData->filter(fn($row) => (float) ($row['score'] ?? 0) > $nilaiUkur)->count();
        $progress = ($totalMelebihiNilaiUkur / $totalPenilaian) * 100;

        return round($progress, 2);
    }

    public function calculatePeningkatanKemampuanKompetensiSalesDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (!$detail || !is_numeric($detail->detail_jangka) || !is_numeric($detail->nilai_target)) {
            return $this->getDefaultDetailResponse();
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;
        $nilaiUkur = 90;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $jabatanSales = ['Sales', 'SPV Sales', 'Adm Sales'];
        $allowedUsernames = User::whereIn('jabatan', $jabatanSales)
            ->whereNotNull('username')
            ->pluck('username')
            ->map(fn($username) => strtolower(trim($username)))
            ->toArray();

        if (empty($allowedUsernames)) {
            return $this->getDefaultDetailResponse();
        }

        $loginUsername = null;
        if ($personId !== null) {
            $userLogin = User::find($personId);
            if (!$userLogin || empty($userLogin->username)) {
                return $this->getDefaultDetailResponse();
            }
            $loginUsername = strtolower(trim($userLogin->username));
            if (!in_array($loginUsername, $allowedUsernames)) {
                return $this->getDefaultDetailResponse();
            }
        }

        try {
            $response = Http::get('https://inixcoffee.inixindobdg.co.id/api/moodle-grades-sharingknowledge');
            if (!$response->successful()) {
                return $this->getDefaultDetailResponse();
            }
            $dataKnowledge = json_decode($response->body(), true);
        } catch (\Exception $e) {
            return $this->getDefaultDetailResponse();
        }

        $moodleData = $dataKnowledge['data']['data'] ?? null;
        if (empty($moodleData) || !is_array($moodleData)) {
            return $this->getDefaultDetailResponse();
        }

        $totalPenilaian = 0;
        $totalMelebihiNilaiUkur = 0;
        $monthlyDataTemp = [];
        $dailyBreakdownPerMonth = [];

        foreach ($moodleData as $data) {
            if (empty($data['username'])) continue;

            $usernameData = strtolower(trim($data['username']));
            $dateString = $data['activity_submitted_at'] ?? $data['activity_created_at'] ?? null;

            $isValidUser = false;
            if ($personId !== null) {
                if ($usernameData === $loginUsername) $isValidUser = true;
            } else {
                if (in_array($usernameData, $allowedUsernames)) $isValidUser = true;
            }

            if ($isValidUser && $dateString) {
                $date = Carbon::parse($dateString);
                if ($date->year === $tahun) {
                    $totalPenilaian++;
                    $score = (float) ($data['score'] ?? 0);

                    if ($score > $nilaiUkur) {
                        $totalMelebihiNilaiUkur++;
                        $monthKey = $date->format('Y-m');
                        $dateKey = $date->format('Y-m-d');

                        $monthlyDataTemp[$monthKey] = ($monthlyDataTemp[$monthKey] ?? 0) + 1;
                        $dailyBreakdownPerMonth[$monthKey][$dateKey] = ($dailyBreakdownPerMonth[$monthKey][$dateKey] ?? 0) + 1;
                    }
                }
            }
        }

        if ($totalPenilaian === 0) {
            return $this->getDefaultDetailResponse();
        }

        $progress = round(($totalMelebihiNilaiUkur / $totalPenilaian) * 100, 2);
        $gap = 0;
        if ($progress <= $nilaiTarget) {
            $gapRaw = $progress - $nilaiTarget;
            $gap = rtrim(rtrim(sprintf('%.2f', $gapRaw), '0'), '.');
        }

        $monthlyData = [];
        foreach ($monthlyDataTemp as $month => $total) {
            $monthlyData[$month] = round($total, 1);
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);

        $monthlyProgress = [];
        foreach ($monthlyData as $month => $value) {
            $monthlyProgress[$month] = $nilaiTarget > 0 ? round(($value / $nilaiTarget) * 100, 2) : 0;
        }

        $dailyProgressPerMonth = [];
        foreach ($dailyBreakdownPerMonth as $month => $days) {
            ksort($dailyBreakdownPerMonth[$month]);
            foreach ($days as $date => $value) {
                $dailyProgressPerMonth[$month][$date] = $nilaiTarget > 0 ? round(($value / $nilaiTarget) * 100, 2) : 0;
            }
        }

        return array_merge($this->getDefaultDetailResponse(), [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $totalMelebihiNilaiUkur,
                'below' => $totalPenilaian - $totalMelebihiNilaiUkur
            ],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
        ]);
    }
}