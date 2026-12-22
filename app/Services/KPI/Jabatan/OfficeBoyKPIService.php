<?php

namespace App\Services\KPI\Jabatan;

use App\Models\Nilaifeedback;
use App\Models\Feedback;
use App\Models\KontrolTugas;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OfficeBoyKPIService
{
    use KPIDefaultResponseTrait;

    public function calculateFeedbackKebersihanDanKenyamanan($item, $personId)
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

        $feedbacks = Nilaifeedback::select('P3', 'P5', 'P7')
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($feedbacks->isEmpty()) {
            return 0;
        }

        $kunciAspek = ['P3', 'P5', 'P7'];
        $totalResponden = 0;
        $respondenPuas = 0;

        foreach ($feedbacks as $fb) {
            $jumlah = 0.0;
            foreach ($kunciAspek as $k) {
                $jumlah += (float) ($fb->{$k} ?? 0);
            }

            $avg = min(4, max(1, $jumlah / count($kunciAspek)));
            $totalResponden++;

            if ($avg >= 3.5) {
                $respondenPuas++;
            }
        }

        return round(($respondenPuas / $totalResponden) * 100, 1);
    }

    public function calculateFeedbackKebersihanDanKenyamananDetail($itemDetail, $personId = null)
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
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($feedbacks->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $batas = 3.5;
        $kunciAspek = ['P3', 'P5', 'P7'];
        $aspek = [];
        foreach ($kunciAspek as $k) {
            $aspek[$k] = ['kunci' => $k, 'dijawab' => 0, 'jumlah' => 0.0, 'baik' => 0, 'kosong' => 0];
        }

        $totalResponden = 0;
        $respondenPuas = 0;
        $jumlahAvg = 0.0;
        $monthlyData = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $perBulanSesi = [];
        $perKelas = [];
        $dataPerBulan = [];
        $semuaKosong = 0;
        $sebagianKosong = 0;
        $tanpaKelas = 0;
        $luarSkala = 0;

        foreach ($feedbacks as $fb) {
            $nilai = [];
            $kosongBaris = 0;

            foreach ($kunciAspek as $k) {
                $raw = $fb->{$k};
                $v = (float) ($raw ?? 0);
                $nilai[] = $v;

                if ($raw === null || $raw === '' || $v <= 0) {
                    ++$aspek[$k]['kosong'];
                    ++$kosongBaris;
                    continue;
                }

                ++$aspek[$k]['dijawab'];
                $aspek[$k]['jumlah'] += $v;
                if ($v >= 3) {
                    ++$aspek[$k]['baik'];
                }
                if ($v > 4) {
                    ++$luarSkala;
                }
            }

            if ($kosongBaris === count($kunciAspek)) {
                ++$semuaKosong;
            } elseif ($kosongBaris > 0) {
                ++$sebagianKosong;
            }

            $avg = min(4, max(1, array_sum($nilai) / count($kunciAspek)));
            $puasBaris = $avg >= $batas ? 1 : 0;
            $pct = round($avg * 25, 1);

            ++$totalResponden;
            $respondenPuas += $puasBaris;
            $jumlahAvg += $avg;

            $date = Carbon::parse($fb->created_at);
            $monthKey = $date->format('Y-m');
            $dayKey = $date->format('Y-m-d');

            $monthlyData[$monthKey][] = $avg;
            $monthlyProgress[$monthKey][] = $pct;
            $dailyBreakdownPerMonth[$monthKey][$dayKey] = $avg;
            $dailyProgressPerMonth[$monthKey][$dayKey] = $pct;

            $perBulanSesi[$monthKey] = [
                'total' => ($perBulanSesi[$monthKey]['total'] ?? 0) + 1,
                'puas' => ($perBulanSesi[$monthKey]['puas'] ?? 0) + $puasBaris,
                'jumlah' => ($perBulanSesi[$monthKey]['jumlah'] ?? 0) + $avg,
            ];

            $materi = $fb->rkm?->materi?->nama_materi;
            $tanggalKelas = $fb->rkm?->tanggal_awal ? Carbon::parse($fb->rkm->tanggal_awal)->format('Y-m-d') : null;

            if (!$materi || !$tanggalKelas) {
                ++$tanpaKelas;
                $kunciKelas = '__tanpa__';
                $materi = 'Tanpa data kelas';
                $tanggalKelas = null;
            } else {
                $kunciKelas = $materi.'|'.$tanggalKelas;
            }

            $perKelas[$kunciKelas] = [
                'materi' => $materi,
                'tanggal' => $tanggalKelas,
                'total' => ($perKelas[$kunciKelas]['total'] ?? 0) + 1,
                'puas' => ($perKelas[$kunciKelas]['puas'] ?? 0) + $puasBaris,
                'jumlah' => ($perKelas[$kunciKelas]['jumlah'] ?? 0) + $avg,
            ];

            $dataPerBulan[$monthKey][] = [
                'tanggal' => $dayKey,
                'materi' => $materi,
                'perusahaan' => $fb->rkm?->perusahaan?->nama_perusahaan,
                'tanggal_kelas' => $tanggalKelas,
                'nilai' => $nilai,
                'rata' => round($avg, 2),
                'puas' => (bool) $puasBaris,
                'kesan' => $fb->U1,
                'saran' => $fb->U2,
            ];
        }

        $progress = round(($respondenPuas / $totalResponden) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        if ($gap === '') {
            $gap = '0';
        }

        $monthlyAverages = [];
        $monthlyProgressAverages = [];
        foreach ($monthlyData as $month => $dailyVals) {
            $monthlyAverages[$month] = round(array_sum($dailyVals) / count($dailyVals), 1);
            $monthlyProgressAverages[$month] = round(array_sum($monthlyProgress[$month]) / count($monthlyProgress[$month]), 1);
        }

        ksort($monthlyAverages);
        ksort($dailyBreakdownPerMonth);
        ksort($monthlyProgressAverages);
        ksort($dailyProgressPerMonth);
        ksort($perBulanSesi);

        $perBulanOut = [];
        foreach ($perBulanSesi as $bulan => $v) {
            $perBulanOut[$bulan] = ['total' => $v['total'], 'puas' => $v['puas'], 'avg' => round($v['jumlah'] / $v['total'], 2)];
        }

        $aspekOut = array_values(array_map(fn ($x) => [
            'kunci' => $x['kunci'],
            'dijawab' => $x['dijawab'],
            'baik' => $x['baik'],
            'kosong' => $x['kosong'],
            'rata' => $x['dijawab'] > 0 ? round($x['jumlah'] / $x['dijawab'], 2) : 0,
        ], $aspek));

        $pertanyaan = Feedback::where('kategori_feedback', 'Fasilitas Laboratium')
            ->orderBy('id')
            ->get()
            ->values();

        foreach ($aspekOut as $i => $x) {
            $aspekOut[$i]['label'] = $pertanyaan[$i]->pertanyaan ?? 'Aspek ' . $x['kunci'];
        }

        $kelasList = collect($perKelas)
            ->map(fn ($v) => [
                'materi' => $v['materi'],
                'tanggal' => $v['tanggal'],
                'total' => $v['total'],
                'puas' => $v['puas'],
                'avg' => round($v['jumlah'] / $v['total'], 2),
            ])
            ->sortBy('avg')
            ->values();

        $kurang = ($nilaiTarget < 100 && $progress < $nilaiTarget)
            ? max(0, (int) ceil((($nilaiTarget / 100) * $totalResponden - $respondenPuas) / (1 - $nilaiTarget / 100)))
            : 0;

        $totalBulan = array_sum(array_column($perBulanSesi, 'total'));
        $puasBulan = array_sum(array_column($perBulanSesi, 'puas'));

        $analisis = [
            'tipe' => 'ob_kebersihan',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'batas' => $batas,
                'progress' => $progress,
                'total' => $totalResponden,
                'puas' => $respondenPuas,
                'rata_skor' => round($jumlahAvg / $totalResponden, 2),
                'kurang_puas' => $kurang,
                'aspek' => $aspekOut,
                'per_bulan' => $perBulanOut,
                'data_per_bulan' => $dataPerBulan,
                'per_kelas' => $kelasList->take(300)->all(),
                'total_kelas' => $kelasList->count(),
                'kontrol' => [
                    ['kunci' => 'total_db', 'a' => $totalResponden, 'b' => Nilaifeedback::whereBetween('created_at', [$start, $end])->count()],
                    ['kunci' => 'total_bulan', 'a' => $totalResponden, 'b' => $totalBulan],
                    ['kunci' => 'total_kelas', 'a' => $totalResponden, 'b' => array_sum(array_column($perKelas, 'total'))],
                    ['kunci' => 'puas_bulan', 'a' => $respondenPuas, 'b' => $puasBulan],
                    ['kunci' => 'persen', 'a' => $progress, 'b' => $totalBulan > 0 ? round(($puasBulan / $totalBulan) * 100, 1) : 0],
                ],
                'cek' => [
                    ['kunci' => 'semua_kosong', 'jumlah' => $semuaKosong],
                    ['kunci' => 'sebagian_kosong', 'jumlah' => $sebagianKosong],
                    ['kunci' => 'tanpa_kelas', 'jumlah' => $tanpaKelas],
                    ['kunci' => 'luar_skala', 'jumlah' => $luarSkala],
                ],
            ],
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
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => $analisis,
        ];
    }

    public function calculatePenyelesaianTugasHarian($item, $personId)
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

        $query = KontrolTugas::whereYear('created_at', $tahun);

        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $jumlahTugas = $query->count();

        if ($jumlahTugas === 0) {
            return 0;
        }

        $jumlahTugasSelesai = (clone $query)->where('status', '1')->count();

        return round(($jumlahTugasSelesai / $jumlahTugas) * 100, 1);
    }

    public function calculatePenyelesaianTugasHarianDetail($itemDetail, $personId = null)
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

        $query = KontrolTugas::with(['kategoriDaftarTugas', 'karyawan'])->whereYear('created_at', $tahun);

        if ($personId !== null) {
            $query->where('id_karyawan', $personId);
        }

        $tugas = $query->get();

        if ($tugas->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $hariIni = now()->startOfDay();
        $jumlahTugas = $tugas->count();
        $jumlahTugasSelesai = 0;
        $selesaiFoto = 0;
        $selesaiTanpaFoto = 0;
        $belum = 0;
        $belumLewat = 0;
        $tanpaKaryawan = 0;
        $tanpaKategori = 0;
        $tanpaDeadline = 0;
        $deadlineBeda = 0;
        $perBulan = [];
        $perHari = [];
        $perKar = [];
        $perKat = [];
        $perTipe = [];
        $belumList = [];
        $tanpaFotoList = [];
        $kunciGanda = [];
        $tugasPerHari = [];

        foreach ($tugas as $t) {
            $dibuat = Carbon::parse($t->created_at);
            $monthKey = $dibuat->format('Y-m');
            $dayKey = $dibuat->format('Y-m-d');
            $selesai = $t->status == 1;
            $bukti = $this->bacaBukti($t->bukti);
            $adaFoto = !empty($bukti['after']);
            $deadline = $this->tanggalAman($t->Deadline_Date);

            $judul = $t->kategoriDaftarTugas?->judul_kategori;
            $tipe = $t->kategoriDaftarTugas?->Tipe ?: '-';
            $turunan = $t->kategoriDaftarTugas?->tipe_turunan;
            $namaOb = $t->karyawan?->nama_lengkap;
            $idOb = $t->id_karyawan ?: 0;

            if (!$namaOb) {
                ++$tanpaKaryawan;
            }
            if (!$judul) {
                ++$tanpaKategori;
            }
            if (!$deadline) {
                ++$tanpaDeadline;
            } elseif ((int) $deadline->year !== $tahun) {
                ++$deadlineBeda;
            }

            $namaOb = $namaOb ?: 'Tanpa karyawan';
            $judul = $judul ?: 'Tanpa kategori';
            $lewat = !$selesai && $deadline && $deadline->lt($hariIni);

            $perBulan[$monthKey] = [
                'total' => ($perBulan[$monthKey]['total'] ?? 0) + 1,
                'selesai' => ($perBulan[$monthKey]['selesai'] ?? 0) + ($selesai ? 1 : 0),
            ];
            $perHari[$dayKey] = [
                'total' => ($perHari[$dayKey]['total'] ?? 0) + 1,
                'selesai' => ($perHari[$dayKey]['selesai'] ?? 0) + ($selesai ? 1 : 0),
            ];

            $tugasPerHari[$dayKey][] = [
                'kategori' => $judul,
                'ob' => $namaOb,
                'tipe' => $tipe,
                'turunan' => $turunan,
                'deadline' => $deadline ? $deadline->format('Y-m-d') : null,
                'selesai' => $selesai,
                'foto' => $bukti['after'],
            ];

            $perKar[$idOb] = [
                'nama' => $namaOb,
                'total' => ($perKar[$idOb]['total'] ?? 0) + 1,
                'selesai' => ($perKar[$idOb]['selesai'] ?? 0) + ($selesai ? 1 : 0),
                'tanpa_foto' => ($perKar[$idOb]['tanpa_foto'] ?? 0) + ($selesai && !$adaFoto ? 1 : 0),
                'terlambat' => ($perKar[$idOb]['terlambat'] ?? 0) + ($lewat ? 1 : 0),
            ];

            $kunciKat = $judul.'|'.$tipe.'|'.$turunan;
            $perKat[$kunciKat] = [
                'judul' => $judul,
                'tipe' => $tipe,
                'turunan' => $turunan,
                'total' => ($perKat[$kunciKat]['total'] ?? 0) + 1,
                'selesai' => ($perKat[$kunciKat]['selesai'] ?? 0) + ($selesai ? 1 : 0),
            ];

            $perTipe[$tipe] = [
                'total' => ($perTipe[$tipe]['total'] ?? 0) + 1,
                'selesai' => ($perTipe[$tipe]['selesai'] ?? 0) + ($selesai ? 1 : 0),
            ];

            $kg = $judul.'|'.$idOb.'|'.($deadline ? $deadline->format('Y-m-d') : '-');
            $kunciGanda[$kg] = ($kunciGanda[$kg] ?? 0) + 1;

            if ($selesai) {
                ++$jumlahTugasSelesai;
                if ($adaFoto) {
                    ++$selesaiFoto;
                } else {
                    ++$selesaiTanpaFoto;
                    $tanpaFotoList[] = [
                        'kategori' => $judul,
                        'ob' => $namaOb,
                        'tipe' => $tipe,
                        'deadline' => $deadline ? $deadline->format('Y-m-d') : null,
                    ];
                }
            } else {
                ++$belum;
                if ($lewat) {
                    ++$belumLewat;
                }
                $belumList[] = [
                    'kategori' => $judul,
                    'ob' => $namaOb,
                    'tipe' => $tipe,
                    'deadline' => $deadline ? $deadline->format('Y-m-d') : null,
                    'hari_lewat' => $lewat ? abs((int) $deadline->diffInDays($hariIni)) : 0,
                ];
            }
        }

        $progress = round(($jumlahTugasSelesai / $jumlahTugas) * 100, 1);
        $gapRaw = $progress - $nilaiTarget;
        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $gapRaw), '0'), '.');
        if ($gap === '') {
            $gap = '0';
        }

        ksort($perBulan);
        ksort($perHari);

        $monthlyAverages = [];
        $monthlyProgressAverages = [];
        foreach ($perBulan as $month => $v) {
            $persentase = round(($v['selesai'] / $v['total']) * 100, 1);
            $monthlyAverages[$month] = $persentase;
            $monthlyProgressAverages[$month] = $persentase;
        }

        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        foreach ($perHari as $day => $v) {
            $month = substr($day, 0, 7);
            $persentase = round(($v['selesai'] / $v['total']) * 100, 1);
            $dailyBreakdownPerMonth[$month][$day] = $persentase;
            $dailyProgressPerMonth[$month][$day] = $persentase;
        }

        usort($belumList, fn ($x, $y) => $y['hari_lewat'] <=> $x['hari_lewat']);

        $karList = array_values($perKar);
        usort($karList, fn ($x, $y) => ($x['selesai'] / $x['total']) <=> ($y['selesai'] / $y['total']));

        $katList = array_values($perKat);
        usort($katList, fn ($x, $y) => ($x['selesai'] / $x['total']) <=> ($y['selesai'] / $y['total']));

        $doubleError = count(array_filter($kunciGanda, fn ($n) => $n > 1));
        $totalBulan = array_sum(array_column($perBulan, 'total'));
        $selesaiBulan = array_sum(array_column($perBulan, 'selesai'));
        $kurang = max(0, (int) ceil(($nilaiTarget / 100) * $jumlahTugas - $jumlahTugasSelesai));

        $analisis = [
            'tipe' => 'ob_tugas',
            'data' => [
                'tahun' => $tahun,
                'target' => $nilaiTarget,
                'progress' => $progress,
                'total' => $jumlahTugas,
                'selesai' => $jumlahTugasSelesai,
                'selesai_foto' => $selesaiFoto,
                'selesai_tanpa_foto' => $selesaiTanpaFoto,
                'belum' => $belum,
                'belum_lewat' => $belumLewat,
                'kurang' => $kurang,
                'untuk_person' => $personId !== null,
                'per_bulan' => $perBulan,
                'per_hari' => $perHari,
                'tugas_per_hari' => $tugasPerHari,
                'per_karyawan' => $karList,
                'per_kategori' => array_slice($katList, 0, 300),
                'total_kategori' => count($katList),
                'per_tipe' => $perTipe,
                'belum_list' => array_slice($belumList, 0, 100),
                'total_belum_list' => count($belumList),
                'tanpa_foto_list' => array_slice($tanpaFotoList, 0, 100),
                'total_tanpa_foto' => count($tanpaFotoList),
                'kontrol' => [
                    ['kunci' => 'total_db', 'a' => $jumlahTugas, 'b' => (clone $query)->count()],
                    ['kunci' => 'selesai_db', 'a' => $jumlahTugasSelesai, 'b' => (clone $query)->where('status', '1')->count()],
                    ['kunci' => 'total_bulan', 'a' => $jumlahTugas, 'b' => $totalBulan],
                    ['kunci' => 'total_karyawan', 'a' => $jumlahTugas, 'b' => array_sum(array_column($perKar, 'total'))],
                    ['kunci' => 'total_kategori', 'a' => $jumlahTugas, 'b' => array_sum(array_column($perKat, 'total'))],
                    ['kunci' => 'selesai_foto', 'a' => $jumlahTugasSelesai, 'b' => $selesaiFoto + $selesaiTanpaFoto],
                    ['kunci' => 'persen', 'a' => $progress, 'b' => $totalBulan > 0 ? round(($selesaiBulan / $totalBulan) * 100, 1) : 0],
                ],
                'cek' => [
                    ['kunci' => 'selesai_tanpa_foto', 'jumlah' => $selesaiTanpaFoto],
                    ['kunci' => 'belum_lewat', 'jumlah' => $belumLewat],
                    ['kunci' => 'tanpa_karyawan', 'jumlah' => $tanpaKaryawan],
                    ['kunci' => 'tanpa_kategori', 'jumlah' => $tanpaKategori],
                    ['kunci' => 'tanpa_deadline', 'jumlah' => $tanpaDeadline],
                    ['kunci' => 'deadline_beda_tahun', 'jumlah' => $deadlineBeda],
                    ['kunci' => 'double_error', 'jumlah' => $doubleError],
                ],
            ],
        ];

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $jumlahTugasSelesai,
                'below' => max(0, $jumlahTugas - $jumlahTugasSelesai),
            ],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAverages,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => $analisis,
        ];
    }

    private function bacaBukti($bukti): array
    {
        if (is_array($bukti)) {
            $data = $bukti;
        } elseif (is_string($bukti) && str_starts_with(trim($bukti), '{')) {
            $data = json_decode($bukti, true) ?: [];
        } elseif (is_string($bukti) && $bukti !== '') {
            $data = ['before' => $bukti];
        } else {
            $data = [];
        }

        return ['before' => $data['before'] ?? null, 'after' => $data['after'] ?? null];
    }

    private function tanggalAman($nilai): ?Carbon
    {
        if (empty($nilai)) {
            return null;
        }

        try {
            return Carbon::parse($nilai);
        } catch (\Throwable $e) {
            return null;
        }
    }
}