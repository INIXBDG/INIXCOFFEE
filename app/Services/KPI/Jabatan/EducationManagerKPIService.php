<?php

namespace App\Services\KPI\Jabatan;

use App\Models\ActivityInstruktur;
use App\Models\HariLibur;
use App\Models\karyawan;
use App\Models\Materi;
use App\Models\RKM;
use App\Models\User;
use App\Services\WebsiteInixApiClient;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EducationManagerKPIService
{
    use KPIDefaultResponseTrait;

    public function calculatePengembanganKurikulumPelatihan($item, $personId)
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

        $bulanYangAdaMateri = Materi::whereYear('created_at', $tahun)
            ->selectRaw('COUNT(DISTINCT MONTH(created_at)) as total_bulan')
            ->value('total_bulan') ?? 0;

        return (int) round($bulanYangAdaMateri);
    }

    public function calculatePengembanganKurikulumPelatihanDetail($itemDetail)
    {
        $detail = $itemDetail->detailTargetKPI->first();

        if (is_null($detail) || is_null($detail->detail_jangka)) {
            return [
                'progress' => 0, 'gap' => 0, 'pie_chart' => ['above' => 0, 'below' => 0],
                'monthly_data' => [], 'daily_breakdown_per_month' => [],
                'monthly_progress' => [], 'daily_progress_per_month' => [],
            ];
        }

        $nilaiTarget = (float) ($detail->nilai_target ?? 0);
        $tahun = (int) $detail->detail_jangka;

        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return [
                'progress' => 0, 'gap' => 0, 'pie_chart' => ['above' => 0, 'below' => 0],
                'monthly_data' => [], 'daily_breakdown_per_month' => [],
                'monthly_progress' => [], 'daily_progress_per_month' => [],
            ];
        }

        $materis = Materi::whereYear('created_at', $tahun)
            ->orderBy('created_at', 'desc')
            ->get(['id', 'created_at']);

        $tanpaTanggal = Materi::whereNull('created_at')->count();

        $jumlahPerBulan = [];
        $daftarMateri = [];
        foreach ($materis as $m) {
            $tgl = Carbon::parse($m->created_at);
            $bln = (int) $tgl->month;
            $jumlahPerBulan[$bln] = ($jumlahPerBulan[$bln] ?? 0) + 1;
            $daftarMateri[] = [
                'id' => $m->id,
                'tanggal' => $tgl->format('Y-m-d'),
                'bulan' => $tgl->format('Y-m'),
            ];
        }

        $bulanYangAdaMateriList = array_keys($jumlahPerBulan);
        $bulanYangAdaMateri = count($bulanYangAdaMateriList);
        $totalBulanDalamTahun = 12;

        $progress = (int) round($bulanYangAdaMateri);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $perBulanRows = [];

        for ($m = 1; $m <= 12; ++$m) {
            $monthKey = "{$tahun}-" . str_pad($m, 2, '0', STR_PAD_LEFT);
            $hasMateri = in_array($m, $bulanYangAdaMateriList);
            $monthValue = $hasMateri ? 1.0 : 0.0;

            $monthlyData[$monthKey] = $monthValue;
            $monthlyProgress[$monthKey] = $monthValue * 100;
            $dailyBreakdownPerMonth[$monthKey] = [];
            $dailyProgressPerMonth[$monthKey] = [];

            $perBulanRows[] = [
                'bulan' => $monthKey,
                'ada' => $hasMateri,
                'jumlah_materi' => (int) ($jumlahPerBulan[$m] ?? 0),
            ];
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $bulanKosong = max(0, $totalBulanDalamTahun - $bulanYangAdaMateri);
        $kontrol = [
            ['kunci' => 'bulan_aktif', 'a' => $bulanYangAdaMateri, 'b' => count(array_filter($perBulanRows, fn($r) => $r['ada']))],
            ['kunci' => 'total_materi', 'a' => $materis->count(), 'b' => array_sum(array_column($perBulanRows, 'jumlah_materi'))],
        ];
        $cek = [
            ['kunci' => 'bulan_kosong', 'jumlah' => $bulanKosong],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $bulanYangAdaMateri, 'below' => $totalBulanDalamTahun - $bulanYangAdaMateri],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'edu_kurikulum',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'bulan_aktif' => $bulanYangAdaMateri,
                    'bulan_kosong' => $bulanKosong,
                    'total_materi' => $materis->count(),
                    'per_bulan' => $perBulanRows,
                    'daftar_materi' => $daftarMateri,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculatePeningkatanKnowledgeSharing($item, $personId = null)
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

        $jumlahMingguTerisi = ActivityInstruktur::whereYear('activity_date', $tahun)
            ->where('activity_type', 'Sharing Knowledge')
            ->selectRaw('COUNT(DISTINCT WEEK(activity_date, 3)) as total_minggu')
            ->value('total_minggu') ?? 0;

        return (int) $jumlahMingguTerisi;
    }

    public function calculatePeningkatanKnowledgeSharingDetail($itemDetail, $personId = null)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = [
            'progress' => 0, 'gap' => 0, 'pie_chart' => ['above' => 0, 'below' => 0],
            'monthly_data' => [], 'daily_breakdown_per_month' => [],
            'monthly_progress' => [], 'daily_progress_per_month' => [],
        ];

        if (!$detail || !$detail->detail_jangka || !is_numeric($detail->nilai_target)) {
            return $emptyResponse;
        }

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $totalMingguDalamTahun = Carbon::create($tahun, 1, 1)->weeksInYear;

        $activityData = ActivityInstruktur::select('id', 'activity_date', 'user_id')
            ->whereYear('activity_date', $tahun)
            ->where('activity_type', 'Sharing Knowledge')
            ->orderBy('activity_date', 'desc')
            ->get();

        if ($activityData->isEmpty()) {
            return [
                'progress' => 0,
                'gap' => rtrim(rtrim(sprintf('%.1f', 0 - $nilaiTarget), '0'), '.'),
                'pie_chart' => ['above' => 0, 'below' => $totalMingguDalamTahun],
                'monthly_data' => [], 'daily_breakdown_per_month' => [],
                'monthly_progress' => [], 'daily_progress_per_month' => [],
            ];
        }

        $userIds = $activityData->pluck('user_id')->filter()->unique()->values()->all();
        $pemateriMap = [];
        if (!empty($userIds)) {
            $users = User::with('karyawan:id,nama_lengkap')->whereIn('id', $userIds)->get(['id', 'karyawan_id']);
            foreach ($users as $u) {
                $pemateriMap[$u->id] = $u->karyawan->nama_lengkap ?? ('User #' . $u->id);
            }
        }

        $mingguYangSudahJalan = [];
        $dailyValues = [];
        $monthlyData = [];
        $sesiPerMinggu = [];
        $mingguPerBulan = [];
        $perPemateri = [];
        $daftarSesi = [];
        $tanpaPemateri = 0;

        foreach ($activityData as $activity) {
            $tanggal = Carbon::parse($activity->activity_date);
            $isoWeek = (int) $tanggal->isoWeek;
            $mingguYangSudahJalan[$isoWeek] = true;

            $dateKey = $tanggal->format('Y-m-d');
            $monthKey = $tanggal->format('Y-m');

            $dailyValues[$dateKey] = ($dailyValues[$dateKey] ?? 0) + 1;
            $monthlyData[$monthKey] = ($monthlyData[$monthKey] ?? 0) + 1;
            $sesiPerMinggu[$isoWeek] = ($sesiPerMinggu[$isoWeek] ?? 0) + 1;
            $mingguPerBulan[$monthKey][$isoWeek] = true;

            $namaPemateri = $activity->user_id ? ($pemateriMap[$activity->user_id] ?? ('User #' . $activity->user_id)) : '-';
            if (!$activity->user_id) {
                $tanpaPemateri++;
            }
            $perPemateri[$namaPemateri] = ($perPemateri[$namaPemateri] ?? 0) + 1;

            $daftarSesi[] = [
                'id' => $activity->id,
                'tanggal' => $dateKey,
                'bulan' => $monthKey,
                'minggu_ke' => $isoWeek,
                'pemateri' => $namaPemateri,
            ];
        }

        $jumlahMingguTerisi = count($mingguYangSudahJalan);
        $progress = $jumlahMingguTerisi;
        $gap = $progress - $nilaiTarget;

        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        $monthlyProgress = [];

        foreach ($dailyValues as $dateStr => $totalSesiHariIni) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');

            $dailyBreakdownPerMonth[$monthKey][$dateStr] = $totalSesiHariIni;
            $dailyProgressPerMonth[$monthKey][$dateStr] = $totalSesiHariIni;
        }

        foreach ($monthlyData as $month => $totalSesiBulanIni) {
            $monthlyProgress[$month] = $totalSesiBulanIni;
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);
        arsort($perPemateri);

        $perBulanRows = [];
        for ($m = 1; $m <= 12; ++$m) {
            $mk = sprintf('%d-%02d', $tahun, $m);
            $perBulanRows[] = [
                'bulan' => $mk,
                'sesi' => (int) ($monthlyData[$mk] ?? 0),
                'minggu_unik' => isset($mingguPerBulan[$mk]) ? count($mingguPerBulan[$mk]) : 0,
            ];
        }

        $mingguPeta = [];
        for ($w = 1; $w <= $totalMingguDalamTahun; ++$w) {
            $mingguPeta[] = [
                'minggu' => $w,
                'sesi' => (int) ($sesiPerMinggu[$w] ?? 0),
                'terisi' => isset($mingguYangSudahJalan[$w]),
            ];
        }

        $perPemateriRows = [];
        foreach ($perPemateri as $nama => $jml) {
            $perPemateriRows[] = [
                'nama' => $nama,
                'sesi' => $jml,
                'persen' => $activityData->count() > 0 ? round(($jml / $activityData->count()) * 100, 1) : 0,
            ];
        }

        $mingguGanda = count(array_filter($sesiPerMinggu, fn($n) => $n > 1));
        $kontrol = [
            ['kunci' => 'minggu_terisi', 'a' => $jumlahMingguTerisi, 'b' => count(array_filter($mingguPeta, fn($r) => $r['terisi']))],
            ['kunci' => 'total_sesi', 'a' => $activityData->count(), 'b' => array_sum(array_column($perBulanRows, 'sesi'))],
        ];
        $cek = [
            ['kunci' => 'minggu_kosong', 'jumlah' => max(0, $totalMingguDalamTahun - $jumlahMingguTerisi)],
            ['kunci' => 'minggu_ganda', 'jumlah' => $mingguGanda],
            ['kunci' => 'tanpa_pemateri', 'jumlah' => $tanpaPemateri],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $jumlahMingguTerisi, 'below' => max(0, $totalMingguDalamTahun - $jumlahMingguTerisi)],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'edu_knowledge_sharing',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'total_minggu' => $totalMingguDalamTahun,
                    'minggu_terisi' => $jumlahMingguTerisi,
                    'minggu_kosong' => max(0, $totalMingguDalamTahun - $jumlahMingguTerisi),
                    'total_sesi' => $activityData->count(),
                    'per_bulan' => $perBulanRows,
                    'minggu_peta' => $mingguPeta,
                    'per_pemateri' => $perPemateriRows,
                    'daftar_sesi' => $daftarSesi,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculatePeningkatanKontribusiPelatihan($item)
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

        $targetKelas = 357;
        $startDate = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $endDate = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $totalKelasInternal = RKM::where('tanggal_awal', '<=', $endDate)
            ->where('tanggal_akhir', '>=', $startDate)
            ->whereNotNull('instruktur_key')
            ->where('instruktur_key', '!=', '-')
            ->where('instruktur_key', '!=', 'OL')
            ->where(function ($query) {
                $query->where('instruktur_key2', '!=', 'OL')->orWhereNull('instruktur_key2');
            })
            ->where(function ($query) {
                $query->where('asisten_key', '!=', 'OL')->orWhereNull('asisten_key');
            })
            ->count();

        if ($targetKelas <= 0) {
            return 0.0;
        }

        return round(($totalKelasInternal / $targetKelas) * 100, 2);
    }

    public function calculatePeningkatanKontribusiPelatihanDetail($itemDetail)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = [
            'progress' => 0, 'gap' => 0, 'pie_chart' => ['above' => 0, 'below' => 0],
            'monthly_data' => [], 'daily_breakdown_per_month' => [],
            'monthly_progress' => [], 'daily_progress_per_month' => [],
            'class_breakdown' => [
                'internal' => 0, 'freelance' => 0, 'target' => 0,
                'per_bulan' => [], 'per_instruktur' => [],
            ],
        ];

        if (!$detail || !$detail->detail_jangka) {
            return $emptyResponse;
        }

        $targetKelas = 357;
        $tahun = (int) $detail->detail_jangka;

        if ($targetKelas <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $startDate = Carbon::create($tahun, 1, 1)->startOfDay();
        $endDate = Carbon::create($tahun, 12, 31)->endOfDay();

        $rkms = RKM::with(['instruktur', 'instruktur2', 'asisten'])
            ->select('id', 'tanggal_awal', 'instruktur_key', 'instruktur_key2', 'asisten_key')
            ->where('tanggal_awal', '<=', $endDate)
            ->where('tanggal_akhir', '>=', $startDate)
            ->whereNotNull('instruktur_key')
            ->where('instruktur_key', '!=', '-')
            ->orderBy('tanggal_awal', 'desc')
            ->get();

        $idPeserta = $itemDetail->detailTargetKPI
            ->flatMap(fn($d) => $d->detailPersonKPI->pluck('id_karyawan'))
            ->unique()
            ->values()
            ->all();

        $pesertaMap = karyawan::whereIn('id', $idPeserta)
            ->get(['kode_karyawan', 'nama_lengkap'])
            ->pluck('nama_lengkap', 'kode_karyawan')
            ->toArray();

        $perBulan = [];
        for ($m = 1; $m <= 12; ++$m) {
            $perBulan[sprintf('%d-%02d', $tahun, $m)] = ['internal' => 0, 'freelance' => 0];
        }

        $totalKelasInternal = 0;
        $totalKelasFreelance = 0;
        $dailyValues = [];
        $perInstruktur = [];
        $daftarKelas = [];
        $nonPesertaInternal = 0;

        $totalKelasInternal = 0;
        $totalKelasFreelance = 0;
        $dailyValues = [];
        $perInstruktur = [];
        $daftarKelas = [];
        $namaInstruktur = [];
        $kelasTanpaInstruktur = 0;

        $resolvePengajar = function ($rkm) {
            foreach ([
                ['instruktur_key',  'instruktur'],
                ['instruktur_key2', 'instruktur2'],
                ['asisten_key',     'asisten'],
            ] as [$key, $relation]) {
                $kode = trim((string) ($rkm->{$key} ?? ''));
                $karyawan = $rkm->{$relation};

                if ($kode === '' || $kode === '-' || !$karyawan) {
                    continue;
                }

                return [$kode, $karyawan->nama ?? ($karyawan->nama_lengkap ?? $kode)];
            }

            return [null, null];
        };

        foreach ($rkms as $rkm) {
            $classDate = Carbon::parse($rkm->tanggal_awal);
            if ($classDate > $endDate) {
                continue;
            }
            if ($classDate < $startDate) {
                $classDate = $startDate->copy();
            }

            $dateKey = $classDate->format('Y-m-d');
            $monthKey = $classDate->format('Y-m');
            $isFreelance = ($rkm->instruktur_key === 'OL' || $rkm->instruktur_key2 === 'OL' || $rkm->asisten_key === 'OL');

            if ($isFreelance) {
                ++$totalKelasFreelance;
                $perBulan[$monthKey]['freelance']++;
            } else {
                ++$totalKelasInternal;
                $perBulan[$monthKey]['internal']++;
                $dailyValues[$dateKey] = ($dailyValues[$dateKey] ?? 0) + 1;

                [$kodePengajar, $namaPengajar] = $resolvePengajar($rkm);

                if ($kodePengajar !== null) {
                    $namaInstruktur[$kodePengajar] = $namaPengajar;
                    $perInstruktur[$kodePengajar] = ($perInstruktur[$kodePengajar] ?? 0) + 1;
                } else {
                    $kelasTanpaInstruktur++;
                }
            }

            [$kodeUtama, $namaUtama] = $resolvePengajar($rkm);

            $daftarKelas[] = [
                'id' => $rkm->id,
                'tanggal' => $dateKey,
                'bulan' => $monthKey,
                'instruktur' => $rkm->instruktur_key ?: '-',
                'instruktur_nama' => $rkm->instruktur->nama ?? ($rkm->instruktur->nama_lengkap ?? ($rkm->instruktur_key ?: '-')),
                'instruktur2' => $rkm->instruktur_key2 ?: '-',
                'asisten' => $rkm->asisten_key ?: '-',
                'kategori' => $isFreelance ? 'Freelance (OL)' : 'Internal',
            ];
        }

        $progress = round(($totalKelasInternal / $targetKelas) * 100, 2);
        $gapRaw = $progress - 100;
        $gap = rtrim(rtrim(sprintf('%.2f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];

        foreach ($dailyValues as $dateStr => $total) {
            $date = Carbon::parse($dateStr);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey] = ($monthlyData[$monthKey] ?? 0) + $total;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $total;
        }

        foreach ($monthlyData as $month => $totalBulanIni) {
            $monthlyProgress[$month] = round(($totalBulanIni / $targetKelas) * 100, 2);
        }

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $totalHariIni) {
                $dailyProgressPerMonth[$month][$day] = round(($totalHariIni / $targetKelas) * 100, 2);
            }
            ksort($dailyBreakdownPerMonth[$month]);
            ksort($dailyProgressPerMonth[$month]);
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $perBulanRows = [];
        foreach ($perBulan as $bulan => $v) {
            $perBulanRows[] = [
                'bulan' => $bulan,
                'internal' => $v['internal'],
                'freelance' => $v['freelance'],
            ];
        }

        arsort($perInstruktur);
        $perInstrukturRows = [];
        foreach ($perInstruktur as $kunci => $jumlah) {
            $perInstrukturRows[] = [
                'kode' => $kunci,
                'nama' => $namaInstruktur[$kunci] ?? $kunci,
                'jumlah' => $jumlah,
                'persen' => $totalKelasInternal > 0 ? round(($jumlah / $totalKelasInternal) * 100, 1) : 0,
            ];
        }

        arsort($perInstruktur);
        $perInstrukturRows = [];
        foreach ($perInstruktur as $kunci => $jumlah) {
            $perInstrukturRows[] = [
                'kode' => $kunci,
                'nama' => $pesertaMap[$kunci] ?? $kunci,
                'jumlah' => $jumlah,
                'persen' => $totalKelasInternal > 0 ? round(($jumlah / $totalKelasInternal) * 100, 1) : 0,
            ];
        }

        $kontrol = [
            ['kunci' => 'kelas_internal', 'a' => $totalKelasInternal, 'b' => array_sum(array_column($perBulanRows, 'internal'))],
            ['kunci' => 'kelas_freelance', 'a' => $totalKelasFreelance, 'b' => array_sum(array_column($perBulanRows, 'freelance'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($totalKelasInternal / $targetKelas) * 100, 2)],
        ];
        $cek = [
            ['kunci' => 'kelas_freelance', 'jumlah' => $totalKelasFreelance],
            ['kunci' => 'kelas_tanpa_instruktur', 'jumlah' => $kelasTanpaInstruktur],
            ['kunci' => 'sisa_target_kelas', 'jumlah' => max(0, $targetKelas - $totalKelasInternal)],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $totalKelasInternal, 'below' => max(0, $targetKelas - $totalKelasInternal)],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'class_breakdown' => [
                'internal' => $totalKelasInternal,
                'freelance' => $totalKelasFreelance,
                'target' => $targetKelas,
                'per_bulan' => $perBulanRows,
                'per_instruktur' => $perInstrukturRows,
            ],
            'analisis' => [
                'tipe' => 'edu_kontribusi_pelatihan',
                'data' => [
                    'tahun' => $tahun,
                    'target_kelas' => $targetKelas,
                    'progress' => $progress,
                    'internal' => $totalKelasInternal,
                    'freelance' => $totalKelasFreelance,
                    'total_kelas' => $totalKelasInternal + $totalKelasFreelance,
                    'sisa_target' => max(0, $targetKelas - $totalKelasInternal),
                    'per_bulan' => $perBulanRows,
                    'per_instruktur' => $perInstrukturRows,
                    'daftar_kelas' => $daftarKelas,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    public function calculateEvaluasiKinerjaInstruktur($item, $personId = null)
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

        $instrukturs = karyawan::where('Divisi', '!=', 'Direksi')
            ->where('status_aktif', '1')
            ->whereIn('jabatan', ['Instruktur', 'Education Manager'])
            ->where('kode_karyawan', 'NOT LIKE', 'OL%')
            ->whereNotNull('nip')
            ->get();

        if ($instrukturs->isEmpty()) {
            return 0;
        }

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = min(Carbon::create($tahun, 12, 31), now());

        if ($startDate > $endDate) {
            return 0;
        }

        $period = CarbonPeriod::create($startDate, $endDate);
        $liburNasional = HariLibur::whereBetween('tanggal', [$startDate, $endDate])
            ->pluck('tanggal')
            ->map(fn($tanggal) => Carbon::parse($tanggal)->toDateString())
            ->toArray();

        $instrukturIds = $instrukturs->pluck('id');

        $activitiesByDate = ActivityInstruktur::whereYear('activity_date', $tahun)
            ->whereIn('user_id', $instrukturIds)
            ->selectRaw('DATE(activity_date) as tanggal, COUNT(DISTINCT user_id) as aktif_count')
            ->groupBy('tanggal')
            ->pluck('aktif_count', 'tanggal')
            ->toArray();

        $totalHariKerja = 0;
        $totalAktif = 0;

        foreach ($period as $date) {
            $dateKey = $date->toDateString();

            if ($date->isWeekend() || in_array($dateKey, $liburNasional)) {
                continue;
            }

            ++$totalHariKerja;
            if (isset($activitiesByDate[$dateKey])) {
                $totalAktif += $activitiesByDate[$dateKey];
            }
        }

        $totalKemungkinan = $totalHariKerja * $instrukturs->count();

        if ($totalKemungkinan == 0) {
            return 0;
        }

        return round(($totalAktif / $totalKemungkinan) * 100, 2);
    }

    public function calculateEvaluasiKinerjaInstrukturDetail($itemDetail, $personId = null)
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

        $nilaiTarget = (float) $detail->nilai_target;
        $tahun = (int) $detail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $instrukturs = karyawan::where('Divisi', '!=', 'Direksi')
            ->where('status_aktif', '1')
            ->whereIn('jabatan', ['Instruktur', 'Education Manager'])
            ->where('kode_karyawan', 'NOT LIKE', 'OL%')
            ->whereNotNull('nip')
            ->get();

        if ($instrukturs->isEmpty()) {
            return $emptyResponse;
        }

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = min(Carbon::create($tahun, 12, 31), now());

        if ($startDate > $endDate) {
            return $emptyResponse;
        }

        $period = CarbonPeriod::create($startDate, $endDate);
        $liburNasional = HariLibur::whereBetween('tanggal', [$startDate, $endDate])
            ->pluck('tanggal')
            ->map(fn($tanggal) => Carbon::parse($tanggal)->toDateString())
            ->toArray();

        $instrukturIds = $instrukturs->pluck('id');
        $countInstrukturs = $instrukturs->count();

        $activitiesByDate = ActivityInstruktur::whereYear('activity_date', $tahun)
            ->whereIn('user_id', $instrukturIds)
            ->selectRaw('DATE(activity_date) as tanggal, COUNT(DISTINCT user_id) as aktif_count')
            ->groupBy('tanggal')
            ->pluck('aktif_count', 'tanggal')
            ->toArray();

        $rawPerUserDate = ActivityInstruktur::whereYear('activity_date', $tahun)
            ->whereIn('user_id', $instrukturIds)
            ->selectRaw('user_id, DATE(activity_date) as tanggal, COUNT(*) as jml')
            ->groupBy('user_id', 'tanggal')
            ->get();

        $hariKerjaSet = [];
        $totalHariKerja = 0;
        $totalAktif = 0;
        $dailyValues = [];
        $liburDilewati = 0;

        foreach ($period as $date) {
            $dateKey = $date->toDateString();

            if ($date->isWeekend()) {
                continue;
            }
            if (in_array($dateKey, $liburNasional)) {
                $liburDilewati++;
                continue;
            }

            ++$totalHariKerja;
            $hariKerjaSet[$dateKey] = true;
            $aktifHariIni = $activitiesByDate[$dateKey] ?? 0;
            $totalAktif += $aktifHariIni;
            $dailyValues[$dateKey] = $aktifHariIni;
        }

        $totalKemungkinan = $totalHariKerja * $countInstrukturs;
        if ($totalKemungkinan == 0) {
            return $emptyResponse;
        }

        $progress = round(($totalAktif / $totalKemungkinan) * 100, 2);
        $gapRaw = $progress - 100;
        $gap = rtrim(rtrim(sprintf('%.2f', $gapRaw), '0'), '.');

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];

        foreach ($dailyValues as $dateStr => $total) {
            $monthKey = Carbon::parse($dateStr)->format('Y-m');
            $monthlyData[$monthKey][] = $total;
            $dailyBreakdownPerMonth[$monthKey][$dateStr] = $total;
        }

        $monthlyAverages = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $perBulanRows = [];

        foreach ($monthlyData as $month => $vals) {
            $avg = array_sum($vals) / count($vals);
            $monthlyAverages[$month] = round($avg, 2);
            $pct = round(($avg / $countInstrukturs) * 100, 2);
            $monthlyProgress[$month] = $pct;
            $perBulanRows[] = [
                'bulan' => $month,
                'hari_kerja' => count($vals),
                'total_aktif' => array_sum($vals),
                'rata_aktif' => round($avg, 2),
                'persen' => $pct,
            ];
        }

        foreach ($dailyBreakdownPerMonth as $month => $days) {
            foreach ($days as $day => $totalHariIni) {
                $dailyProgressPerMonth[$month][$day] = round(($totalHariIni / $countInstrukturs) * 100, 2);
            }
            ksort($dailyBreakdownPerMonth[$month]);
            ksort($dailyProgressPerMonth[$month]);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);

        $userHariAktif = [];
        $userTotalAktivitas = [];
        foreach ($rawPerUserDate as $row) {
            if (!isset($hariKerjaSet[$row->tanggal])) {
                continue;
            }
            $uid = (int) $row->user_id;
            $userHariAktif[$uid] = ($userHariAktif[$uid] ?? 0) + 1;
            $userTotalAktivitas[$uid] = ($userTotalAktivitas[$uid] ?? 0) + (int) $row->jml;
        }

        $perInstrukturRows = [];
        $instrukturNol = 0;
        foreach ($instrukturs as $ins) {
            $ha = (int) ($userHariAktif[$ins->id] ?? 0);
            $ta = (int) ($userTotalAktivitas[$ins->id] ?? 0);
            if ($ha === 0) {
                $instrukturNol++;
            }
            $perInstrukturRows[] = [
                'nama' => $ins->nama_lengkap ?? ($ins->kode_karyawan ?: ('ID #' . $ins->id)),
                'jabatan' => $ins->jabatan ?? '-',
                'hari_aktif' => $ha,
                'hari_kerja' => $totalHariKerja,
                'total_aktivitas' => $ta,
                'persen' => $totalHariKerja > 0 ? round(($ha / $totalHariKerja) * 100, 1) : 0,
            ];
        }
        usort($perInstrukturRows, fn($a, $b) => $b['persen'] <=> $a['persen'] ?: strcmp($a['nama'], $b['nama']));

        $hariNolAktif = count(array_filter($dailyValues, fn($v) => $v === 0));
        $daftarHari = [];
        foreach (array_reverse($dailyValues, true) as $tgl => $jml) {
            $daftarHari[] = [
                'tanggal' => $tgl,
                'aktif' => $jml,
                'tidak_aktif' => max(0, $countInstrukturs - $jml),
                'persen' => round(($jml / $countInstrukturs) * 100, 1),
            ];
        }

        $kontrol = [
            ['kunci' => 'hari_kerja', 'a' => $totalHariKerja, 'b' => array_sum(array_column($perBulanRows, 'hari_kerja'))],
            ['kunci' => 'total_aktif', 'a' => $totalAktif, 'b' => array_sum(array_column($perBulanRows, 'total_aktif'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($totalAktif / $totalKemungkinan) * 100, 2)],
        ];
        $cek = [
            ['kunci' => 'hari_tanpa_aktivitas', 'jumlah' => $hariNolAktif],
            ['kunci' => 'instruktur_belum_aktif', 'jumlah' => $instrukturNol],
            ['kunci' => 'libur_dilewati', 'jumlah' => $liburDilewati],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $totalAktif, 'below' => max(0, $totalKemungkinan - $totalAktif)],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'edu_evaluasi_instruktur',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'jumlah_instruktur' => $countInstrukturs,
                    'total_hari_kerja' => $totalHariKerja,
                    'total_kemungkinan' => $totalKemungkinan,
                    'total_aktif' => $totalAktif,
                    'per_bulan' => $perBulanRows,
                    'per_instruktur' => $perInstrukturRows,
                    'daftar_hari' => $daftarHari,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }

    private function getFilteredArticles(?int $tahun = null)
    {
        $cacheKey = 'website_inix:filtered_articles:' . ($tahun ?? 'all');
        $ttl = max(0, (int) config('services.website_inix.articles_cache_ttl', 300));

        $fetch = function () use ($tahun) {
            $articles = collect();

            try {
                $response = app(WebsiteInixApiClient::class)->getArticles($tahun);
            } catch (ConnectionException $e) {
                Log::warning('EducationManagerKPIService: gagal terhubung ke WebsiteInix /api/articles', [
                    'error' => $e->getMessage(),
                ]);

                return null;
            }

            if (!$response->successful()) {
                Log::warning('EducationManagerKPIService: WebsiteInix /api/articles mengembalikan error', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $apiData = $response->json('data', []);
            if (!is_array($apiData)) {
                return null;
            }

            $educationUsers = User::query()
                ->select(['id', 'karyawan_id', 'id_instruktur'])
                ->with(['karyawan:id,nama_lengkap,divisi'])
                ->whereNotNull('id_instruktur')
                ->whereHas('karyawan', fn ($q) => $q->where('divisi', 'Education'))
                ->get();

            $userMap = [];
            foreach ($educationUsers as $user) {
                $name = strtolower(trim((string) ($user->karyawan->nama_lengkap ?? '')));
                if ($name !== '') {
                    $userMap[$name] = $user->karyawan->nama_lengkap;
                }
            }

            foreach ($apiData as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $pembuat = strtolower(trim((string) ($item['pembuat'] ?? '')));
                if ($pembuat !== '' && isset($userMap[$pembuat])) {
                    $item['nama_lengkap_pembuat'] = $userMap[$pembuat];
                    $articles->push($item);
                }
            }

            return $articles->values()->all();
        };

        $cachedArticles = $ttl > 0 ? Cache::get($cacheKey) : null;
        if (!is_array($cachedArticles)) {
            $fetched = $fetch();
            if (is_array($fetched)) {
                $cachedArticles = $fetched;
                if ($ttl > 0) {
                    Cache::put($cacheKey, $cachedArticles, now()->addSeconds($ttl));
                }
            } else {
                $cachedArticles = [];
            }
        }

        return [
            'status' => 'success',
            'message' => 'Data artikel berhasil diproses',
            'data' => collect($cachedArticles),
        ];
    }

    public function calculatePembuatanArtikel($item, $personId)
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

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = Carbon::create($tahun, 12, 31);

        $response = $this->getFilteredArticles($tahun);
        $apiArtikel = collect($response['data'] ?? []);

        $totalData = $apiArtikel->filter(function ($article) use ($startDate, $endDate) {
            if (empty($article['tanggal'])) {
                return false;
            }
            try {
                $tanggal = Carbon::parse($article['tanggal']);
                return $tanggal->between($startDate, $endDate);
            } catch (\Throwable) {
                return false;
            }
        })->count();

        if ($totalData == 0) {
            return 0;
        }

        return round(($totalData / 24) * 100, 2);
    }

    public function calculatePembuatanArtikelDetail($itemDetail)
    {
        $detail = $itemDetail->detailTargetKPI->first();
        $emptyResponse = [
            'progress' => 0, 'gap' => -24, 'pie_chart' => ['above' => 0, 'below' => 24],
            'monthly_data' => [], 'daily_breakdown_per_month' => [],
            'monthly_progress' => [], 'daily_progress_per_month' => [],
        ];

        if (!$detail || !$detail->detail_jangka) {
            return $emptyResponse;
        }

        $tahun = (int) $detail->detail_jangka;
        if ($tahun < 2000 || $tahun > now()->year + 5) {
            return $emptyResponse;
        }

        $startDate = Carbon::create($tahun, 1, 1);
        $endDate = Carbon::create($tahun, 12, 31);

        $response = $this->getFilteredArticles($tahun);
        $apiArtikel = collect($response['data'] ?? []);

        $tanpaTanggal = 0;
        $getData = $apiArtikel->filter(function ($article) use ($startDate, $endDate, &$tanpaTanggal) {
            if (empty($article['tanggal'])) {
                $tanpaTanggal++;
                return false;
            }
            try {
                $tanggal = Carbon::parse($article['tanggal']);
                return $tanggal->between($startDate, $endDate);
            } catch (\Throwable) {
                $tanpaTanggal++;
                return false;
            }
        });

        $totalData = $getData->count();

        if ($totalData == 0) {
            return $emptyResponse;
        }

        $progress = round(($totalData / 24) * 100, 2);
        $gap = $totalData - 24;

        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $perPenulis = [];
        $daftarArtikel = [];

        foreach ($getData as $idx => $article) {
            $tanggal = Carbon::parse($article['tanggal']);
            $monthKey = $tanggal->format('Y-m');
            $dayKey = $tanggal->format('Y-m-d');

            $monthlyData[$monthKey] = ($monthlyData[$monthKey] ?? 0) + 1;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = ($dailyBreakdownPerMonth[$monthKey][$dayKey] ?? 0) + 1;

            $penulis = trim((string) ($article['nama_lengkap_pembuat'] ?? ($article['pembuat'] ?? '-')));
            $perPenulis[$penulis] = ($perPenulis[$penulis] ?? 0) + 1;

            $daftarArtikel[] = [
                'no' => count($daftarArtikel) + 1,
                'tanggal' => $dayKey,
                'bulan' => $monthKey,
                'penulis' => $penulis,
                'judul' => (string) ($article['judul'] ?? ($article['title'] ?? '-')),
            ];
        }

        foreach ($monthlyData as $month => $count) {
            $monthlyProgress[$month] = round(($count / 24) * 100, 2);
            foreach ($dailyBreakdownPerMonth[$month] as $day => $dailyCount) {
                $dailyProgressPerMonth[$month][$day] = round(($dailyCount / 24) * 100, 2);
            }
        }

        ksort($monthlyData);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgress);
        ksort($dailyProgressPerMonth);
        arsort($perPenulis);
        usort($daftarArtikel, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        $perBulanRows = [];
        $bulanKosong = 0;
        for ($m = 1; $m <= 12; ++$m) {
            $mk = sprintf('%d-%02d', $tahun, $m);
            $jml = (int) ($monthlyData[$mk] ?? 0);
            if ($jml === 0) {
                $bulanKosong++;
            }
            $perBulanRows[] = [
                'bulan' => $mk,
                'jumlah' => $jml,
                'persen_target' => round(($jml / 24) * 100, 2),
            ];
        }

        $perPenulisRows = [];
        foreach ($perPenulis as $nama => $jml) {
            $perPenulisRows[] = [
                'nama' => $nama,
                'jumlah' => $jml,
                'persen' => round(($jml / $totalData) * 100, 1),
            ];
        }

        $kontrol = [
            ['kunci' => 'total_artikel', 'a' => $totalData, 'b' => array_sum(array_column($perBulanRows, 'jumlah'))],
            ['kunci' => 'total_penulis', 'a' => $totalData, 'b' => array_sum(array_column($perPenulisRows, 'jumlah'))],
            ['kunci' => 'persen', 'a' => $progress, 'b' => round(($totalData / 24) * 100, 2)],
        ];
        $cek = [
            ['kunci' => 'bulan_tanpa_artikel', 'jumlah' => $bulanKosong],
            ['kunci' => 'tanpa_tanggal', 'jumlah' => $tanpaTanggal],
            ['kunci' => 'sisa_target_artikel', 'jumlah' => max(0, 24 - $totalData)],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $totalData, 'below' => max(0, 24 - $totalData)],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'edu_artikel',
                'data' => [
                    'tahun' => $tahun,
                    'target_artikel' => 24,
                    'progress' => $progress,
                    'total_artikel' => $totalData,
                    'sisa_target' => max(0, 24 - $totalData),
                    'jumlah_penulis' => count($perPenulisRows),
                    'per_bulan' => $perBulanRows,
                    'per_penulis' => $perPenulisRows,
                    'daftar_artikel' => $daftarArtikel,
                    'kontrol' => $kontrol,
                    'cek' => $cek,
                ],
            ],
        ];
    }
}