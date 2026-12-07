<?php

namespace App\Services\KPI\Jabatan;

use App\Models\AbsensiKaryawan;
use App\Models\AdministrasiKaryawan;
use App\Models\karyawan;
use App\Models\Kegiatan;
use App\Models\LogGaji;
use App\Models\Pelamar;
use App\Models\PerhitunganTunjanganHR;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class HRDKPIService
{
    use KPIDefaultResponseTrait;

    private const BOBOT_KOMPONEN = 25;

    public function calculatePelaksanaanKegiatanKaryawan($item, $personId = null)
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

        $kegiatans = Kegiatan::select('id', 'id_peserta', 'waktu_kegiatan')->whereYear('created_at', $tahun)->get();

        $totalKegiatan = $kegiatans->count();
        if ($totalKegiatan == 0) {
            return 0;
        }
        $totalKehadiranValid = 0;

        foreach ($kegiatans as $kegiatan) {
            $pesertaIds = is_array($kegiatan->id_peserta) ? $kegiatan->id_peserta : json_decode($kegiatan->id_peserta, true);

            if (empty($pesertaIds)) {
                continue;
            }

            $jumlahPeserta = count($pesertaIds);

            $tanggalKegiatan = Carbon::parse($kegiatan->waktu_kegiatan);
            $startOfDay = $tanggalKegiatan->copy()->startOfDay();
            $endOfDay = $tanggalKegiatan->copy()->endOfDay();

            $jumlahHadir = AbsensiKaryawan::whereIn('id_karyawan', $pesertaIds)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->where('keterangan', 'Masuk')
                ->count();

            $persentase = ($jumlahHadir / $jumlahPeserta) * 100;

            if ($persentase >= 80) {
                $totalKehadiranValid++;
            }
        }

        $progress = ($totalKehadiranValid / $totalKegiatan) * 100;

        return round($progress, 1);
    }

    public function calculatePelaksanaanKegiatanKaryawanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (is_null($detail) || !$detail->detail_jangka) {
            return $this->getDefaultDetailResponse();
        }

        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $startOfYear = Carbon::create($tahun, 1, 1)->startOfDay();
        $endOfYear = Carbon::create($tahun, 12, 31)->endOfDay();

        $kegiatans = Kegiatan::select('id', 'nama_kegiatan', 'id_peserta', 'waktu_kegiatan', 'created_at', 'tipe')
            ->whereBetween('created_at', [$startOfYear, $endOfYear])
            ->get();

        $totalKegiatan = $kegiatans->count();
        $totalKehadiranValid = 0;

        $dailyAverages = [];
        $aboveCount = 0;
        $belowCount = 0;

        $rows = [];
        $tanpaPesertaList = [];
        $perKaryawan = [];
        $perBulanKegiatan = [];
        $absensiGanda = 0;
        $tanpaWaktu = 0;
        $bedaTahun = 0;
        $tipeLain = 0;

        foreach ($kegiatans as $kegiatan) {
            if (empty($kegiatan->waktu_kegiatan)) {
                ++$tanpaWaktu;
            } elseif (Carbon::parse($kegiatan->waktu_kegiatan)->year !== $tahun) {
                ++$bedaTahun;
            }

            if ($kegiatan->tipe !== 'kegiatan') {
                ++$tipeLain;
            }

            $pesertaIds = is_array($kegiatan->id_peserta) ? $kegiatan->id_peserta : json_decode($kegiatan->id_peserta, true);

            $tanggalKegiatan = Carbon::parse($kegiatan->waktu_kegiatan);

            if (empty($pesertaIds)) {
                $tanpaPesertaList[] = [
                    'nama' => $kegiatan->nama_kegiatan ?: '-',
                    'tanggal' => $tanggalKegiatan->format('Y-m-d'),
                ];

                continue;
            }

            $pesertaInt = array_map('intval', $pesertaIds);
            $jumlahPeserta = count($pesertaInt);

            $startOfDay = $tanggalKegiatan->copy()->startOfDay();
            $endOfDay = $tanggalKegiatan->copy()->endOfDay();

            $absen = AbsensiKaryawan::whereIn('id_karyawan', $pesertaInt)
                ->whereBetween('created_at', [$startOfDay, $endOfDay])
                ->where('keterangan', 'Masuk')
                ->get(['id_karyawan']);

            $jumlahHadir = $absen->count();
            $hadirIds = $absen->pluck('id_karyawan')->map(fn ($v) => (int) $v)->unique()->values()->all();
            $hadirFlip = array_flip($hadirIds);

            if ($jumlahHadir > count($hadirIds)) {
                ++$absensiGanda;
            }

            $persentase = ($jumlahHadir / $jumlahPeserta) * 100;
            $lolos = $persentase >= 80;

            $tanggalKey = $tanggalKegiatan->format('Y-m-d');
            $dailyAverages[$tanggalKey] = round($persentase, 1);

            if ($lolos) {
                ++$totalKehadiranValid;
                ++$aboveCount;
            } else {
                ++$belowCount;
            }

            foreach ($pesertaInt as $pid) {
                $perKaryawan[$pid]['diundang'] = ($perKaryawan[$pid]['diundang'] ?? 0) + 1;
                $perKaryawan[$pid]['hadir'] = ($perKaryawan[$pid]['hadir'] ?? 0) + (isset($hadirFlip[$pid]) ? 1 : 0);
            }

            $bulanKey = $tanggalKegiatan->format('Y-m');
            $perBulanKegiatan[$bulanKey] = [
                'total' => ($perBulanKegiatan[$bulanKey]['total'] ?? 0) + 1,
                'lolos' => ($perBulanKegiatan[$bulanKey]['lolos'] ?? 0) + ($lolos ? 1 : 0),
                'jumlah_persen' => ($perBulanKegiatan[$bulanKey]['jumlah_persen'] ?? 0) + $persentase,
            ];

            $rows[] = [
                'nama' => $kegiatan->nama_kegiatan ?: '-',
                'tanggal' => $tanggalKey,
                'tipe' => $kegiatan->tipe ?: '-',
                'peserta' => $jumlahPeserta,
                'hadir' => $jumlahHadir,
                'hadir_unik' => count($hadirIds),
                'persen' => round($persentase, 1),
                'lolos' => $lolos,
            ];
        }

        if ($totalKegiatan == 0) {
            return $this->getDefaultDetailResponse();
        }

        $progress = ($totalKehadiranValid / $totalKegiatan) * 100;
        $progress = round($progress, 1);

        $nilaiTarget = $detail->nilai_target ?? 0;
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

            if (!isset($monthlyData[$monthKey])) {
                $monthlyData[$monthKey] = [];
                $monthlyProgress[$monthKey] = [];
            }
            $monthlyData[$monthKey][] = $avg;
            $monthlyProgress[$monthKey][] = $avg;

            if (!isset($dailyBreakdownPerMonth[$monthKey])) {
                $dailyBreakdownPerMonth[$monthKey] = [];
                $dailyProgressPerMonth[$monthKey] = [];
            }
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

        $namaKaryawan = karyawan::whereIn('id', array_keys($perKaryawan))->pluck('nama_lengkap', 'id');
        $perKaryawanList = collect($perKaryawan)
            ->map(function ($v, $id) use ($namaKaryawan) {
                return [
                    'nama' => $namaKaryawan[$id] ?? ('ID '.$id),
                    'diundang' => $v['diundang'],
                    'hadir' => $v['hadir'],
                    'persen' => $v['diundang'] > 0 ? round(($v['hadir'] / $v['diundang']) * 100, 1) : 0,
                ];
            })
            ->sortBy('persen')
            ->values()
            ->all();

        $perBulanOut = [];
        foreach ($perBulanKegiatan as $key => $v) {
            $perBulanOut[$key] = [
                'total' => $v['total'],
                'lolos' => $v['lolos'],
                'rata' => round($v['jumlah_persen'] / $v['total'], 1),
            ];
        }
        ksort($perBulanOut);

        $dengan = count($rows);
        $rataHadir = $dengan > 0 ? round(array_sum(array_column($rows, 'persen')) / $dengan, 1) : 0;

        usort($rows, fn ($x, $y) => strcmp($y['tanggal'], $x['tanggal']));

        $analisis = [
            'tipe' => 'hrd_kegiatan',
            'data' => [
                'tahun' => $tahun,
                'target' => (float) $nilaiTarget,
                'progress' => $progress,
                'total' => $totalKegiatan,
                'dengan_peserta' => $dengan,
                'tanpa_peserta' => count($tanpaPesertaList),
                'lolos' => $totalKehadiranValid,
                'rata_hadir' => $rataHadir,
                'per_bulan' => $perBulanOut,
                'rows' => array_slice($rows, 0, 300),
                'tanpa_peserta_list' => $tanpaPesertaList,
                'per_karyawan' => $perKaryawanList,
                'kontrol' => [
                    ['kunci' => 'jumlah_db', 'a' => $totalKegiatan, 'b' => Kegiatan::whereBetween('created_at', [$startOfYear, $endOfYear])->count()],
                    ['kunci' => 'jumlah_rows', 'a' => $totalKegiatan, 'b' => $dengan + count($tanpaPesertaList)],
                    ['kunci' => 'dengan_bulan', 'a' => $dengan, 'b' => array_sum(array_column($perBulanOut, 'total'))],
                    ['kunci' => 'lolos_bulan', 'a' => $totalKehadiranValid, 'b' => array_sum(array_column($perBulanOut, 'lolos'))],
                    ['kunci' => 'persen', 'a' => $progress, 'b' => round(($totalKehadiranValid / $totalKegiatan) * 100, 1)],
                ],
                'cek' => [
                    ['kunci' => 'tanpa_peserta', 'jumlah' => count($tanpaPesertaList)],
                    ['kunci' => 'tanpa_waktu', 'jumlah' => $tanpaWaktu],
                    ['kunci' => 'absensi_ganda', 'jumlah' => $absensiGanda],
                    ['kunci' => 'beda_tahun', 'jumlah' => $bedaTahun],
                    ['kunci' => 'tipe_lain', 'jumlah' => $tipeLain],
                    ['kunci' => 'tidak_lolos', 'jumlah' => $belowCount],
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
            'analisis' => $analisis,
        ];
    }

    public function calculatePengeluaranBiayaKaryawan($item, $personId = null)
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

        $hasil = $this->hitungPengeluaran($tahun);

        return round($hasil['total'], 1);
    }

    public function calculatePengeluaranBiayaKaryawanDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $nilaiTarget = (int) ($detail->nilai_target ?? 0);

        $defaultResponse = array_merge($this->getDefaultDetailResponse(), [
            'dataManual' => ['gaji' => 0, 'bpjs' => 0, 'rekrutmen' => 0, 'manual_document' => null]
        ]);

        if (!$detail || !is_numeric($detail->detail_jangka)) {
            return $defaultResponse;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $defaultResponse;
        }

        $hasil = $this->hitungPengeluaran($tahun);

        $progress = round($hasil['total'], 1);
        $gap = ($progress <= $nilaiTarget) ? ($progress - $nilaiTarget) : 0;

        $penuh = 0;
        foreach (['gaji', 'bpjs', 'rekrutmen', 'kegiatan'] as $komponen) {
            if ($hasil[$komponen]['skor'] >= self::BOBOT_KOMPONEN - 0.0001) {
                $penuh++;
            }
        }

        $kegiatanCakupan = round(($hasil['kegiatan']['skor'] / self::BOBOT_KOMPONEN) * 100, 1);

        $komponenList = [
            ['kunci' => 'gaji', 'nama' => 'Data gaji bulanan', 'skor' => round($hasil['gaji']['skor'], 1), 'cakupan' => round($hasil['gaji']['cakupan'], 1), 'ket' => 'Karyawan wajib yang punya log gaji, dirata-rata tiap bulan yang sudah lewat'],
            ['kunci' => 'bpjs', 'nama' => 'Data BPJS karyawan', 'skor' => round($hasil['bpjs']['skor'], 1), 'cakupan' => round($hasil['bpjs']['cakupan'], 1), 'ket' => 'Karyawan wajib BPJS yang sudah punya data perhitungan tunjangan'],
            ['kunci' => 'rekrutmen', 'nama' => 'Rekrutmen', 'skor' => round($hasil['rekrutmen']['skor'], 1), 'cakupan' => round($hasil['rekrutmen']['cakupan'], 1), 'ket' => 'Posisi yang dibuka dan sudah ada pelamar diterima'],
            ['kunci' => 'kegiatan', 'nama' => 'Biaya kegiatan', 'skor' => round($hasil['kegiatan']['skor'], 1), 'cakupan' => $kegiatanCakupan, 'ket' => 'Realisasi biaya kegiatan dibanding budget pengajuan'],
        ];

        $kegiatanRows = $hasil['kegiatan']['rows'];
        usort($kegiatanRows, fn ($x, $y) => ($y['realisasi'] - $y['budget']) <=> ($x['realisasi'] - $x['budget']));

        $gajiPerBulan = $hasil['gaji']['per_bulan'];
        $bulanTidakLengkap = count(array_filter($gajiPerBulan, fn ($b) => $b['sudah'] < $b['wajib']));

        $analisis = [
            'tipe' => 'hrd_biaya',
            'data' => [
                'tahun' => $tahun,
                'target' => (float) $nilaiTarget,
                'progress' => $progress,
                'maks' => self::BOBOT_KOMPONEN,
                'komponen' => $komponenList,
                'gaji_bulan' => $gajiPerBulan,
                'gaji_kosong' => $hasil['gaji']['kosong'],
                'bpjs' => [
                    'total' => $hasil['bpjs']['total'],
                    'terisi' => $hasil['bpjs']['terisi'],
                    'belum' => array_slice($hasil['bpjs']['belum'], 0, 100),
                ],
                'rekrutmen_posisi' => $hasil['rekrutmen']['posisi'],
                'kegiatan' => [
                    'budget' => $hasil['kegiatan']['budget'],
                    'realisasi' => $hasil['kegiatan']['realisasi'],
                    'rows' => array_slice($kegiatanRows, 0, 100),
                ],
                'kontrol' => [
                    ['kunci' => 'gaji_bulan', 'a' => $hasil['gaji']['bulan_dinilai'], 'b' => count($gajiPerBulan)],
                    ['kunci' => 'bpjs_total', 'a' => $hasil['bpjs']['total'], 'b' => $hasil['bpjs']['terisi'] + count($hasil['bpjs']['belum'])],
                    ['kunci' => 'rekrutmen_posisi', 'a' => $hasil['rekrutmen']['dibuka'], 'b' => count($hasil['rekrutmen']['posisi'])],
                    ['kunci' => 'kegiatan_budget', 'a' => $hasil['kegiatan']['budget'], 'b' => array_sum(array_column($hasil['kegiatan']['rows'], 'budget'))],
                    ['kunci' => 'kegiatan_realisasi', 'a' => $hasil['kegiatan']['realisasi'], 'b' => array_sum(array_column($hasil['kegiatan']['rows'], 'realisasi'))],
                ],
                'cek' => [
                    ['kunci' => 'gaji_belum_dinilai', 'jumlah' => $hasil['gaji']['bulan_dinilai'] === 0 ? 1 : 0],
                    ['kunci' => 'gaji_bulan_tidak_lengkap', 'jumlah' => $bulanTidakLengkap],
                    ['kunci' => 'bpjs_belum', 'jumlah' => count($hasil['bpjs']['belum'])],
                    ['kunci' => 'rekrutmen_tanpa_posisi', 'jumlah' => $hasil['rekrutmen']['dibuka'] === 0 ? 1 : 0],
                    ['kunci' => 'rekrutmen_belum_berjalan', 'jumlah' => $hasil['rekrutmen']['dibuka'] - $hasil['rekrutmen']['berjalan']],
                    ['kunci' => 'kegiatan_budget_nol', 'jumlah' => $hasil['kegiatan']['budget'] <= 0 ? 1 : 0],
                    ['kunci' => 'kegiatan_lewat_budget', 'jumlah' => count(array_filter($hasil['kegiatan']['rows'], fn ($r) => $r['realisasi'] > $r['budget'])), 'nilai' => (float) array_sum(array_map(fn ($r) => max(0, $r['realisasi'] - $r['budget']), $hasil['kegiatan']['rows']))],
                ],
            ],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'dataManual' => [
                'gaji' => round($hasil['gaji']['cakupan'], 1),
                'bpjs' => round($hasil['bpjs']['cakupan'], 1),
                'rekrutmen' => round($hasil['rekrutmen']['cakupan'], 1),
                'manual_document' => $detail->manual_document ?? null,
            ],
            'component_scores' => [
                'gaji' => round($hasil['gaji']['skor'], 1),
                'bpjs' => round($hasil['bpjs']['skor'], 1),
                'rekrutmen' => round($hasil['rekrutmen']['skor'], 1),
                'kegiatan' => round($hasil['kegiatan']['skor'], 1),
            ],
            'component_detail' => [
                'gaji' => [
                    'bulan_dinilai' => $hasil['gaji']['bulan_dinilai'],
                    'bulan_lengkap' => $hasil['gaji']['bulan_lengkap'],
                    'cakupan' => round($hasil['gaji']['cakupan'], 1),
                ],
                'bpjs' => [
                    'karyawan_wajib' => $hasil['bpjs']['total'],
                    'karyawan_terisi' => $hasil['bpjs']['terisi'],
                    'cakupan' => round($hasil['bpjs']['cakupan'], 1),
                ],
                'rekrutmen' => [
                    'posisi_dibuka' => $hasil['rekrutmen']['dibuka'],
                    'posisi_berjalan' => $hasil['rekrutmen']['berjalan'],
                    'cakupan' => round($hasil['rekrutmen']['cakupan'], 1),
                ],
                'kegiatan' => [
                    'budget' => $hasil['kegiatan']['budget'],
                    'realisasi' => $hasil['kegiatan']['realisasi'],
                ],
            ],
            'pie_chart' => [
                'above' => $penuh,
                'below' => 4 - $penuh
            ],
            'monthly_data' => [],
            'daily_breakdown_per_month' => [],
            'monthly_progress' => [],
            'daily_progress_per_month' => [],
            'analisis' => $analisis,
        ];
    }

    private function skorGaji(int $tahun): array
    {
        $kosong = ['skor' => 0.0, 'cakupan' => 0.0, 'bulan_dinilai' => 0, 'bulan_lengkap' => 0, 'per_bulan' => [], 'kosong' => []];

        $sekarang = now();
        if ($tahun < $sekarang->year) {
            $bulanAkhir = 12;
        } elseif ($tahun === $sekarang->year) {
            $bulanAkhir = $sekarang->month - 1;
        } else {
            $bulanAkhir = 0;
        }

        if ($bulanAkhir < 1) {
            return $kosong;
        }

        $karyawans = karyawan::query()
            ->where('status_aktif', '1')
            ->whereNotNull('nip')
            ->whereNotIn('jabatan', ['Outsource', 'Pilih Jabatan', 'Komisaris', 'Direktur'])
            ->whereNotIn('id', [1, 3])
            ->where(function ($q) {
                $q->whereNull('kode_karyawan')->orWhere('kode_karyawan', 'NOT LIKE', 'OL%');
            })
            ->select(['id', 'nama_lengkap', 'awal_probation', 'awal_kontrak', 'resigned_at'])
            ->get();

        if ($karyawans->isEmpty()) {
            return $kosong;
        }

        $namaMap = $karyawans->pluck('nama_lengkap', 'id');

        $logPerBulan = LogGaji::where('tahun', $tahun)
            ->where('bulan', '<=', $bulanAkhir)
            ->whereIn('id_karyawan', $karyawans->pluck('id'))
            ->get(['id_karyawan', 'bulan'])
            ->groupBy(fn($l) => (int) $l->bulan)
            ->map(fn($g) => $g->pluck('id_karyawan')->map(fn($v) => (int) $v)->unique()->values()->all());

        $rasio = [];
        $lengkap = 0;
        $perBulan = [];
        $belumMap = [];

        for ($bulan = 1; $bulan <= $bulanAkhir; $bulan++) {
            $awal = Carbon::create($tahun, $bulan, 1)->startOfMonth();
            $akhir = $awal->copy()->endOfMonth();

            $wajib = $karyawans
                ->filter(fn($k) => $this->aktifPadaPeriode($k, $awal, $akhir))
                ->pluck('id')
                ->map(fn($v) => (int) $v)
                ->all();

            if (empty($wajib)) {
                continue;
            }

            $sudahIds = array_intersect($wajib, $logPerBulan->get($bulan, []));
            $sudah = count($sudahIds);
            $nilai = $sudah / count($wajib);
            $rasio[] = $nilai;

            $perBulan[sprintf('%d-%02d', $tahun, $bulan)] = ['wajib' => count($wajib), 'sudah' => $sudah];

            foreach (array_diff($wajib, $sudahIds) as $idBelum) {
                $belumMap[$idBelum][] = $bulan;
            }

            if ($sudah === count($wajib)) {
                $lengkap++;
            }
        }

        if (empty($rasio)) {
            return $kosong;
        }

        $cakupan = (array_sum($rasio) / count($rasio)) * 100;

        $kosongList = collect($belumMap)
            ->map(fn($b, $idKaryawan) => ['nama' => $namaMap[$idKaryawan] ?? ('ID '.$idKaryawan), 'bulan' => $b])
            ->sortByDesc(fn($x) => count($x['bulan']))
            ->values()
            ->take(100)
            ->all();

        return [
            'skor' => ($cakupan / 100) * self::BOBOT_KOMPONEN,
            'cakupan' => $cakupan,
            'bulan_dinilai' => count($rasio),
            'bulan_lengkap' => $lengkap,
            'per_bulan' => $perBulan,
            'kosong' => $kosongList,
        ];
    }

    private function skorBpjs(): array
    {
        $wajibData = karyawan::query()
            ->where('status_aktif', '1')
            ->whereNotNull('nip')
            ->where(function ($q) {
                $q->where('id', 2)
                    ->orWhere(function ($q) {
                        $q->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%direksi%'])
                            ->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%direktur%'])
                            ->whereRaw("LOWER(COALESCE(jabatan, '')) NOT LIKE ?", ['%komisaris%'])
                            ->whereNotIn('jabatan', ['Outsource', 'Pilih Jabatan']);
                    });
            })
            ->whereNotIn('id', [1, 3])
            ->where(function ($q) {
                $q->whereNull('kode_karyawan')->orWhere('kode_karyawan', 'NOT LIKE', 'OL%');
            })
            ->where(function ($q) {
                $q->whereNull('bpjs_status')->orWhereIn('bpjs_status', ['', 'active']);
            })
            ->get(['id', 'nama_lengkap', 'jabatan']);

        $wajib = $wajibData->pluck('id')->map(fn($v) => (int) $v)->all();

        $total = count($wajib);
        if ($total === 0) {
            return ['skor' => 0.0, 'cakupan' => 0.0, 'total' => 0, 'terisi' => 0, 'belum' => []];
        }

        $adaData = PerhitunganTunjanganHR::whereIn('karyawan_id', $wajib)
            ->pluck('karyawan_id')
            ->map(fn($v) => (int) $v)
            ->unique()
            ->all();

        $terisi = count(array_intersect($wajib, $adaData));
        $cakupan = ($terisi / $total) * 100;

        $adaFlip = array_flip($adaData);
        $belum = $wajibData
            ->filter(fn($k) => !isset($adaFlip[(int) $k->id]))
            ->map(fn($k) => ['nama' => $k->nama_lengkap ?: ('ID '.$k->id), 'jabatan' => $k->jabatan ?: '-'])
            ->values()
            ->all();

        return [
            'skor' => ($cakupan / 100) * self::BOBOT_KOMPONEN,
            'cakupan' => $cakupan,
            'total' => $total,
            'terisi' => $terisi,
            'belum' => $belum,
        ];
    }

    private function skorRekrutmen(int $tahun): array
    {
        $pelamars = Pelamar::aktif()
            ->whereYear('tanggal_melamar', $tahun)
            ->get(['divisi', 'jabatan', 'tahap_rekrutmen', 'karyawan_id']);

        $posisi = $pelamars->groupBy(
            fn($p) => strtolower(trim((string) $p->divisi)) . '|' . strtolower(trim((string) $p->jabatan))
        );

        $dibuka = $posisi->count();
        if ($dibuka === 0) {
            return ['skor' => (float) self::BOBOT_KOMPONEN, 'cakupan' => 100.0, 'dibuka' => 0, 'berjalan' => 0, 'posisi' => []];
        }

        $posisiList = $posisi->map(function ($grup) {
            $pertama = $grup->first();

            return [
                'divisi' => trim((string) $pertama->divisi) ?: '-',
                'jabatan' => trim((string) $pertama->jabatan) ?: '-',
                'pelamar' => $grup->count(),
                'berjalan' => $grup->contains(fn($p) => $p->tahap_rekrutmen === 'hired' || !empty($p->karyawan_id)),
            ];
        })->values()->all();

        $berjalan = count(array_filter($posisiList, fn($p) => $p['berjalan']));

        $cakupan = ($berjalan / $dibuka) * 100;

        return [
            'skor' => ($cakupan / 100) * self::BOBOT_KOMPONEN,
            'cakupan' => $cakupan,
            'dibuka' => $dibuka,
            'berjalan' => $berjalan,
            'posisi' => $posisiList,
        ];
    }

    private function skorKegiatan(int $tahun): array
    {
        $startOfYear = Carbon::create($tahun, 1, 1)->startOfDay();
        $endOfYear = Carbon::create($tahun, 12, 31)->endOfDay();

        $kegiatanBudget = 0;
        $kegiatanRealisasi = 0;
        $rows = [];
        $kegiatans = Kegiatan::with('pengajuan_barang.detail')
            ->select('id', 'nama_kegiatan', 'realisasi')
            ->whereBetween('created_at', [$startOfYear, $endOfYear])
            ->where('tipe', 'kegiatan')
            ->get();

        foreach ($kegiatans as $kegiatan) {
            $budgetItem = 0;
            $kegiatanRealisasi += (float) $kegiatan->realisasi;
            if ($kegiatan->pengajuan_barang) {
                foreach ($kegiatan->pengajuan_barang as $pengajuan) {
                    if ($pengajuan->detail) {
                        foreach ($pengajuan->detail as $d) {
                            $budgetItem += (float) ($d->qty ?? 0) * (float) ($d->harga ?? 0);
                        }
                    }
                }
            }
            $kegiatanBudget += $budgetItem;

            $rows[] = [
                'nama' => $kegiatan->nama_kegiatan ?: '-',
                'budget' => $budgetItem,
                'realisasi' => (float) $kegiatan->realisasi,
            ];
        }

        $skor = 0.0;
        if ($kegiatanBudget > 0) {
            if ($kegiatanRealisasi <= $kegiatanBudget) {
                $skor = (float) self::BOBOT_KOMPONEN;
            } else {
                $overPercentage = (($kegiatanRealisasi - $kegiatanBudget) / $kegiatanBudget) * 100;
                $skor = max(100 - $overPercentage, 0) / 100 * self::BOBOT_KOMPONEN;
            }
        }

        return [
            'skor' => $skor,
            'budget' => $kegiatanBudget,
            'realisasi' => $kegiatanRealisasi,
            'rows' => $rows,
        ];
    }
    private function hitungPengeluaran(int $tahun): array
    {
        $gaji = $this->skorGaji($tahun);
        $bpjs = $this->skorBpjs();
        $rekrutmen = $this->skorRekrutmen($tahun);
        $kegiatan = $this->skorKegiatan($tahun);

        return [
            'gaji' => $gaji,
            'bpjs' => $bpjs,
            'rekrutmen' => $rekrutmen,
            'kegiatan' => $kegiatan,
            'total' => $gaji['skor'] + $bpjs['skor'] + $rekrutmen['skor'] + $kegiatan['skor'],
        ];
    }

    private function aktifPadaPeriode($karyawan, Carbon $awal, Carbon $akhir): bool
    {
        $mulai = $karyawan->awal_probation ?: $karyawan->awal_kontrak;
        if ($mulai && Carbon::parse($mulai)->startOfDay()->gt($akhir)) {
            return false;
        }

        if (!empty($karyawan->resigned_at) && Carbon::parse($karyawan->resigned_at)->startOfDay()->lt($awal)) {
            return false;
        }

        return true;
    }

    public function calculateAdministrasiKaryawan($item, $personId = null)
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

        $dataAdministrasi = AdministrasiKaryawan::select('status', 'dateline', 'tanggal_selesai')->whereYear('created_at', $tahun)->get();
        $totalData = $dataAdministrasi->count();

        if ($totalData == 0) {
            return 0;
        }

        $totalSkor = 0;
        $penaltyPerDay = 0.1;
        $maxLateDays = 7;

        foreach ($dataAdministrasi as $data) {
            if ($data->status === 'selesai') {
                if ($data->dateline && $data->tanggal_selesai) {
                    $dateline = Carbon::parse($data->dateline);
                    $selesai  = Carbon::parse($data->tanggal_selesai);

                    $daysLate = $selesai->greaterThan($dateline) ? $selesai->diffInDays($dateline) : 0;

                    if ($daysLate >= $maxLateDays) {
                        $skor = 0;
                    } else {
                        $skor = max(0, 1 - ($daysLate * $penaltyPerDay));
                    }
                } else {
                    $skor = 0;
                }
            } else {
                $skor = 0;
            }

            $totalSkor += $skor;
        }

        $progress = ($totalSkor / $totalData) * 100;

        return round($progress, 2);
    }

    public function calculateAdministrasiKaryawanDetail($itemDetail)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        if (!$detail || !$detail->detail_jangka) {
            Log::warning("detailTargetKPI atau detail_jangka tidak ditemukan untuk item ID: {$itemDetail->id}");
            return $this->getDefaultDetailResponse();
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk item ID: {$itemDetail->id}");
            return $this->getDefaultDetailResponse();
        }

        $allData = AdministrasiKaryawan::with('karyawan:id,nama_lengkap')
            ->select('id', 'nama_administrasi', 'id_karyawan', 'created_at', 'status', 'dateline', 'tanggal_selesai')
            ->whereYear('created_at', $tahun)
            ->get();
        $totalRecords = $allData->count();

        $groupedByMonth = $allData->groupBy(fn($d) => Carbon::parse($d->created_at)->format('Y-m'));

        $penaltyPerDay = 0.1;
        $maxLateDays   = 7;
        $totalSkor     = 0;
        $perfectCount  = 0;

        $monthlyData            = [];
        $monthlyProgress        = [];
        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth  = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $monthKey = sprintf('%04d-%02d', $tahun, $bulan);
            $monthRecords = $groupedByMonth->get($monthKey, collect());
            $monthTotal   = $monthRecords->count();

            $monthSkor = 0;
            $monthDailyBreakdown = [];
            $monthDailyProgress  = [];

            if ($monthTotal > 0) {
                foreach ($monthRecords as $data) {
                    $skor = 0;

                    if ($data->status === 'selesai' && $data->dateline && $data->tanggal_selesai) {
                        $dateline = Carbon::parse($data->dateline);
                        $selesai  = Carbon::parse($data->tanggal_selesai);

                        $daysLate = $selesai->greaterThan($dateline) ? $selesai->diffInDays($dateline) : 0;

                        if ($daysLate >= $maxLateDays) {
                            $skor = 0;
                        } else {
                            $skor = max(0, 1 - ($daysLate * $penaltyPerDay));
                        }
                    }

                    $monthSkor += $skor;
                    if ($skor == 1) $perfectCount++;

                    $dayKey = $data->tanggal_selesai
                        ? Carbon::parse($data->tanggal_selesai)->format('Y-m-d')
                        : sprintf('%04d-%02d-10', $tahun, $bulan);

                    $scorePercent = $skor * 100;
                    $monthDailyBreakdown[$dayKey] = $scorePercent;
                    $monthDailyProgress[$dayKey]  = $scorePercent;
                }

                $monthProgress = ($monthSkor / $monthTotal) * 100;
            } else {
                $monthProgress = 0;
                $dayKey = sprintf('%04d-%02d-10', $tahun, $bulan);
                $monthDailyBreakdown[$dayKey] = 0;
                $monthDailyProgress[$dayKey]  = 0;
            }

            $monthlyData[$monthKey]            = round($monthProgress, 1);
            $monthlyProgress[$monthKey]        = round($monthProgress, 1);
            $dailyBreakdownPerMonth[$monthKey] = $monthDailyBreakdown;
            $dailyProgressPerMonth[$monthKey]  = $monthDailyProgress;

            $totalSkor += $monthSkor;
        }

        $progress = $totalRecords > 0 ? round(($totalSkor / $totalRecords) * 100, 1) : 0;
        $nilaiTarget = $itemDetail->detailTargetKPI->pluck('nilai_target')->first() ?? 0;
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $above = $perfectCount;
        $below = $totalRecords - $perfectCount;

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $hariIni = now()->startOfDay();
        $sebaran = ['tepat' => 0, 'telat_1_2' => 0, 'telat_3_6' => 0, 'telat_7' => 0, 'belum_aktif' => 0, 'belum_lewat' => 0, 'tanpa_tanggal' => 0];
        $rows = [];
        $perBulanA = [];
        $perOrang = [];
        $skorUlang = 0;
        $skorLebihSatu = 0;
        $tanpaDateline = 0;
        $tanpaKaryawan = 0;
        $bulanBeda = 0;

        foreach ($allData as $data) {
            $dl = $data->dateline ? Carbon::parse($data->dateline) : null;
            $sl = $data->tanggal_selesai ? Carbon::parse($data->tanggal_selesai) : null;
            $telat = 0;
            $skor = 0;
            $umurLewat = 0;

            if ($data->status === 'selesai') {
                if ($dl && $sl) {
                    $telat = $sl->greaterThan($dl) ? (int) $dl->diffInDays($sl, true) : 0;
                    $skor = $telat >= $maxLateDays ? 0 : max(0, 1 - ($telat * $penaltyPerDay));
                    $kat = $telat === 0 ? 'tepat' : ($telat <= 2 ? 'telat_1_2' : ($telat <= 6 ? 'telat_3_6' : 'telat_7'));
                } else {
                    $kat = 'tanpa_tanggal';
                }
            } else {
                $lewat = $dl && $dl->copy()->startOfDay()->lt($hariIni);
                $kat = $lewat ? 'belum_lewat' : 'belum_aktif';
                if ($lewat) {
                    $umurLewat = (int) $dl->copy()->startOfDay()->diffInDays($hariIni, true);
                }
            }

            ++$sebaran[$kat];
            $skorUlang += $skor;
            if ($skor > 1) {
                ++$skorLebihSatu;
            }
            if (!$dl) {
                ++$tanpaDateline;
            }
            if (!$data->id_karyawan) {
                ++$tanpaKaryawan;
            }

            $bulanDibuat = Carbon::parse($data->created_at)->format('Y-m');
            if ($sl && $sl->format('Y-m') !== $bulanDibuat) {
                ++$bulanBeda;
            }

            $perBulanA[$bulanDibuat] = [
                'total' => ($perBulanA[$bulanDibuat]['total'] ?? 0) + 1,
                'selesai' => ($perBulanA[$bulanDibuat]['selesai'] ?? 0) + ($data->status === 'selesai' ? 1 : 0),
                'skor' => ($perBulanA[$bulanDibuat]['skor'] ?? 0) + $skor,
            ];

            $namaOrang = $data->karyawan?->nama_lengkap ?: 'Tanpa karyawan';
            $perOrang[$namaOrang] = [
                'total' => ($perOrang[$namaOrang]['total'] ?? 0) + 1,
                'selesai' => ($perOrang[$namaOrang]['selesai'] ?? 0) + ($data->status === 'selesai' ? 1 : 0),
                'tepat' => ($perOrang[$namaOrang]['tepat'] ?? 0) + ($kat === 'tepat' ? 1 : 0),
                'skor' => ($perOrang[$namaOrang]['skor'] ?? 0) + $skor,
            ];

            $rows[] = [
                'nama' => $data->nama_administrasi ?: '-',
                'karyawan' => $namaOrang,
                'dateline' => $dl?->format('Y-m-d'),
                'selesai' => $sl?->format('Y-m-d'),
                'telat' => $telat,
                'umur_lewat' => $umurLewat,
                'skor' => round($skor * 100),
                'kat' => $kat,
            ];
        }

        ksort($perBulanA);
        $perBulanOut = [];
        foreach ($perBulanA as $key => $v) {
            $perBulanOut[$key] = ['total' => $v['total'], 'selesai' => $v['selesai'], 'skor' => round($v['skor'], 4)];
        }

        $perOrangList = collect($perOrang)
            ->map(fn($v, $nama) => [
                'nama' => $nama,
                'total' => $v['total'],
                'selesai' => $v['selesai'],
                'tepat' => $v['tepat'],
                'rata' => round(($v['skor'] / $v['total']) * 100, 1),
            ])
            ->sortBy('rata')
            ->values()
            ->all();

        $belumList = array_values(array_filter($rows, fn($r) => in_array($r['kat'], ['belum_lewat', 'belum_aktif'], true)));
        usort($belumList, fn($x, $y) => $y['umur_lewat'] <=> $x['umur_lewat']);

        usort($rows, fn($x, $y) => [$x['skor'], (string) $x['dateline']] <=> [$y['skor'], (string) $y['dateline']]);

        $analisis = [
            'tipe' => 'hrd_administrasi',
            'data' => [
                'tahun' => $tahun,
                'target' => (float) $nilaiTarget,
                'progress' => $progress,
                'total' => $totalRecords,
                'sebaran' => $sebaran,
                'per_bulan' => $perBulanOut,
                'per_karyawan' => $perOrangList,
                'rows' => array_slice($rows, 0, 300),
                'belum_list' => array_slice($belumList, 0, 100),
                'kontrol' => [
                    ['kunci' => 'jumlah_bulan', 'a' => $totalRecords, 'b' => array_sum(array_column($perBulanOut, 'total'))],
                    ['kunci' => 'jumlah_sebaran', 'a' => $totalRecords, 'b' => array_sum($sebaran)],
                    ['kunci' => 'jumlah_orang', 'a' => $totalRecords, 'b' => array_sum(array_column($perOrangList, 'total'))],
                    ['kunci' => 'skor_bulan', 'a' => round($totalSkor, 4), 'b' => round(array_sum(array_column($perBulanOut, 'skor')), 4)],
                    ['kunci' => 'progress_ulang', 'a' => $progress, 'b' => $totalRecords > 0 ? round(($skorUlang / $totalRecords) * 100, 1) : 0],
                ],
                'cek' => [
                    ['kunci' => 'skor_lebih_satu', 'jumlah' => $skorLebihSatu],
                    ['kunci' => 'belum_lewat', 'jumlah' => $sebaran['belum_lewat']],
                    ['kunci' => 'selesai_tanpa_tanggal', 'jumlah' => $sebaran['tanpa_tanggal']],
                    ['kunci' => 'tanpa_dateline', 'jumlah' => $tanpaDateline],
                    ['kunci' => 'tanpa_karyawan', 'jumlah' => $tanpaKaryawan],
                    ['kunci' => 'bulan_beda', 'jumlah' => $bulanBeda],
                ],
            ],
        ];

        return [
            'progress'               => $progress,
            'gap'                    => $gap,
            'pie_chart'              => ['above' => $above, 'below' => $below],
            'monthly_data'           => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress'       => $monthlyProgress,
            'daily_progress_per_month'  => $dailyProgressPerMonth,
            'analisis'               => $analisis,
        ];
    }
}