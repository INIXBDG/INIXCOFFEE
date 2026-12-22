<?php

namespace App\Services\KPI\Jabatan;

use App\Models\ActivityInstruktur;
use App\Models\detailPersonKPI;
use App\Models\HariLibur;
use App\Models\karyawan;
use App\Models\Nilaifeedback;
use App\Models\Pelatihan;
use App\Models\pengajuancuti;
use App\Models\RekomendasiLanjutan;
use App\Models\RKM;
use App\Models\Feedback;
use App\Models\Sertifikasi;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InstrukturKPIService
{
    use KPIDefaultResponseTrait;

    public function calculatePresentaseKinerjaInstruktur($item, $personId)
    {
        $detail = $item->detailTargetKPI->first();

        if (!$detail || !$detail->detail_jangka) {
            Log::warning("Tidak ada detail_jangka untuk target ID: {$item->id}");

            return 0.0;
        }

        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            Log::warning("Tahun tidak valid: {$tahun} untuk target ID: {$item->id}");

            return 0.0;
        }

        $jamKerjaPerHari = 9;
        $today = Carbon::today();
        $startDate = Carbon::create($tahun, 1, 1)->startOfYear();
        $endDate = $tahun == $today->year ? $today : Carbon::create($tahun, 12, 31)->endOfYear();

        $liburNasional = HariLibur::pluck('tanggal')->map(fn($t) => Carbon::parse($t)->toDateString())->toArray();

        $hariKerjaPeriode = 0;
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if (!$date->isWeekend() && !in_array($date->toDateString(), $liburNasional)) {
                ++$hariKerjaPeriode;
            }
        }

        $targetJamPerOrang = $hariKerjaPeriode * $jamKerjaPerHari;
        $totalJamMengajar = 0;

        if ($personId !== null) {
            $instrukturList = karyawan::select('id', 'kode_karyawan')->where('id', $personId)->get();
        } else {
            $instrukturList = karyawan::select('id', 'kode_karyawan')->where('status_aktif', '1')->whereNot('jabatan', 'Outsource')->where('kode_karyawan', 'NOT LIKE', 'OL%')->whereNot('jabatan', 'Pilih Jabatan')->whereNotNull('nip')->whereNot('divisi', 'Direksi')->where('jabatan', 'instruktur')->get();
        }

        foreach ($instrukturList as $instruktur) {
            $kode = $instruktur->kode_karyawan;
            $idInstruktur = $instruktur->id;

            $activityDates = ActivityInstruktur::whereNull('id_rkm')
                ->whereBetween('activity_date', [$startDate, $endDate])
                ->whereHas('user', function ($q) use ($idInstruktur) {
                    $q->where('user_id', $idInstruktur);
                })
                ->select('activity_date')
                ->pluck('activity_date')
                ->map(fn($date) => Carbon::parse($date)->toDateString())
                ->unique()
                ->toArray();

            $rkms = RKM::where('tanggal_awal', '<=', $endDate)
                ->where('tanggal_akhir', '>=', $startDate)
                ->where(function ($q) use ($kode) {
                    $q->where('instruktur_key', $kode)->orWhere('instruktur_key2', $kode)->orWhere('asisten_key', $kode);
                })
                ->select('tanggal_awal', 'tanggal_akhir')
                ->get();

            $rkmDates = [];
            foreach ($rkms as $rkm) {
                $rkmStart = Carbon::parse($rkm->tanggal_awal);
                $rkmEnd = Carbon::parse($rkm->tanggal_akhir);

                $effectiveStart = $rkmStart->greaterThan($startDate) ? $rkmStart : $startDate;
                $effectiveEnd = $rkmEnd->lessThan($endDate) ? $rkmEnd : $endDate;

                for ($date = $effectiveStart->copy(); $date->lte($effectiveEnd); $date->addDay()) {
                    $rkmDates[] = $date->toDateString();
                }
            }

            $allWorkingDays = array_unique(array_merge($activityDates, $rkmDates));
            $cutiDates = [];

            $cutis = pengajuancuti::where('id_karyawan', $instruktur->id)->where('tanggal_awal', '<=', $endDate)->where('tanggal_akhir', '>=', $startDate)->select('tanggal_awal', 'tanggal_akhir')->get();

            foreach ($cutis as $cuti) {
                $cutiStart = Carbon::parse($cuti->tanggal_awal);
                $cutiEnd = Carbon::parse($cuti->tanggal_akhir);

                $effectiveStart = $cutiStart->greaterThan($startDate) ? $cutiStart : $startDate;
                $effectiveEnd = $cutiEnd->lessThan($endDate) ? $cutiEnd : $endDate;

                for ($date = $effectiveStart->copy(); $date->lte($effectiveEnd); $date->addDay()) {
                    $cutiDates[] = $date->toDateString();
                }
            }

            $cutiDates = array_unique($cutiDates);
            $allWorkingDays = array_diff($allWorkingDays, $cutiDates);

            $totalJamMengajar += count($allWorkingDays) * $jamKerjaPerHari;
        }

        $jumlahInstruktur = $instrukturList->count();
        $avgFactor = $personId !== null || $jumlahInstruktur == 0 ? 1 : $jumlahInstruktur;
        $totalJamMengajarRataRata = $totalJamMengajar / $avgFactor;
        $targetJam = $targetJamPerOrang;

        if ($targetJam <= 0) {
            return 0.0;
        }

        $persentase = ($totalJamMengajarRataRata / $targetJam) * 100;

        return round($persentase, 2);
    }

    public function calculatePresentaseKinerjaInstrukturDetail($itemDetail, $personId)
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
            'instruktur_details' => [],
            'hari_libur_nasional' => ['jumlah' => 0, 'daftar' => []],
        ];

        if (!$detail || !$detail->nilai_target || !$detail->detail_jangka) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $jamKerjaPerHari = 9;
        $today = Carbon::today();
        $startDate = Carbon::create($tahun, 1, 1)->startOfYear();
        $endDate = $tahun == $today->year ? $today : Carbon::create($tahun, 12, 31)->endOfYear();

        $hariLiburNasionalList = HariLibur::whereBetween('tanggal', [$startDate, $endDate])
            ->select('tanggal', 'tipe')
            ->get()
            ->mapWithKeys(function ($libur) {
                return [Carbon::parse($libur->tanggal)->toDateString() => $libur->tipe ?? 'nasional'];
            })
            ->toArray();

        $liburNasional = array_keys($hariLiburNasionalList);
        $hariKerjaPeriode = 0;

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if (!$date->isWeekend() && !in_array($date->toDateString(), $liburNasional)) {
                ++$hariKerjaPeriode;
            }
        }

        $targetJamPerOrang = $hariKerjaPeriode * $jamKerjaPerHari;
        $totalJamMengajar = 0;
        $dailyValues = [];
        $instrukturDetails = [];
        $analisisPerInstruktur = [];
        $totalHariRkm = 0;
        $totalHariNonRkm = 0;
        $totalHariCuti = 0;
        $totalHariAktifAll = 0;

        if ($personId !== null) {
            $instrukturList = karyawan::select('id', 'kode_karyawan', 'nama_lengkap', 'jabatan')->where('id', $personId)->get();
        } else {
            $instrukturList = karyawan::select('id', 'kode_karyawan', 'nama_lengkap', 'jabatan')->where('status_aktif', '1')->whereNot('jabatan', 'Outsource')->where('kode_karyawan', 'NOT LIKE', 'OL%')->whereNot('jabatan', 'Pilih Jabatan')->whereNotNull('nip')->whereNot('divisi', 'Direksi')->where('jabatan', 'instruktur')->get();
        }

        foreach ($instrukturList as $instruktur) {
            $kode = $instruktur->kode_karyawan;
            $idInstruktur = $instruktur->id;

            $activityDates = ActivityInstruktur::whereNull('id_rkm')
                ->whereBetween('activity_date', [$startDate, $endDate])
                ->whereHas('user', function ($q) use ($idInstruktur) {
                    $q->where('user_id', $idInstruktur);
                })
                ->select('activity_date')
                ->pluck('activity_date')
                ->map(fn($date) => Carbon::parse($date)->toDateString())
                ->unique()
                ->toArray();

            $rkms = RKM::where('tanggal_awal', '<=', $endDate)
                ->where('tanggal_akhir', '>=', $startDate)
                ->where(function ($q) use ($kode) {
                    $q->where('instruktur_key', $kode)->orWhere('instruktur_key2', $kode)->orWhere('asisten_key', $kode);
                })
                ->select('tanggal_awal', 'tanggal_akhir')
                ->get();

            $rkmDates = [];
            foreach ($rkms as $rkm) {
                $rkmStart = Carbon::parse($rkm->tanggal_awal);
                $rkmEnd = Carbon::parse($rkm->tanggal_akhir);

                $effectiveStart = $rkmStart->greaterThan($startDate) ? $rkmStart : $startDate;
                $effectiveEnd = $rkmEnd->lessThan($endDate) ? $rkmEnd : $endDate;

                for ($date = $effectiveStart->copy(); $date->lte($effectiveEnd); $date->addDay()) {
                    $rkmDates[] = $date->toDateString();
                }
            }

            $rkmDatesUnique = array_values(array_unique($rkmDates));
            $allWorkingDays = array_values(array_unique(array_merge($activityDates, $rkmDatesUnique)));
            $cutiDates = [];
            $cutiDetailList = [];

            $cutis = pengajuancuti::where('id_karyawan', $instruktur->id)->where('tanggal_awal', '<=', $endDate)->where('tanggal_akhir', '>=', $startDate)->select('tanggal_awal', 'tanggal_akhir', 'alasan', 'tipe')->get();

            foreach ($cutis as $cuti) {
                $cutiStart = Carbon::parse($cuti->tanggal_awal);
                $cutiEnd = Carbon::parse($cuti->tanggal_akhir);

                $effectiveStart = $cutiStart->greaterThan($startDate) ? $cutiStart : $startDate;
                $effectiveEnd = $cutiEnd->lessThan($endDate) ? $cutiEnd : $endDate;

                for ($date = $effectiveStart->copy(); $date->lte($effectiveEnd); $date->addDay()) {
                    $dateStr = $date->toDateString();
                    $cutiDates[] = $dateStr;
                    $cutiDetailList[$dateStr] = [
                        'alasan' => $cuti->alasan ?? 'Cuti',
                        'tipe' => $cuti->tipe ?? 'Cuti',
                        'tanggal_awal' => $cuti->tanggal_awal,
                        'tanggal_akhir' => $cuti->tanggal_akhir,
                    ];
                }
            }
            $cutiDates = array_values(array_unique($cutiDates));
            $allWorkingDays = array_values(array_diff($allWorkingDays, $cutiDates));

            $rkmEff = array_values(array_diff($rkmDatesUnique, $cutiDates));
            $nonRkmEff = array_values(array_diff($allWorkingDays, $rkmEff));

            $hariAktifCount = count($allWorkingDays);
            $hariRkmCount = count($rkmEff);
            $hariNonRkmCount = count($nonRkmEff);
            $hariCutiCount = count($cutiDates);
            $hariKosongCount = max(0, $hariKerjaPeriode - $hariAktifCount - $hariCutiCount);

            $totalHariAktifAll += $hariAktifCount;
            $totalHariRkm += $hariRkmCount;
            $totalHariNonRkm += $hariNonRkmCount;
            $totalHariCuti += $hariCutiCount;

            $jamAktifInstruktur = $hariAktifCount * $jamKerjaPerHari;
            $totalJamMengajar += $jamAktifInstruktur;

            foreach ($allWorkingDays as $dateStr) {
                $dailyValues[$dateStr] = ($dailyValues[$dateStr] ?? 0) + $jamKerjaPerHari;
            }

            $persentaseInstruktur = $targetJamPerOrang > 0 ? round(($jamAktifInstruktur / $targetJamPerOrang) * 100, 1) : 0;

            $daftarLiburPerInstruktur = [];
            foreach ($hariLiburNasionalList as $tgl => $ket) {
                if (Carbon::parse($tgl)->between($startDate, $endDate)) {
                    $daftarLiburPerInstruktur[$tgl] = $ket;
                }
            }

            $kalenderData = [];
            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->toDateString();
                $month = $date->format('Y-m');
                $day = $date->day;

                if ($date->isWeekend()) {
                    $status = 'weekend';
                    $keterangan = $date->isSaturday() ? 'Sabtu' : 'Minggu';
                } elseif (isset($hariLiburNasionalList[$dateStr])) {
                    $status = 'libur';
                    $keterangan = $hariLiburNasionalList[$dateStr];
                } elseif (in_array($dateStr, $cutiDates)) {
                    $status = 'cuti';
                    $keterangan = $cutiDetailList[$dateStr]['alasan'] ?? 'Cuti';
                } elseif (in_array($dateStr, $allWorkingDays)) {
                    $status = 'working';
                    $keterangan = 'Aktif (' . $jamKerjaPerHari . ' jam)';
                } else {
                    $status = 'empty';
                    $keterangan = 'Tidak ada aktivitas';
                }

                $kalenderData[$month][$day] = [
                    'status' => $status,
                    'keterangan' => $keterangan,
                    'tanggal' => $dateStr,
                ];
            }

            $instrukturDetails[] = [
                'id' => $instruktur->id,
                'nama' => $instruktur->nama_lengkap ?? '-',
                'kode_karyawan' => $kode,
                'jabatan' => $instruktur->jabatan ?? '-',
                'target_jam' => $targetJamPerOrang,
                'jam_aktif' => $jamAktifInstruktur,
                'persentase' => $persentaseInstruktur,
                'total_hari_kerja' => $hariAktifCount,
                'total_hari_libur' => count($daftarLiburPerInstruktur),
                'total_hari_cuti' => $hariCutiCount,
                'daftar_libur' => $daftarLiburPerInstruktur,
                'daftar_cuti' => $cutiDetailList,
                'kalender' => $kalenderData,
            ];

            $analisisPerInstruktur[] = [
                'nama' => $instruktur->nama_lengkap ?? '-',
                'kode' => $kode ?: '-',
                'hari_aktif' => $hariAktifCount,
                'hari_rkm' => $hariRkmCount,
                'hari_non_rkm' => $hariNonRkmCount,
                'hari_cuti' => $hariCutiCount,
                'hari_kosong' => $hariKosongCount,
                'jam_aktif' => $jamAktifInstruktur,
                'target_jam' => $targetJamPerOrang,
                'persentase' => $persentaseInstruktur,
            ];
        }

        $jumlahInstruktur = $instrukturList->count();
        $avgFactor = $personId !== null || $jumlahInstruktur == 0 ? 1 : $jumlahInstruktur;
        $totalJamMengajarRataRata = $totalJamMengajar / $avgFactor;
        $targetJam = $targetJamPerOrang;

        if ($targetJam <= 0) {
            return $emptyResponse;
        }

        $progress = round(min(100, ($totalJamMengajarRataRata / $targetJam) * 100), 1);
        $gap = round($progress - 100, 1);

        $above = $totalJamMengajarRataRata;
        $below = $personId ? 0 : max(0, $targetJam - $totalJamMengajarRataRata);

        $monthly = [];
        $dailyPerMonth = [];
        $monthlyProgress = [];
        $dailyProgress = [];

        foreach ($dailyValues as $dateStr => $jam) {
            $date = Carbon::parse($dateStr);
            $m = $date->format('Y-m');
            $jamRataRata = $jam / $avgFactor;

            $monthly[$m] = ($monthly[$m] ?? 0) + $jamRataRata;
            $dailyPerMonth[$m][$dateStr] = $jamRataRata;
        }

        foreach ($monthly as $month => $totalJam) {
            $monthlyProgress[$month] = $targetJam > 0 ? round(($totalJam / $targetJam) * 100, 1) : 0;
        }

        foreach ($dailyPerMonth as $month => $days) {
            foreach ($days as $d => $val) {
                $dailyProgress[$month][$d] = $targetJam > 0 ? round(($val / $targetJam) * 100, 1) : 0;
            }
        }

        ksort($monthly);
        ksort($dailyPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgress);

        usort($analisisPerInstruktur, fn($a, $b) => $a['persentase'] <=> $b['persentase']);

        $perBulanRows = [];
        foreach ($monthly as $bk => $jamBln) {
            $perBulanRows[] = [
                'bulan' => $bk,
                'jam_aktif' => round($jamBln, 1),
                'hari_setara' => round($jamBln / $jamKerjaPerHari, 1),
                'kontribusi_target' => $monthlyProgress[$bk] ?? 0,
            ];
        }

        $rataHariRkm = $avgFactor > 0 ? round($totalHariRkm / $avgFactor, 1) : 0;
        $rataHariNonRkm = $avgFactor > 0 ? round($totalHariNonRkm / $avgFactor, 1) : 0;
        $rataHariCuti = $avgFactor > 0 ? round($totalHariCuti / $avgFactor, 1) : 0;
        $rataHariAktif = $avgFactor > 0 ? round($totalHariAktifAll / $avgFactor, 1) : 0;
        $rataHariKosong = max(0, round($hariKerjaPeriode - $rataHariAktif - $rataHariCuti, 1));
        $instrukturRendah = count(array_filter($analisisPerInstruktur, fn($r) => $r['persentase'] < $nilaiTarget));

        if ($personId === null && $jumlahInstruktur > 0) {
            $avgHariKerja = array_sum(array_column($instrukturDetails, 'total_hari_kerja')) / $jumlahInstruktur;
            $avgHariCuti = array_sum(array_column($instrukturDetails, 'total_hari_cuti')) / $jumlahInstruktur;

            $instrukturDetails = [
                [
                    'id' => 0,
                    'nama' => 'Rata-rata Seluruh Instruktur',
                    'kode_karyawan' => '-',
                    'jabatan' => '-',
                    'target_jam' => $targetJamPerOrang,
                    'jam_aktif' => round($totalJamMengajarRataRata, 1),
                    'persentase' => $progress,
                    'total_hari_kerja' => round($avgHariKerja, 1),
                    'total_hari_libur' => count($hariLiburNasionalList),
                    'total_hari_cuti' => round($avgHariCuti, 1),
                    'daftar_libur' => $hariLiburNasionalList,
                    'daftar_cuti' => [],
                    'kalender' => [],
                ],
            ];
        }

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => round($above, 1),
                'below' => round($below, 1),
            ],
            'monthly_data' => $monthly,
            'daily_breakdown_per_month' => $dailyPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgress,
            'instruktur_details' => $instrukturDetails,
            'hari_libur_nasional' => [
                'jumlah' => count($hariLiburNasionalList),
                'daftar' => $hariLiburNasionalList,
            ],
            'analisis' => [
                'tipe' => 'ins_kinerja',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'untuk_person' => $personId !== null,
                    'jumlah_instruktur' => $jumlahInstruktur,
                    'hari_kerja_periode' => $hariKerjaPeriode,
                    'jumlah_libur' => count($hariLiburNasionalList),
                    'jam_kerja_per_hari' => $jamKerjaPerHari,
                    'target_jam' => $targetJam,
                    'jam_aktif_rata' => round($totalJamMengajarRataRata, 1),
                    'komposisi_hari' => [
                        'rkm' => $rataHariRkm,
                        'non_rkm' => $rataHariNonRkm,
                        'cuti' => $rataHariCuti,
                        'kosong' => $rataHariKosong,
                    ],
                    'per_instruktur' => $analisisPerInstruktur,
                    'per_bulan' => $perBulanRows,
                    'kontrol' => [['kunci' => 'jumlah_instruktur', 'a' => $jumlahInstruktur, 'b' => count($analisisPerInstruktur)], ['kunci' => 'jam_bulan', 'a' => round($totalJamMengajarRataRata, 1), 'b' => round(array_sum($monthly), 1)], ['kunci' => 'persen_ulang', 'a' => $progress, 'b' => round(min(100, ($totalJamMengajarRataRata / $targetJam) * 100), 1)]],
                    'cek' => [['kunci' => 'instruktur_dibawah_target', 'jumlah' => $instrukturRendah], ['kunci' => 'hari_tanpa_catatan', 'jumlah' => (int) round($rataHariKosong)]],
                ],
            ],
        ];
    }

    private function getNamaIndikatorInstruktur(): array
    {
        $pertanyaan = Feedback::where('kategori_feedback', 'Instruktur')->orderBy('id')->pluck('pertanyaan')->values();

        $map = [];
        for ($i = 1; $i <= 8; ++$i) {
            $map['I' . $i] = $pertanyaan[$i - 1] ?? 'I' . $i;
        }

        return $map;
    }

    private function getNamaMateriMap(array $rkmIds): array
    {
        if (empty($rkmIds)) {
            return [];
        }

        return RKM::with('materi:id,nama_materi')
            ->whereIn('id', $rkmIds)
            ->get(['id', 'materi_key'])
            ->mapWithKeys(fn($r) => [$r->id => $r->materi->nama_materi ?? '-'])
            ->toArray();
    }

    public function calculateKepuasanPesertaPelatihan($item, $personId)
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
        $allScores = [];

        if ($personId !== null) {
            $kodeKaryawan = karyawan::select('id', 'kode_karyawan')->where('id', $personId)->first();

            if ($kodeKaryawan) {
                $rkmList = RKM::whereYear('tanggal_awal', $tahun)
                    ->where(function ($query) use ($kodeKaryawan) {
                        $query->where('instruktur_key', $kodeKaryawan->kode_karyawan)->orWhere('instruktur_key2', $kodeKaryawan->kode_karyawan)->orWhere('asisten_key', $kodeKaryawan->kode_karyawan);
                    })
                    ->select('id', 'instruktur_key', 'instruktur_key2', 'asisten_key')
                    ->get();

                if ($rkmList->isNotEmpty()) {
                    $rkmIds = $rkmList->pluck('id')->filter()->toArray();

                    $feedbacks = Nilaifeedback::whereBetween('created_at', [$start, $end])
                        ->whereIn('id_rkm', $rkmIds)
                        ->select('id_rkm', 'I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8', 'I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b', 'I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as')
                        ->get();

                    foreach ($feedbacks as $fb) {
                        $rkm = $rkmList->firstWhere('id', $fb->id_rkm);
                        if (!$rkm) {
                            continue;
                        }

                        $avg = 0;
                        if ($rkm->instruktur_key == $kodeKaryawan->kode_karyawan) {
                            $scores = [(float) ($fb->I1 ?? 0), (float) ($fb->I2 ?? 0), (float) ($fb->I3 ?? 0), (float) ($fb->I4 ?? 0), (float) ($fb->I5 ?? 0), (float) ($fb->I6 ?? 0), (float) ($fb->I7 ?? 0), (float) ($fb->I8 ?? 0)];
                            $avg = array_sum($scores) / 8;
                        } elseif ($rkm->instruktur_key2 == $kodeKaryawan->kode_karyawan) {
                            $scores = [(float) ($fb->I1b ?? 0), (float) ($fb->I2b ?? 0), (float) ($fb->I3b ?? 0), (float) ($fb->I4b ?? 0), (float) ($fb->I5b ?? 0), (float) ($fb->I6b ?? 0), (float) ($fb->I7b ?? 0), (float) ($fb->I8b ?? 0)];
                            $avg = array_sum($scores) / 8;
                        } elseif ($rkm->asisten_key == $kodeKaryawan->kode_karyawan) {
                            $scores = [(float) ($fb->I1as ?? 0), (float) ($fb->I2as ?? 0), (float) ($fb->I3as ?? 0), (float) ($fb->I4as ?? 0), (float) ($fb->I5as ?? 0), (float) ($fb->I6as ?? 0), (float) ($fb->I7as ?? 0), (float) ($fb->I8as ?? 0)];
                            $avg = array_sum($scores) / 8;
                        }

                        if (array_sum($scores ?? []) <= 0) {
                            continue;
                        }

                        $avg = min(4, max(1, $avg));
                        $allScores[] = $avg;
                    }
                }
            }
        } else {
            $feedbacks = Nilaifeedback::whereBetween('created_at', [$start, $end])
                ->select('I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8', 'I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b')
                ->get();

            foreach ($feedbacks as $fb) {
                $sumBase = (float) ($fb->I1 ?? 0) + (float) ($fb->I2 ?? 0) + (float) ($fb->I3 ?? 0) + (float) ($fb->I4 ?? 0) + (float) ($fb->I5 ?? 0) + (float) ($fb->I6 ?? 0) + (float) ($fb->I7 ?? 0) + (float) ($fb->I8 ?? 0);

                $sumB = (float) ($fb->I1b ?? 0) + (float) ($fb->I2b ?? 0) + (float) ($fb->I3b ?? 0) + (float) ($fb->I4b ?? 0) + (float) ($fb->I5b ?? 0) + (float) ($fb->I6b ?? 0) + (float) ($fb->I7b ?? 0) + (float) ($fb->I8b ?? 0);

                if ($sumB > 0) {
                    $totalSum = $sumBase + $sumB;
                    $totalItem = 16;
                } else {
                    $totalSum = $sumBase;
                    $totalItem = 8;
                }

                if ($totalSum <= 0) {
                    continue;
                }

                if ($totalItem > 0) {
                    $avg = min(4, max(1, $totalSum / $totalItem));
                    $allScores[] = $avg;
                }
            }
        }

        if (empty($allScores)) {
            return 0;
        }

        $averageScore = array_sum($allScores) / count($allScores);

        return round(($averageScore / 4) * 100, 1);
    }

    public function calculateKepuasanPesertaPelatihanDetail($itemDetail, $personId)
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

        $allScores = [];
        $scoreDatePairs = [];
        $namaIndikator = $this->getNamaIndikatorInstruktur();
        $indikatorStats = [];
        for ($idx = 1; $idx <= 8; ++$idx) {
            $indikatorStats['I' . $idx] = [
                'kode' => 'I' . $idx,
                'nama' => $namaIndikator['I' . $idx],
                'sum' => 0.0,
                'n' => 0,
                'puas' => 0,
            ];
        }
        $sebaran = ['< 2.5' => 0, '2.5 - 2.99' => 0, '3.0 - 3.49' => 0, '3.5 - 3.99' => 0, '4.0' => 0];
        $daftarResponden = [];
        $dilewatiKosong = 0;

        if ($personId !== null) {
            $kodeKaryawan = karyawan::select('id', 'kode_karyawan')->where('id', $personId)->first();

            if ($kodeKaryawan) {
                $rkmList = RKM::whereYear('tanggal_awal', $tahun)
                    ->where(function ($query) use ($kodeKaryawan) {
                        $query->where('instruktur_key', $kodeKaryawan->kode_karyawan)->orWhere('instruktur_key2', $kodeKaryawan->kode_karyawan)->orWhere('asisten_key', $kodeKaryawan->kode_karyawan);
                    })
                    ->select('id', 'instruktur_key', 'instruktur_key2', 'asisten_key')
                    ->get();

                if (!$rkmList->isEmpty()) {
                    $rkmIds = $rkmList->pluck('id')->filter()->toArray();
                    $namaMateriMap = $this->getNamaMateriMap($rkmIds);

                    $feedbacks = Nilaifeedback::whereBetween('created_at', [$start, $end])
                        ->whereIn('id_rkm', $rkmIds)
                        ->select('id_rkm', 'created_at', 'I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8', 'I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b', 'I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as')
                        ->get();

                    foreach ($feedbacks as $fb) {
                        $rkm = $rkmList->firstWhere('id', $fb->id_rkm);
                        if (!$rkm) {
                            continue;
                        }

                        $avg = 0;
                        $peran = '';
                        $scores = [];
                        if ($rkm->instruktur_key == $kodeKaryawan->kode_karyawan) {
                            $scores = [(float) ($fb->I1 ?? 0), (float) ($fb->I2 ?? 0), (float) ($fb->I3 ?? 0), (float) ($fb->I4 ?? 0), (float) ($fb->I5 ?? 0), (float) ($fb->I6 ?? 0), (float) ($fb->I7 ?? 0), (float) ($fb->I8 ?? 0)];
                            $avg = array_sum($scores) / 8;
                        } elseif ($rkm->instruktur_key2 == $kodeKaryawan->kode_karyawan) {
                            $peran = 'Instruktur 2';
                            $scores = [(float) ($fb->I1b ?? 0), (float) ($fb->I2b ?? 0), (float) ($fb->I3b ?? 0), (float) ($fb->I4b ?? 0), (float) ($fb->I5b ?? 0), (float) ($fb->I6b ?? 0), (float) ($fb->I7b ?? 0), (float) ($fb->I8b ?? 0)];
                            $avg = array_sum($scores) / 8;
                        } elseif ($rkm->asisten_key == $kodeKaryawan->kode_karyawan) {
                            $peran = 'Asisten';
                            $scores = [(float) ($fb->I1as ?? 0), (float) ($fb->I2as ?? 0), (float) ($fb->I3as ?? 0), (float) ($fb->I4as ?? 0), (float) ($fb->I5as ?? 0), (float) ($fb->I6as ?? 0), (float) ($fb->I7as ?? 0), (float) ($fb->I8as ?? 0)];
                            $avg = array_sum($scores) / 8;
                        }

                        if (array_sum($scores) <= 0) {
                            ++$dilewatiKosong;
                            continue;
                        }

                        $avg = min(4, max(1, $avg));
                        $allScores[] = $avg;
                        $tglStr = $fb->created_at->format('Y-m-d');
                        $scoreDatePairs[] = ['score' => $avg, 'date' => $tglStr];

                        foreach ($scores as $idx => $val) {
                            $k = 'I' . ($idx + 1);
                            if ($val > 0) {
                                $indikatorStats[$k]['sum'] += $val;
                                $indikatorStats[$k]['n']++;
                                if ($val >= 3.5) {
                                    $indikatorStats[$k]['puas']++;
                                }
                            }
                        }

                        $bucket = $avg >= 4.0 ? '4.0' : ($avg >= 3.5 ? '3.5 - 3.99' : ($avg >= 3.0 ? '3.0 - 3.49' : ($avg >= 2.5 ? '2.5 - 2.99' : '< 2.5')));
                        $sebaran[$bucket]++;

                        $daftarResponden[] = [
                            'tanggal' => $tglStr,
                            'id_rkm' => $fb->id_rkm,
                            'nama_materi' => $namaMateriMap[$fb->id_rkm] ?? '-',
                            'peran' => $peran,
                            'skor' => round($avg, 2),
                            'persen' => round(($avg / 4) * 100, 1),
                            'puas' => $avg >= 3.5,
                        ];
                    }
                }
            }
        } else {
            $feedbacks = Nilaifeedback::whereBetween('created_at', [$start, $end])
                ->select('id_rkm', 'created_at', 'I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8', 'I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b')
                ->get();

            $namaMateriMap = $this->getNamaMateriMap($feedbacks->pluck('id_rkm')->filter()->unique()->values()->all());

            foreach ($feedbacks as $fb) {
                $baseArr = [(float) ($fb->I1 ?? 0), (float) ($fb->I2 ?? 0), (float) ($fb->I3 ?? 0), (float) ($fb->I4 ?? 0), (float) ($fb->I5 ?? 0), (float) ($fb->I6 ?? 0), (float) ($fb->I7 ?? 0), (float) ($fb->I8 ?? 0)];
                $bArr = [(float) ($fb->I1b ?? 0), (float) ($fb->I2b ?? 0), (float) ($fb->I3b ?? 0), (float) ($fb->I4b ?? 0), (float) ($fb->I5b ?? 0), (float) ($fb->I6b ?? 0), (float) ($fb->I7b ?? 0), (float) ($fb->I8b ?? 0)];
                $sumBase = array_sum($baseArr);
                $sumB = array_sum($bArr);

                if ($sumB > 0) {
                    $totalSum = $sumBase + $sumB;
                    $totalItem = 16;
                } else {
                    $totalSum = $sumBase;
                    $totalItem = 8;
                }

                if ($totalSum <= 0) {
                    ++$dilewatiKosong;
                    continue;
                }

                if ($totalItem > 0) {
                    $avg = min(4, max(1, $totalSum / $totalItem));
                    $allScores[] = $avg;
                    $tglStr = $fb->created_at->format('Y-m-d');
                    $scoreDatePairs[] = ['score' => $avg, 'date' => $tglStr];

                    foreach ($baseArr as $idx => $val) {
                        $k = 'I' . ($idx + 1);
                        if ($val > 0) {
                            $indikatorStats[$k]['sum'] += $val;
                            $indikatorStats[$k]['n']++;
                            if ($val >= 3.5) {
                                $indikatorStats[$k]['puas']++;
                            }
                        }
                    }

                    $bucket = $avg >= 4.0 ? '4.0' : ($avg >= 3.5 ? '3.5 - 3.99' : ($avg >= 3.0 ? '3.0 - 3.49' : ($avg >= 2.5 ? '2.5 - 2.99' : '< 2.5')));
                    $sebaran[$bucket]++;

                    $daftarResponden[] = [
                        'tanggal' => $tglStr,
                        'id_rkm' => $fb->id_rkm,
                        'nama_materi' => $namaMateriMap[$fb->id_rkm] ?? '-',
                        'peran' => $sumB > 0 ? 'Instruktur' : 'Instruktur',
                        'skor' => round($avg, 2),
                        'persen' => round(($avg / 4) * 100, 1),
                        'puas' => $avg >= 3.5,
                    ];
                }
            }
        }

        if (empty($allScores)) {
            return $this->getDefaultDetailResponse();
        }

        $totalResponden = count($allScores);
        $respondenPuas = collect($allScores)->filter(fn($skor) => $skor >= 3.5)->count();
        $averageScore = array_sum($allScores) / $totalResponden;

        $progress = round(($averageScore / 4) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgressRaw = [];
        $dailyProgressPerMonthRaw = [];

        foreach ($scoreDatePairs as $pair) {
            $date = Carbon::parse($pair['date']);
            $monthKey = $date->format('Y-m');
            $dayKey = $pair['date'];
            $score = $pair['score'];

            $monthlyData[$monthKey][] = $score;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $score;
            $monthlyProgressRaw[$monthKey][] = $score;
            $dailyProgressPerMonthRaw[$monthKey][$dayKey][] = $score;
        }

        $monthlyAverages = [];
        foreach ($monthlyData as $month => $vals) {
            $monthlyAverages[$month] = round(array_sum($vals) / count($vals), 1);
        }

        $monthlyProgress = [];
        $perBulanRows = [];
        foreach ($monthlyProgressRaw as $month => $vals) {
            $avgM = array_sum($vals) / count($vals);
            $pctM = round(($avgM / 4) * 100, 1);
            $monthlyProgress[$month] = $pctM;
            $puasM = count(array_filter($vals, fn($v) => $v >= 3.5));
            $perBulanRows[] = [
                'bulan' => $month,
                'responden' => count($vals),
                'puas' => $puasM,
                'belum_puas' => count($vals) - $puasM,
                'rata_skor' => round($avgM, 2),
                'persen' => $pctM,
            ];
        }
        usort($perBulanRows, fn($a, $b) => strcmp($a['bulan'], $b['bulan']));

        $dailyProgressPerMonth = [];
        foreach ($dailyProgressPerMonthRaw as $month => $days) {
            foreach ($days as $day => $vals) {
                $dailyProgressPerMonth[$month][$day] = round((array_sum($vals) / count($vals) / 4) * 100, 1);
            }
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $indikatorRows = array_values(
            array_map(
                fn($v) => [
                    'kode' => $v['kode'],
                    'nama' => $v['nama'],
                    'terisi' => $v['n'],
                    'rata' => $v['n'] > 0 ? round($v['sum'] / $v['n'], 2) : 0,
                    'pct_puas' => $v['n'] > 0 ? round(($v['puas'] / $v['n']) * 100, 1) : 0,
                ],
                $indikatorStats,
            ),
        );

        usort($daftarResponden, fn($a, $b) => $a['skor'] <=> $b['skor'] ?: strcmp($b['tanggal'], $a['tanggal']));

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $respondenPuas, 'below' => $totalResponden - $respondenPuas],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'ins_kepuasan',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'untuk_person' => $personId !== null,
                    'total_responden' => $totalResponden,
                    'puas' => $respondenPuas,
                    'belum_puas' => $totalResponden - $respondenPuas,
                    'rata_skor' => round($averageScore, 2),
                    'sebaran' => $sebaran,
                    'indikator' => $indikatorRows,
                    'per_bulan' => $perBulanRows,
                    'daftar_responden' => $daftarResponden,
                    'kontrol' => [['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => array_sum(array_column($perBulanRows, 'responden'))], ['kunci' => 'total_sebaran', 'a' => $totalResponden, 'b' => array_sum($sebaran)], ['kunci' => 'persen_ulang', 'a' => $progress, 'b' => round(($averageScore / 4) * 100, 1)]],
                    'cek' => [['kunci' => 'dilewati_kosong', 'jumlah' => $dilewatiKosong], ['kunci' => 'belum_puas', 'jumlah' => $totalResponden - $respondenPuas]],
                ],
            ],
        ];
    }

    public function calculateUpselingLanjutanMateri($item, $personId): float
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

        $rkmQuery = RKM::whereBetween('tanggal_awal', [$start, $end])
            ->where('tanggal_akhir', '<', now())
            ->where('status', '0')
            ->whereNull('r_k_m_s.deleted_at')
            ->whereHas('peluang', function ($query) {
                $query->where('tentatif', 0);
            });

        if ($personId !== null) {
            $kodeKaryawan = karyawan::select('id', 'kode_karyawan')->find($personId);
            if ($kodeKaryawan) {
                $rkmQuery->where('instruktur_key', $kodeKaryawan->kode_karyawan);
            }
        }

        $totalData = $rkmQuery->count();
        if ($totalData === 0) {
            return 0.0;
        }

        $rkmIds = $rkmQuery->pluck('id');
        $totalRekomendasi = RekomendasiLanjutan::whereIn('id_rkm', $rkmIds)->count();

        return round(($totalRekomendasi / $totalData) * 100, 1);
    }

    public function calculateUpselingLanjutanMateriDetail($itemDetail, $personId): array
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = $this->getDefaultDetailResponse();

        if (!$detail) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $rkmQuery = RKM::with('materi:id,nama_materi')
            ->whereBetween('created_at', [$start, $end])
            ->where('tanggal_akhir', '<', now())
            ->where('status', '0')
            ->whereNull('r_k_m_s.deleted_at')
            ->whereHas('peluang', function ($query) {
                $query->where('tentatif', 0);
            });

        if ($personId !== null) {
            $kodeKaryawan = karyawan::select('id', 'kode_karyawan')->find($personId);
            if (!$kodeKaryawan) {
                return $emptyResponse;
            }
            $rkmQuery->where('instruktur_key', $kodeKaryawan->kode_karyawan);
        }

        $rkms = $rkmQuery->select('id', 'created_at', 'tanggal_awal', 'tanggal_akhir', 'instruktur_key', 'materi_key')->get();
        if ($rkms->isEmpty()) {
            return $emptyResponse;
        }

        $rkmIds = $rkms->pluck('id');
        $rekomendasiCounts = RekomendasiLanjutan::whereIn('id_rkm', $rkmIds)->pluck('id_rkm')->countBy();

        $totalData = $rkms->count();
        $totalRekomendasi = 0;
        $dailyData = [];
        $monthlyDataRaw = [];
        $daftarKelas = [];

        foreach ($rkms as $rkm) {
            $jmlRekom = (int) ($rekomendasiCounts[$rkm->id] ?? 0);
            $hasRekom = $jmlRekom > 0;
            if ($hasRekom) {
                ++$totalRekomendasi;
            }

            $dateObj = Carbon::parse($rkm->created_at);
            $dayKey = $dateObj->format('Y-m-d');
            $monthKey = $dateObj->format('Y-m');

            $dailyData[$dayKey]['total'] = ($dailyData[$dayKey]['total'] ?? 0) + 1;
            $monthlyDataRaw[$monthKey]['total'] = ($monthlyDataRaw[$monthKey]['total'] ?? 0) + 1;

            if ($hasRekom) {
                $dailyData[$dayKey]['rekom'] = ($dailyData[$dayKey]['rekom'] ?? 0) + 1;
                $monthlyDataRaw[$monthKey]['rekom'] = ($monthlyDataRaw[$monthKey]['rekom'] ?? 0) + 1;
            }

            $daftarKelas[] = [
                'id_rkm' => $rkm->id,
                'nama_materi' => $rkm->materi->nama_materi ?? '-',
                'dibuat' => $dayKey,
                'tanggal_awal' => $rkm->tanggal_awal ? Carbon::parse($rkm->tanggal_awal)->format('Y-m-d') : '-',
                'tanggal_akhir' => $rkm->tanggal_akhir ? Carbon::parse($rkm->tanggal_akhir)->format('Y-m-d') : '-',
                'instruktur_key' => $rkm->instruktur_key ?: '-',
                'jumlah_rekomendasi' => $jmlRekom,
                'ada_rekomendasi' => $hasRekom,
            ];
        }

        $progress = $totalData > 0 ? round(($totalRekomendasi / $totalData) * 100, 1) : 0;
        $gapRaw = $progress - $nilaiTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyAverages = [];
        $perBulanRows = [];
        foreach ($monthlyDataRaw as $month => $data) {
            $rekomM = (int) ($data['rekom'] ?? 0);
            $totM = (int) $data['total'];
            $rate = $totM > 0 ? round(($rekomM / $totM) * 100, 1) : 0;
            $monthlyAverages[$month] = $rate;
            $perBulanRows[] = [
                'bulan' => $month,
                'total' => $totM,
                'ada' => $rekomM,
                'belum' => $totM - $rekomM,
                'persen' => $rate,
            ];
        }
        ksort($monthlyAverages);
        usort($perBulanRows, fn($a, $b) => strcmp($a['bulan'], $b['bulan']));

        $dailyBreakdownPerMonth = [];
        foreach ($dailyData as $dayKey => $data) {
            $monthKey = Carbon::parse($dayKey)->format('Y-m');
            $rate = $data['total'] > 0 ? (($data['rekom'] ?? 0) / $data['total']) * 100 : 0;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = round($rate, 1);
        }
        ksort($dailyBreakdownPerMonth);

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            ksort($dailyBreakdownPerMonth[$month]);
        }

        usort($daftarKelas, fn($a, $b) => $a['ada_rekomendasi'] <=> $b['ada_rekomendasi'] ?: strcmp($b['tanggal_akhir'], $a['tanggal_akhir']));
        $belumRekom = $totalData - $totalRekomendasi;

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $totalRekomendasi, 'below' => $belumRekom],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyAverages,
            'daily_progress_per_month' => $dailyBreakdownPerMonth,
            'analisis' => [
                'tipe' => 'ins_upselling',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'untuk_person' => $personId !== null,
                    'total_kelas' => $totalData,
                    'sudah_rekomendasi' => $totalRekomendasi,
                    'belum_rekomendasi' => $belumRekom,
                    'per_bulan' => $perBulanRows,
                    'daftar_kelas' => $daftarKelas,
                    'kontrol' => [['kunci' => 'total_bulan', 'a' => $totalData, 'b' => array_sum(array_column($perBulanRows, 'total'))], ['kunci' => 'rekom_bulan', 'a' => $totalRekomendasi, 'b' => array_sum(array_column($perBulanRows, 'ada'))], ['kunci' => 'persen_ulang', 'a' => $progress, 'b' => $totalData > 0 ? round(($totalRekomendasi / $totalData) * 100, 1) : 0]],
                    'cek' => [['kunci' => 'belum_rekomendasi', 'jumlah' => $belumRekom]],
                ],
            ],
        ];
    }

    public function calculateSertifikasiKompetensiInternal($item, $personId)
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

        $nilaiTarget = (float) $detail->nilai_target;
        $startYear = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endYear = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = detailPersonKPI::where('detailTargetKey', $detail->id);
        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $detailPersons = $query->select('id_karyawan')->get();
        $totalData = $detailPersons->count();

        if ($totalData === 0) {
            return 0.0;
        }

        $karyawanIds = $detailPersons->pluck('id_karyawan');
        $sertifikasiCounts = Sertifikasi::whereIn('user_id', $karyawanIds)
            ->where('tanggal_berlaku_dari', '<=', $endYear)
            ->where(function ($q) use ($startYear) {
                $q->where('tanggal_berlaku_sampai', '>=', $startYear)->orWhereNull('tanggal_berlaku_sampai');
            })
            ->select('user_id')
            ->get()
            ->groupBy('user_id')
            ->map->count();

        $countAchieved = 0;
        foreach ($detailPersons as $personItem) {
            $validSertifikasi = $sertifikasiCounts[$personItem->id_karyawan] ?? 0;

            if ($personId !== null) {
                $countAchieved += $validSertifikasi;
            } else {
                if ($validSertifikasi > 0) {
                    ++$countAchieved;
                }
            }
        }

        if ($personId !== null) {
            $countAchieved = min($countAchieved, $nilaiTarget);
        }

        return (float) $countAchieved;
    }

    public function calculateSertifikasiKompetensiInternalDetail($itemDetail, $personId)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = $this->getDefaultDetailResponse();

        if (is_null($detail) || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $startYear = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endYear = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = detailPersonKPI::where('detailTargetKey', $detail->id);
        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $detailPersons = $query->select('id_karyawan')->get();
        $totalData = $detailPersons->count();

        if ($totalData === 0) {
            return $emptyResponse;
        }

        $karyawanIds = $detailPersons->pluck('id_karyawan');
        $namaMap = karyawan::whereIn('id', $karyawanIds)->pluck('nama_lengkap', 'id');

        $sertifikasisGrouped = Sertifikasi::whereIn('user_id', $karyawanIds)
            ->where('tanggal_berlaku_dari', '<=', $endYear)
            ->where(function ($q) use ($startYear) {
                $q->where('tanggal_berlaku_sampai', '>=', $startYear)->orWhereNull('tanggal_berlaku_sampai');
            })
            ->select('id', 'user_id', 'tanggal_berlaku_dari', 'tanggal_berlaku_sampai')
            ->get()
            ->groupBy('user_id');

        $countAchieved = 0;
        $dailyValues = [];
        $perInstruktur = [];
        $daftarSertifikasi = [];
        $berakhirTahunIni = 0;
        $aktifSepanjangTahun = 0;
        $totalSertifikatAktif = 0;

        foreach ($detailPersons as $personItem) {
            $uid = $personItem->id_karyawan;
            $nama = $namaMap[$uid] ?? 'Karyawan #' . $uid;
            $validSertifikasis = $sertifikasisGrouped[$uid] ?? collect();
            $validSertifikasi = $validSertifikasis->count();
            $totalSertifikatAktif += $validSertifikasi;

            foreach ($validSertifikasis as $cert) {
                $dari = $cert->tanggal_berlaku_dari ? Carbon::parse($cert->tanggal_berlaku_dari) : null;
                $sampai = $cert->tanggal_berlaku_sampai ? Carbon::parse($cert->tanggal_berlaku_sampai) : null;
                $akanBerakhir = $sampai && $sampai->lte($endYear);
                if ($akanBerakhir) {
                    ++$berakhirTahunIni;
                } else {
                    ++$aktifSepanjangTahun;
                }
                $daftarSertifikasi[] = [
                    'id' => $cert->id,
                    'nama' => $nama,
                    'berlaku_dari' => $dari ? $dari->format('Y-m-d') : '-',
                    'berlaku_sampai' => $sampai ? $sampai->format('Y-m-d') : 'Tanpa batas',
                    'berakhir_tahun_ini' => $akanBerakhir,
                ];
            }

            $perInstruktur[] = [
                'nama' => $nama,
                'jumlah' => $validSertifikasi,
                'memenuhi' => $validSertifikasi > 0,
            ];

            if ($personId !== null) {
                $countAchieved += $validSertifikasi;
                foreach ($validSertifikasis as $cert) {
                    $tanggal = Carbon::parse($cert->tanggal_berlaku_dari);
                    if ($tanggal < $startYear) {
                        $tanggal = $startYear;
                    }

                    if ($tanggal >= $startYear && $tanggal <= $endYear) {
                        $dateKey = $tanggal->format('Y-m-d');
                        $dailyValues[$dateKey][] = 1;
                    }
                }
            } else {
                if ($validSertifikasi > 0) {
                    ++$countAchieved;
                    if ($validSertifikasis->isNotEmpty()) {
                        $firstCert = $validSertifikasis->sortBy('tanggal_berlaku_dari')->first();
                        $tanggal = Carbon::parse($firstCert->tanggal_berlaku_dari);
                        if ($tanggal < $startYear) {
                            $tanggal = $startYear;
                        }

                        if ($tanggal >= $startYear && $tanggal <= $endYear) {
                            $dateKey = $tanggal->format('Y-m-d');
                            $dailyValues[$dateKey][] = 1;
                        }
                    }
                }
            }
        }

        if ($personId !== null) {
            $countAchieved = min($countAchieved, $nilaiTarget);
        }

        $progress = $countAchieved;
        $actualTarget = $totalData * $nilaiTarget;
        $gapRaw = $progress - $actualTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $above = $countAchieved;
        $below = $personId !== null ? 0 : $totalData - $countAchieved;

        $dailyAverages = [];
        foreach ($dailyValues as $dateStr => $values) {
            $dailyAverages[$dateStr] = round(array_sum($values) / count($values), 1);
        }

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgressRaw = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyAverages as $dateStr => $avg) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $monthlyProgressRaw[$monthKey][] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $avg * 100;
        }

        $monthlyAverages = [];
        $monthlyProgress = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $avg = array_sum($dailyVals) / count($dailyVals);
            $monthlyAverages[$month] = round($avg, 1);
            $monthlyProgress[$month] = round($avg * 100, 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        usort($perInstruktur, fn($a, $b) => $a['memenuhi'] <=> $b['memenuhi'] ?: $a['jumlah'] <=> $b['jumlah']);
        $belumPunya = count(array_filter($perInstruktur, fn($r) => !$r['memenuhi']));

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'ins_sertifikasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'actual_target' => $actualTarget,
                    'progress' => $progress,
                    'untuk_person' => $personId !== null,
                    'total_peserta' => $totalData,
                    'sudah_bersertifikat' => $totalData - $belumPunya,
                    'belum_bersertifikat' => $belumPunya,
                    'total_sertifikat_aktif' => $totalSertifikatAktif,
                    'aktif_sepanjang_tahun' => $aktifSepanjangTahun,
                    'berakhir_tahun_ini' => $berakhirTahunIni,
                    'per_instruktur' => $perInstruktur,
                    'daftar_sertifikasi' => $daftarSertifikasi,
                    'kontrol' => [['kunci' => 'total_peserta', 'a' => $totalData, 'b' => count($perInstruktur)], ['kunci' => 'total_sertifikat', 'a' => $totalSertifikatAktif, 'b' => count($daftarSertifikasi)]],
                    'cek' => [['kunci' => 'belum_bersertifikat', 'jumlah' => $belumPunya], ['kunci' => 'berakhir_tahun_ini', 'jumlah' => $berakhirTahunIni]],
                ],
            ],
        ];
    }

    public function calculatePelatihanKompetensiEksternal($item, $personId)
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

        $nilaiTarget = (float) $detail->nilai_target;
        $startYear = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endYear = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = detailPersonKPI::where('detailTargetKey', $detail->id);
        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $detailPersons = $query->select('id_karyawan')->get();
        $totalData = $detailPersons->count();

        if ($totalData === 0) {
            return 0.0;
        }

        $karyawanIds = $detailPersons->pluck('id_karyawan');
        $pelatihanCounts = Pelatihan::whereIn('user_id', $karyawanIds)
            ->whereBetween('tanggal_selesai', [$startYear, $endYear])
            ->select('user_id')
            ->get()
            ->groupBy('user_id')
            ->map->count();

        $countAchieved = 0;
        foreach ($detailPersons as $personItem) {
            $validPelatihan = $pelatihanCounts[$personItem->id_karyawan] ?? 0;

            if ($personId !== null) {
                $countAchieved += $validPelatihan;
            } else {
                if ($validPelatihan >= $nilaiTarget) {
                    ++$countAchieved;
                }
            }
        }

        if ($personId !== null) {
            $countAchieved = min($countAchieved, $nilaiTarget);
        }

        return (float) $countAchieved;
    }

    public function calculatePelatihanKompetensiEksternalDetail($itemDetail, $personId)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = $this->getDefaultDetailResponse();

        if (is_null($detail) || is_null($detail->nilai_target) || is_null($detail->detail_jangka)) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $startYear = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endYear = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $query = detailPersonKPI::where('detailTargetKey', $detail->id);
        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $detailPersons = $query->select('id_karyawan')->get();
        $totalData = $detailPersons->count();

        if ($totalData === 0) {
            return $emptyResponse;
        }

        $karyawanIds = $detailPersons->pluck('id_karyawan');
        $namaMap = karyawan::whereIn('id', $karyawanIds)->pluck('nama_lengkap', 'id');

        $pelatihansGrouped = Pelatihan::whereIn('user_id', $karyawanIds)
            ->whereBetween('tanggal_selesai', [$startYear, $endYear])
            ->select('id', 'user_id', 'tanggal_selesai')
            ->get()
            ->groupBy('user_id');

        $countAchieved = 0;
        $dailyValues = [];
        $perInstruktur = [];
        $daftarPelatihan = [];
        $perBulanPelatihan = [];
        $totalPelatihanSelesai = 0;

        foreach ($detailPersons as $personItem) {
            $uid = $personItem->id_karyawan;
            $nama = $namaMap[$uid] ?? 'Karyawan #' . $uid;
            $validPelatihans = $pelatihansGrouped[$uid] ?? collect();
            $validPelatihan = $validPelatihans->count();
            $totalPelatihanSelesai += $validPelatihan;

            foreach ($validPelatihans as $pel) {
                $tgl = Carbon::parse($pel->tanggal_selesai);
                $mKey = $tgl->format('Y-m');
                $perBulanPelatihan[$mKey] = ($perBulanPelatihan[$mKey] ?? 0) + 1;
                $daftarPelatihan[] = [
                    'id' => $pel->id,
                    'nama' => $nama,
                    'tanggal_selesai' => $tgl->format('Y-m-d'),
                    'bulan' => $mKey,
                ];
            }

            $perInstruktur[] = [
                'nama' => $nama,
                'jumlah' => $validPelatihan,
                'target' => $nilaiTarget,
                'kurang' => max(0, $nilaiTarget - $validPelatihan),
                'status' => $validPelatihan >= $nilaiTarget ? 'tercapai' : ($validPelatihan > 0 ? 'sebagian' : 'belum'),
            ];

            if ($personId !== null) {
                $countAchieved += $validPelatihan;
                foreach ($validPelatihans as $cert) {
                    $tanggal = Carbon::parse($cert->tanggal_selesai);
                    if ($tanggal < $startYear) {
                        $tanggal = $startYear;
                    }

                    if ($tanggal >= $startYear && $tanggal <= $endYear) {
                        $dateKey = $tanggal->format('Y-m-d');
                        $dailyValues[$dateKey][] = 1;
                    }
                }
            } else {
                if ($validPelatihan >= $nilaiTarget) {
                    ++$countAchieved;
                    if ($validPelatihans->isNotEmpty()) {
                        $firstCert = $validPelatihans->sortBy('tanggal_selesai')->first();
                        $tanggal = Carbon::parse($firstCert->tanggal_selesai);
                        if ($tanggal < $startYear) {
                            $tanggal = $startYear;
                        }

                        if ($tanggal >= $startYear && $tanggal <= $endYear) {
                            $dateKey = $tanggal->format('Y-m-d');
                            $dailyValues[$dateKey][] = 1;
                        }
                    }
                }
            }
        }

        if ($personId !== null) {
            $countAchieved = min($countAchieved, $nilaiTarget);
        }

        $progress = $countAchieved;
        $actualTarget = $totalData * $nilaiTarget;
        $gapRaw = $progress - $actualTarget;
        $gap = rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $above = $countAchieved;
        $below = $personId !== null ? 0 : $totalData - $countAchieved;

        $dailyAverages = [];
        foreach ($dailyValues as $dateStr => $values) {
            $dailyAverages[$dateStr] = round(array_sum($values) / count($values), 1);
        }

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgressRaw = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyAverages as $dateStr => $avg) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $avg;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $monthlyProgressRaw[$monthKey][] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $avg * 100;
        }

        $monthlyAverages = [];
        $monthlyProgress = [];

        foreach ($monthlyData as $month => $dailyVals) {
            $avg = array_sum($dailyVals) / count($dailyVals);
            $monthlyAverages[$month] = round($avg, 1);
            $monthlyProgress[$month] = round($avg * 100, 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);
        ksort($perBulanPelatihan);

        $perBulanRows = [];
        foreach ($perBulanPelatihan as $bk => $jml) {
            $perBulanRows[] = ['bulan' => $bk, 'jumlah' => $jml];
        }

        usort($perInstruktur, fn($a, $b) => $a['jumlah'] <=> $b['jumlah']);
        usort($daftarPelatihan, fn($a, $b) => strcmp($b['tanggal_selesai'], $a['tanggal_selesai']));

        $tercapaiOrang = count(array_filter($perInstruktur, fn($r) => $r['status'] === 'tercapai'));
        $sebagianOrang = count(array_filter($perInstruktur, fn($r) => $r['status'] === 'sebagian'));
        $belumOrang = count(array_filter($perInstruktur, fn($r) => $r['status'] === 'belum'));

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'ins_pelatihan',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'actual_target' => $actualTarget,
                    'progress' => $progress,
                    'untuk_person' => $personId !== null,
                    'total_peserta' => $totalData,
                    'tercapai_orang' => $tercapaiOrang,
                    'sebagian_orang' => $sebagianOrang,
                    'belum_orang' => $belumOrang,
                    'total_pelatihan' => $totalPelatihanSelesai,
                    'per_bulan' => $perBulanRows,
                    'per_instruktur' => $perInstruktur,
                    'daftar_pelatihan' => $daftarPelatihan,
                    'kontrol' => [['kunci' => 'total_peserta', 'a' => $totalData, 'b' => count($perInstruktur)], ['kunci' => 'total_pelatihan', 'a' => $totalPelatihanSelesai, 'b' => count($daftarPelatihan)]],
                    'cek' => [['kunci' => 'belum_pelatihan', 'jumlah' => $belumOrang], ['kunci' => 'belum_capai_target', 'jumlah' => $sebagianOrang + $belumOrang]],
                ],
            ],
        ];
    }
}
