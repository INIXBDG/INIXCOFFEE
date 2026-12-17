<?php

namespace App\Services\KPI\Jabatan;

use App\Models\Tickets;
use App\Models\karyawan;
use App\Models\detailPersonKPI;
use App\Traits\KPIDefaultResponseTrait;
use App\Traits\TimeCalculationTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProgrammerKPIService
{
    use KPIDefaultResponseTrait, TimeCalculationTrait;

    public function calculateMengukurKualitasAplikasiAgarMinimBug($item, $personId)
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
        $start = Carbon::create($tahun, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $end = Carbon::create($tahun, 12, 31, 23, 59, 59, 'Asia/Jakarta');

        $idKaryawans = detailPersonKPI::where('detailTargetKey', $detail->id)
            ->distinct()
            ->pluck('id_karyawan')
            ->toArray();

        if (empty($idKaryawans)) {
            return 0;
        }

        $picNames = karyawan::whereIn('id', $idKaryawans)
            ->pluck('nama_lengkap')
            ->map(fn($nama) => explode(' ', trim($nama))[0] ?? '')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($picNames)) {
            return 0;
        }

        $normalizedPicNames = collect(array_map(function ($name) {
            return match ($name) {
                'Stepanus' => ['Stefan', 'Stepanus Berkat Sinaga'],
                default => $name,
            };
        }, $picNames))->flatten()->toArray();

        $picFilter = $personId !== null
            ? (function () use ($personId) {
                $karyawanData = karyawan::find($personId);
                if (!$karyawanData) return null;
                $firstName = explode(' ', trim($karyawanData->nama_lengkap))[0] ?? '';
                return match ($firstName) {
                    'Stepanus' => ['Stefan', 'Stepanus Berkat Sinaga'],
                    default => $firstName,
                };
            })()
            : $normalizedPicNames;

        if (!$picFilter || (is_array($picFilter) && empty($picFilter))) {
            return 0;
        }

        $jumlahRequest = Tickets::whereBetween('created_at', [$start, $end])
            ->where('kategori', 'Request')
            ->when(is_array($picFilter), fn($q) => $q->whereIn('pic', $picFilter))
            ->when(!is_array($picFilter), fn($q) => $q->where('pic', $picFilter))
            ->count();

        $ticketsError = Tickets::select('created_at', 'tanggal_selesai', 'jam_selesai', 'tingkat_kesulitan', 'kategori')
            ->whereBetween('created_at', [$start, $end])
            ->where('kategori', 'Error (Aplikasi)')
            ->where('keperluan', 'Programming')
            ->whereNotNull('tanggal_selesai')
            ->when(is_array($picFilter), fn($q) => $q->whereIn('pic', $picFilter))
            ->when(!is_array($picFilter), fn($q) => $q->where('pic', $picFilter))
            ->get();

        $jumlahError = $ticketsError->count();
        $totalTicket = $jumlahError + $jumlahRequest;

        if ($totalTicket === 0) {
            return 0;
        }

        $skorRasio = ($jumlahRequest / $totalTicket) * 100;

        if ($jumlahError === 0) {
            $rataSkorError = 100;
        } else {
            $totalSkorError = 0;
            foreach ($ticketsError as $ticket) {
                try {
                    $startAt = Carbon::parse($ticket->created_at, 'Asia/Jakarta');
                    $endAt = strlen($ticket->tanggal_selesai) > 10
                        ? Carbon::parse($ticket->tanggal_selesai, 'Asia/Jakarta')
                        : Carbon::parse($ticket->tanggal_selesai . ' ' . ($ticket->jam_selesai ?? '23:59:59'), 'Asia/Jakarta');

                    $durasiJam = $this->hitungJamKerja($startAt, $endAt);

                    if (strtolower($ticket->tingkat_kesulitan) === 'major') {
                        $skorDurasi = match (true) {
                            $durasiJam <= 40 => 100,
                            $durasiJam <= 56 => 80,
                            $durasiJam <= 72 => 60,
                            default => 30,
                        };
                    } else {
                        $skorDurasi = match (true) {
                            $durasiJam <= 4 => 100,
                            $durasiJam <= 8 => 80,
                            $durasiJam <= 24 => 60,
                            default => 30,
                        };
                    }

                    $bobot = match ($ticket->tingkat_kesulitan) {
                        'Major' => 1.5,
                        'Moderate' => 1.2,
                        default => 1.0,
                    };

                    $totalSkorError += min(100, $skorDurasi * $bobot);
                } catch (\Exception $e) {
                    continue;
                }
            }
            $rataSkorError = $totalSkorError / $jumlahError;
        }

        $skorKualitas = ($skorRasio * 0.5) + ($rataSkorError * 0.5);
        $progress = $nilaiTarget > 0 ? ($skorKualitas / $nilaiTarget) * 100 : 0;

        return min(100, round($progress, 1));
    }

    public function calculateMengukurKualitasAplikasiAgarMinimBugDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        if ($details->isEmpty()) {
            return $this->getDefaultDetailResponse();
        }

        $firstDetail = $details->first();
        $nilaiTarget = (float) $firstDetail->nilai_target;
        $tahun = (int) $firstDetail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $idKaryawans = detailPersonKPI::where('detailTargetKey', $firstDetail->id)
            ->when($personId, fn($q) => $q->where('id_karyawan', $personId))
            ->distinct()
            ->pluck('id_karyawan')
            ->toArray();

        $picNames = [];
        if (!empty($idKaryawans)) {
            $picNames = array_filter(array_map(
                fn($nama) => explode(' ', trim($nama))[0] ?? '',
                karyawan::whereIn('id', $idKaryawans)->pluck('nama_lengkap')->toArray()
            ));
        }

        if (empty($picNames)) {
            return $this->getDefaultDetailResponse();
        }

        $normalizedPicNames = collect(array_map(fn($name) => match ($name) {
            'Stepanus' => ['Stefan', 'Stepanus Berkat Sinaga'],
            default => $name
        }, $picNames))->flatten()->toArray();

        $ticketsError = Tickets::select(
                'id',
                'pic',
                'created_at',
                'tanggal_selesai',
                'jam_selesai',
                'tingkat_kesulitan',
                'kategori'
            )
            ->whereBetween('created_at', [$start, $end])
            ->where('kategori', 'Error (Aplikasi)')
            ->where('keperluan', 'Programming')
            ->whereIn('pic', $normalizedPicNames)
            ->whereNotNull('tanggal_selesai')
            ->get();

        $jumlahErrorTerbuka = Tickets::whereBetween('created_at', [$start, $end])
            ->where('kategori', 'Error (Aplikasi)')
            ->where('keperluan', 'Programming')
            ->whereIn('pic', $normalizedPicNames)
            ->whereNull('tanggal_selesai')
            ->count();

        $jumlahRequest = Tickets::whereBetween('created_at', [$start, $end])
            ->where('kategori', 'Request')
            ->whereIn('pic', $normalizedPicNames)
            ->count();

        $jumlahError = $ticketsError->count();
        $totalTicket = $jumlahRequest + $jumlahError;

        if ($totalTicket === 0) {
            return $this->getDefaultDetailResponse();
        }

        $skorRasio = ($jumlahRequest / $totalTicket) * 100;
        $rataSkorError = 100;
        $above = 0;
        $below = 0;
        $monthlyAverages = [];
        $dailyBreakdownPerMonth = [];
        $monthlyProgressAvg = [];
        $dailyProgressPerMonth = [];

        $perKesulitan = [];
        $perPic = [];
        $perBulan = [];
        $sebaranSkor = ['100' => 0, '80 - 99' => 0, '60 - 79' => 0, '30 - 59' => 0];
        $daftarError = [];
        $gagalParse = 0;
        $totalJamError = 0;

        if ($jumlahError > 0) {
            $totalSkorError = 0;
            $ticketScores = [];

            foreach ($ticketsError as $ticket) {
                try {
                    $startAt = Carbon::parse($ticket->created_at, 'Asia/Jakarta');
                    $endAt = strlen($ticket->tanggal_selesai) > 10
                        ? Carbon::parse($ticket->tanggal_selesai, 'Asia/Jakarta')
                        : Carbon::parse($ticket->tanggal_selesai . ' ' . ($ticket->jam_selesai ?? '23:59:59'), 'Asia/Jakarta');

                    $durasiJam = $this->hitungJamKerja($startAt, $endAt);

                    if (strtolower($ticket->tingkat_kesulitan) === 'major') {
                        $skorDurasi = match (true) {
                            $durasiJam <= 40 => 100,
                            $durasiJam <= 56 => 80,
                            $durasiJam <= 72 => 60,
                            default => 30,
                        };
                    } else {
                        $skorDurasi = match (true) {
                            $durasiJam <= 4 => 100,
                            $durasiJam <= 8 => 80,
                            $durasiJam <= 24 => 60,
                            default => 30,
                        };
                    }

                    $bobot = match ($ticket->tingkat_kesulitan) {
                        'Major' => 1.5,
                        'Moderate' => 1.2,
                        default => 1.0,
                    };

                    $skorError = min(100, $skorDurasi * $bobot);
                    $totalSkorError += $skorError;
                    $totalJamError += $durasiJam;

                    $dateKey = $endAt->format('Y-m-d');
                    $monthKey = $endAt->format('Y-m');
                    $ticketScores[$dateKey] = $skorError;

                    $kesulitan = trim((string) $ticket->tingkat_kesulitan) ?: 'Lainnya';
                    $pic = trim((string) $ticket->pic) ?: '-';

                    $perKesulitan[$kesulitan] ??= ['kesulitan' => $kesulitan, 'jumlah' => 0, 'sum_jam' => 0, 'sum_skor' => 0, 'cepat' => 0];
                    $perKesulitan[$kesulitan]['jumlah']++;
                    $perKesulitan[$kesulitan]['sum_jam'] += $durasiJam;
                    $perKesulitan[$kesulitan]['sum_skor'] += $skorError;
                    if ($skorError >= 100) {
                        $perKesulitan[$kesulitan]['cepat']++;
                    }

                    $perPic[$pic] ??= ['pic' => $pic, 'jumlah' => 0, 'sum_jam' => 0, 'sum_skor' => 0, 'cepat' => 0];
                    $perPic[$pic]['jumlah']++;
                    $perPic[$pic]['sum_jam'] += $durasiJam;
                    $perPic[$pic]['sum_skor'] += $skorError;
                    if ($skorError >= 100) {
                        $perPic[$pic]['cepat']++;
                    }

                    $perBulan[$monthKey] ??= ['bulan' => $monthKey, 'jumlah' => 0, 'sum_jam' => 0, 'sum_skor' => 0, 'cepat' => 0];
                    $perBulan[$monthKey]['jumlah']++;
                    $perBulan[$monthKey]['sum_jam'] += $durasiJam;
                    $perBulan[$monthKey]['sum_skor'] += $skorError;
                    if ($skorError >= 100) {
                        $perBulan[$monthKey]['cepat']++;
                    }

                    $grupSkor = $skorError >= 100 ? '100' : ($skorError >= 80 ? '80 - 99' : ($skorError >= 60 ? '60 - 79' : '30 - 59'));
                    $sebaranSkor[$grupSkor]++;

                    $daftarError[] = [
                        'id' => $ticket->id,
                        'pic' => $pic,
                        'kesulitan' => $kesulitan,
                        'dibuat' => $startAt->format('Y-m-d'),
                        'selesai' => $dateKey,
                        'durasi_jam' => round($durasiJam, 1),
                        'skor_durasi' => $skorDurasi,
                        'bobot' => $bobot,
                        'skor_akhir' => round($skorError, 1),
                    ];
                } catch (\Exception $e) {
                    $gagalParse++;
                    continue;
                }
            }

            $rataSkorError = $totalSkorError / $jumlahError;
            $above = count(array_filter($ticketScores, fn($s) => $s >= 70));
            $below = $jumlahError - $above;

            $monthlyData = [];
            foreach ($ticketScores as $dateStr => $score) {
                $date = Carbon::parse($dateStr);
                $monthKey = $date->format('Y-m');
                $dayKey = $dateStr;

                $dailyBreakdownPerMonth[$monthKey][$dayKey] = round($score, 1);
                $monthlyData[$monthKey][] = $score;
                $dailyProgressPerMonth[$monthKey][$dayKey] = round(min($score, 100), 1);
                $monthlyProgressAvg[$monthKey][] = min($score, 100);
            }

            foreach ($monthlyData as $month => $scores) {
                $monthlyAverages[$month] = round(array_sum($scores) / count($scores), 1);
            }

            foreach ($monthlyProgressAvg as $month => $vals) {
                $monthlyProgressAvg[$month] = round(array_sum($vals) / count($vals), 1);
            }

            ksort($monthlyAverages);
            ksort($dailyBreakdownPerMonth);
            ksort($monthlyProgressAvg);
            ksort($dailyProgressPerMonth);
        }

        $skorKualitas = $skorRasio * 0.5 + $rataSkorError * 0.5;
        $progress = $nilaiTarget > 0 ? ($skorKualitas / $nilaiTarget) * 100 : 0;
        $progress = round(min($progress, 100), 1);

        $gapRaw = $progress - $nilaiTarget;
        $gap = $gapRaw < 0 ? abs($gapRaw) : 0;
        $gap = rtrim(rtrim(sprintf('%.1f', $gap), '0'), '.');

        ksort($perBulan);
        $perBulanRows = array_values(array_map(fn($v) => [
            'bulan' => $v['bulan'],
            'jumlah' => $v['jumlah'],
            'cepat' => $v['cepat'],
            'rata_jam' => $v['jumlah'] > 0 ? round($v['sum_jam'] / $v['jumlah'], 1) : 0,
            'rata_skor' => $v['jumlah'] > 0 ? round($v['sum_skor'] / $v['jumlah'], 1) : 0,
        ], $perBulan));

        $perKesulitanRows = array_values(array_map(fn($v) => [
            'kesulitan' => $v['kesulitan'],
            'jumlah' => $v['jumlah'],
            'cepat' => $v['cepat'],
            'rata_jam' => $v['jumlah'] > 0 ? round($v['sum_jam'] / $v['jumlah'], 1) : 0,
            'rata_skor' => $v['jumlah'] > 0 ? round($v['sum_skor'] / $v['jumlah'], 1) : 0,
        ], $perKesulitan));
        usort($perKesulitanRows, fn($a, $b) => $b['jumlah'] <=> $a['jumlah']);

        $perPicRows = array_values(array_map(fn($v) => [
            'pic' => $v['pic'],
            'jumlah' => $v['jumlah'],
            'cepat' => $v['cepat'],
            'rata_jam' => $v['jumlah'] > 0 ? round($v['sum_jam'] / $v['jumlah'], 1) : 0,
            'rata_skor' => $v['jumlah'] > 0 ? round($v['sum_skor'] / $v['jumlah'], 1) : 0,
        ], $perPic));
        usort($perPicRows, fn($a, $b) => $a['rata_skor'] <=> $b['rata_skor'] ?: $b['jumlah'] <=> $a['jumlah']);

        usort($daftarError, fn($a, $b) => $a['skor_akhir'] <=> $b['skor_akhir'] ?: $b['durasi_jam'] <=> $a['durasi_jam']);

        $errorLambat = count(array_filter($daftarError, fn($r) => $r['skor_akhir'] < 60));

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => ['above' => $above, 'below' => $below],
            'monthly_data' => $monthlyAverages,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'prog_kualitas_aplikasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'skor_kualitas' => round($skorKualitas, 1),
                    'skor_rasio' => round($skorRasio, 1),
                    'rata_skor_error' => round($rataSkorError, 1),
                    'jumlah_request' => $jumlahRequest,
                    'jumlah_error' => $jumlahError,
                    'jumlah_error_terbuka' => $jumlahErrorTerbuka,
                    'total_ticket' => $totalTicket,
                    'rata_jam_error' => $jumlahError > 0 ? round($totalJamError / $jumlahError, 1) : 0,
                    'sebaran_skor' => $sebaranSkor,
                    'per_kesulitan' => $perKesulitanRows,
                    'per_pic' => $perPicRows,
                    'per_bulan' => $perBulanRows,
                    'daftar_error' => $daftarError,
                    'kontrol' => [
                        ['kunci' => 'total_tiket', 'a' => $totalTicket, 'b' => $jumlahRequest + $jumlahError],
                        ['kunci' => 'error_bulan', 'a' => $jumlahError - $gagalParse, 'b' => array_sum(array_column($perBulanRows, 'jumlah'))],
                        ['kunci' => 'error_pic', 'a' => $jumlahError - $gagalParse, 'b' => array_sum(array_column($perPicRows, 'jumlah'))],
                        ['kunci' => 'skor_kualitas', 'a' => round($skorKualitas, 1), 'b' => round(($skorRasio * 0.5) + ($rataSkorError * 0.5), 1)],
                    ],
                    'cek' => [
                        ['kunci' => 'error_terbuka', 'jumlah' => $jumlahErrorTerbuka],
                        ['kunci' => 'error_lambat', 'jumlah' => $errorLambat],
                        ['kunci' => 'gagal_parse', 'jumlah' => $gagalParse],
                    ],
                ],
            ],
        ];
    }

    public function calculateProgressKetepatanWaktuPenyelesaianFitur($item, $personId)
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
        $start = Carbon::create($tahun, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $end = Carbon::create($tahun, 12, 31, 23, 59, 59, 'Asia/Jakarta');

        $idKaryawans = detailPersonKPI::where('detailTargetKey', $detail->id)
            ->distinct()
            ->pluck('id_karyawan')
            ->toArray();

        if (empty($idKaryawans)) {
            return 0;
        }

        $picNames = karyawan::whereIn('id', $idKaryawans)
            ->pluck('nama_lengkap')
            ->map(fn($nama) => explode(' ', trim($nama))[0] ?? '')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($picNames)) {
            return 0;
        }

        $picJabatan = karyawan::whereIn('id', $idKaryawans)
            ->pluck('jabatan')
            ->filter()
            ->unique()
            ->map(fn($n) => ucwords(strtolower($n)))
            ->values()
            ->toArray();

        $jabatanFilter = array_unique(array_filter(array_map(function ($jabatan) {
            return match (strtolower($jabatan)) {
                'programmer', 'koordinator itsm' => 'Programming',
                'technical support' => 'Technical Support',
                'tim digital' => 'Tim Digital',
                default => $jabatan,
            };
        }, $picJabatan)));

        if (empty($jabatanFilter)) {
            return 0;
        }

        $picFilter = $personId !== null
            ? (function () use ($personId) {
                $karyawanData = karyawan::find($personId);
                if (!$karyawanData) return null;
                $firstName = explode(' ', trim($karyawanData->nama_lengkap))[0] ?? '';
                return match ($firstName) {
                    'Stepanus' => ['Stefan', 'Stepanus Berkat Sinaga'],
                    default => $firstName,
                };
            })()
            : $picNames;

        if (!$picFilter || (is_array($picFilter) && empty($picFilter))) {
            return 0;
        }

        $tickets = Tickets::select('created_at', 'tanggal_selesai', 'jam_selesai', 'tingkat_kesulitan', 'kategori')
            ->whereIn('keperluan', $jabatanFilter)
            ->whereBetween('created_at', [$start, $end])
            ->whereNotNull('tanggal_selesai')
            ->when(is_array($picFilter), fn($q) => $q->whereIn('pic', $picFilter))
            ->when(!is_array($picFilter), fn($q) => $q->where('pic', $picFilter))
            ->get();

        if ($tickets->isEmpty()) {
            return 0;
        }

        $metCount = 0;
        $total = $tickets->count();

        foreach ($tickets as $ticket) {
            try {
                $priority = 'Low';
                if ($ticket->kategori === 'Error (Aplikasi)' && strtolower($ticket->tingkat_kesulitan) === 'major') {
                    $priority = 'Error_Major';
                } elseif (in_array(strtolower($ticket->tingkat_kesulitan), ['major', 'moderate'])) {
                    $priority = 'High';
                } elseif ($ticket->kategori === 'Error (Aplikasi)') {
                    $priority = 'Medium';
                }

                $startAt = Carbon::parse($ticket->created_at, 'Asia/Jakarta');
                $endAt = strlen($ticket->tanggal_selesai) > 10
                    ? Carbon::parse($ticket->tanggal_selesai, 'Asia/Jakarta')
                    : Carbon::parse($ticket->tanggal_selesai . ' ' . ($ticket->jam_selesai ?? '23:59:59'), 'Asia/Jakarta');

                $actualHours = $this->hitungJamKerja($startAt, $endAt);

                $slaMet = match ($priority) {
                    'Error_Major' => $actualHours <= 40,
                    'High' => $actualHours <= 24,
                    'Medium' => $actualHours <= 40,
                    default => true,
                };

                if ($slaMet) {
                    $metCount++;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        $realisasiPersen = ($metCount / $total) * 100;
        $progress = $nilaiTarget > 0 ? ($realisasiPersen / $nilaiTarget) * 100 : 0;

        return min(100, round($progress, 1));
    }

    public function calculateProgressKetepatanWaktuPenyelesaianFiturDetail($itemDetail, $personId)
    {
        $details = $itemDetail->detailTargetKPI;
        if ($details->isEmpty()) {
            return array_merge($this->getDefaultDetailResponse(), [
                'realisasi_persen' => 0, 'total_ticket' => 0, 'sla_met_count' => 0,
                'average_resolution_hours' => 0, 'fastest_resolution' => 0, 'slowest_resolution' => 0,
                'sla_rate_per_priority' => [], 'top_pic_performance' => [], 'monthly_ticket_count' => [],
            ]);
        }

        $firstDetail = $details->first();
        $nilaiTarget = (float) $firstDetail->nilai_target;
        $tahun = (int) $firstDetail->detail_jangka;

        if ($nilaiTarget <= 0 || $tahun < 2000 || $tahun > now()->year + 5) {
            return array_merge($this->getDefaultDetailResponse(), [
                'realisasi_persen' => 0, 'total_ticket' => 0, 'sla_met_count' => 0,
                'average_resolution_hours' => 0, 'fastest_resolution' => 0, 'slowest_resolution' => 0,
                'sla_rate_per_priority' => [], 'top_pic_performance' => [], 'monthly_ticket_count' => [],
            ]);
        }

        $start = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
        $end = Carbon::createFromDate($tahun, 12, 31)->endOfDay();

        $idKaryawans = detailPersonKPI::where('detailTargetKey', $firstDetail->id)
            ->when($personId, fn($q) => $q->where('id_karyawan', $personId))
            ->distinct()
            ->pluck('id_karyawan')
            ->toArray();

        $picNames = array_filter(array_map(
            fn($n) => explode(' ', trim($n))[0] ?? '',
            karyawan::whereIn('id', $idKaryawans)->pluck('nama_lengkap')->toArray()
        ));

        if (empty($picNames)) {
            return array_merge($this->getDefaultDetailResponse(), [
                'realisasi_persen' => 0, 'total_ticket' => 0, 'sla_met_count' => 0,
                'average_resolution_hours' => 0, 'fastest_resolution' => 0, 'slowest_resolution' => 0,
                'sla_rate_per_priority' => [], 'top_pic_performance' => [], 'monthly_ticket_count' => [],
            ]);
        }

        $normalizedPicNames = collect(array_map(fn($name) => match ($name) {
            'Stepanus' => ['Stefan', 'Stepanus Berkat Sinaga'],
            default => $name
        }, $picNames))->flatten()->toArray();

        $targetJabatanList = $details->pluck('jabatan')->unique()->toArray();
        $picJabatan = karyawan::whereIn('jabatan', $targetJabatanList)->pluck('jabatan')->unique()->toArray();

        $jabatanFilter = array_unique(array_filter(array_map(fn($j) => match (strtolower($j)) {
            'programmer', 'koordinator itsm' => 'Programming',
            'technical support' => 'Technical Support',
            'tim digital' => 'Tim Digital',
            default => $j
        }, $picJabatan)));

        $tickets = Tickets::select('id', 'pic', 'created_at', 'tanggal_selesai', 'jam_selesai', 'tingkat_kesulitan', 'kategori')
            ->whereIn('keperluan', $jabatanFilter)
            ->whereBetween('created_at', [$start, $end])
            ->whereIn('pic', $normalizedPicNames)
            ->whereNotNull('tanggal_selesai')
            ->get();

        $tiketTerbuka = Tickets::whereIn('keperluan', $jabatanFilter)
            ->whereBetween('created_at', [$start, $end])
            ->whereIn('pic', $normalizedPicNames)
            ->whereNull('tanggal_selesai')
            ->count();

        if ($tickets->isEmpty()) {
            return array_merge($this->getDefaultDetailResponse(), [
                'realisasi_persen' => 0, 'total_ticket' => 0, 'sla_met_count' => 0,
                'average_resolution_hours' => 0, 'fastest_resolution' => 0, 'slowest_resolution' => 0,
                'sla_rate_per_priority' => [], 'top_pic_performance' => [], 'monthly_ticket_count' => [],
            ]);
        }

        $metCount = 0;
        $total = $tickets->count();
        $totalHours = 0;
        $fastest = null;
        $slowest = 0;

        $monthlyData = [];
        $dailyBreakdown = [];
        $monthlyProgress = [];
        $dailyProgressPerMonth = [];
        $monthlyTicketCount = [];

        $perPrioritas = [
            'Error_Major' => ['kode' => 'Error_Major', 'label' => 'Error Major (≤ 40 jam)', 'batas_jam' => 40, 'total' => 0, 'met' => 0, 'sum_jam' => 0],
            'High' => ['kode' => 'High', 'label' => 'High (≤ 24 jam)', 'batas_jam' => 24, 'total' => 0, 'met' => 0, 'sum_jam' => 0],
            'Medium' => ['kode' => 'Medium', 'label' => 'Medium (≤ 40 jam)', 'batas_jam' => 40, 'total' => 0, 'met' => 0, 'sum_jam' => 0],
            'Low' => ['kode' => 'Low', 'label' => 'Low (Otomatis Terpenuhi)', 'batas_jam' => null, 'total' => 0, 'met' => 0, 'sum_jam' => 0],
        ];
        $perPic = [];
        $perBulan = [];
        $daftarTiket = [];

        foreach ($tickets as $t) {
            $priority = 'Low';

            if ($t->kategori === 'Error (Aplikasi)' && strtolower($t->tingkat_kesulitan) === 'major') {
                $priority = 'Error_Major';
            } elseif (in_array(strtolower($t->tingkat_kesulitan), ['major', 'moderate'])) {
                $priority = 'High';
            } elseif (in_array(strtolower($t->tingkat_kesulitan), ['minor', 'normal']) && $t->kategori === 'Error (Aplikasi)') {
                $priority = 'Medium';
            } elseif ($t->kategori === 'Error (Aplikasi)') {
                $priority = 'Medium';
            }

            $startAt = Carbon::parse($t->created_at, 'Asia/Jakarta');
            $endAt = strlen($t->tanggal_selesai) > 10
                ? Carbon::parse($t->tanggal_selesai, 'Asia/Jakarta')
                : Carbon::parse($t->tanggal_selesai . ' ' . ($t->jam_selesai ?? '23:59:59'), 'Asia/Jakarta');

            $hours = $this->hitungJamKerja($startAt, $endAt);

            $slaMet = match ($priority) {
                'Error_Major' => $hours <= 40,
                'High' => $hours <= 24,
                'Medium' => $hours <= 40,
                default => true
            };

            if ($slaMet) $metCount++;

            $totalHours += $hours;
            $fastest = is_null($fastest) ? $hours : min($fastest, $hours);
            $slowest = max($slowest, $hours);

            $month = $endAt->format('Y-m');
            $day = $endAt->format('Y-m-d');
            $val = $slaMet ? 1 : 0;

            $monthlyData[$month][] = $val;
            $dailyBreakdown[$month][$day] = $val;
            $monthlyProgress[$month][] = $val * 100;
            $dailyProgressPerMonth[$month][$day] = $val * 100;
            $monthlyTicketCount[$month] = ($monthlyTicketCount[$month] ?? 0) + 1;

            $perPrioritas[$priority]['total']++;
            if ($slaMet) $perPrioritas[$priority]['met']++;
            $perPrioritas[$priority]['sum_jam'] += $hours;

            $pic = trim((string) $t->pic) ?: '-';
            $perPic[$pic] ??= ['pic' => $pic, 'total' => 0, 'met' => 0, 'sum_jam' => 0];
            $perPic[$pic]['total']++;
            if ($slaMet) $perPic[$pic]['met']++;
            $perPic[$pic]['sum_jam'] += $hours;

            $perBulan[$month] ??= ['bulan' => $month, 'total' => 0, 'met' => 0, 'sum_jam' => 0];
            $perBulan[$month]['total']++;
            if ($slaMet) $perBulan[$month]['met']++;
            $perBulan[$month]['sum_jam'] += $hours;

            $batasJam = $perPrioritas[$priority]['batas_jam'];
            $daftarTiket[] = [
                'id' => $t->id,
                'pic' => $pic,
                'kategori' => $t->kategori ?: '-',
                'kesulitan' => $t->tingkat_kesulitan ?: '-',
                'prioritas' => $priority,
                'dibuat' => $startAt->format('Y-m-d'),
                'selesai' => $day,
                'durasi_jam' => round($hours, 1),
                'batas_jam' => $batasJam,
                'lewat_jam' => $batasJam !== null && $hours > $batasJam ? round($hours - $batasJam, 1) : 0,
                'sla_met' => $slaMet,
            ];
        }

        $monthlyAvg = [];
        $monthlyProgressAvg = [];

        foreach ($monthlyData as $m => $vals) {
            $monthlyAvg[$m] = round((array_sum($vals) / count($vals)) * 100, 1);
        }

        foreach ($monthlyProgress as $m => $vals) {
            $monthlyProgressAvg[$m] = round(array_sum($vals) / count($vals), 1);
        }

        ksort($monthlyAvg);
        ksort($dailyBreakdown);
        ksort($monthlyProgressAvg);
        ksort($dailyProgressPerMonth);
        ksort($monthlyTicketCount);
        ksort($perBulan);

        $realisasi = ($metCount / $total) * 100;
        $progress = min(round(($realisasi / $nilaiTarget) * 100, 1), 100);
        $avgHours = round($totalHours / $total, 1);

        $prioritasRows = array_values(array_map(fn($v) => [
            'kode' => $v['kode'],
            'label' => $v['label'],
            'batas_jam' => $v['batas_jam'],
            'total' => $v['total'],
            'met' => $v['met'],
            'breach' => $v['total'] - $v['met'],
            'pct' => $v['total'] > 0 ? round(($v['met'] / $v['total']) * 100, 1) : 0,
            'rata_jam' => $v['total'] > 0 ? round($v['sum_jam'] / $v['total'], 1) : 0,
        ], $perPrioritas));

        $slaRatePerPriority = [];
        foreach ($prioritasRows as $pr) {
            $slaRatePerPriority[$pr['kode']] = $pr['pct'];
        }

        $picRows = array_values(array_map(fn($v) => [
            'pic' => $v['pic'],
            'total' => $v['total'],
            'met' => $v['met'],
            'breach' => $v['total'] - $v['met'],
            'pct' => $v['total'] > 0 ? round(($v['met'] / $v['total']) * 100, 1) : 0,
            'rata_jam' => $v['total'] > 0 ? round($v['sum_jam'] / $v['total'], 1) : 0,
        ], $perPic));
        usort($picRows, fn($a, $b) => $a['pct'] <=> $b['pct'] ?: $b['breach'] <=> $a['breach']);

        $bulanRows = array_values(array_map(fn($v) => [
            'bulan' => $v['bulan'],
            'total' => $v['total'],
            'met' => $v['met'],
            'breach' => $v['total'] - $v['met'],
            'pct' => $v['total'] > 0 ? round(($v['met'] / $v['total']) * 100, 1) : 0,
            'rata_jam' => $v['total'] > 0 ? round($v['sum_jam'] / $v['total'], 1) : 0,
        ], $perBulan));

        usort($daftarTiket, fn($a, $b) => ($a['sla_met'] <=> $b['sla_met']) ?: ($b['lewat_jam'] <=> $a['lewat_jam']));
        $breachCount = $total - $metCount;

        return [
            'progress' => $progress,
            'gap' => max(0, 100 - $progress),
            'realisasi_persen' => round($realisasi, 1),
            'total_ticket' => $total,
            'sla_met_count' => $metCount,
            'average_resolution_hours' => $avgHours,
            'fastest_resolution' => round((float) $fastest, 1),
            'slowest_resolution' => round((float) $slowest, 1),
            'sla_rate_per_priority' => $slaRatePerPriority,
            'top_pic_performance' => $picRows,
            'pie_chart' => ['above' => $metCount, 'below' => $breachCount],
            'monthly_data' => $monthlyAvg,
            'monthly_ticket_count' => $monthlyTicketCount,
            'daily_breakdown_per_month' => $dailyBreakdown,
            'monthly_progress' => $monthlyProgressAvg,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'prog_ketepatan_fitur',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'realisasi_persen' => round($realisasi, 1),
                    'total_ticket' => $total,
                    'sla_met_count' => $metCount,
                    'breach_count' => $breachCount,
                    'tiket_terbuka' => $tiketTerbuka,
                    'average_resolution_hours' => $avgHours,
                    'fastest_resolution' => round((float) $fastest, 1),
                    'slowest_resolution' => round((float) $slowest, 1),
                    'per_prioritas' => $prioritasRows,
                    'per_pic' => $picRows,
                    'per_bulan' => $bulanRows,
                    'daftar_tiket' => $daftarTiket,
                    'kontrol' => [
                        ['kunci' => 'total_prioritas', 'a' => $total, 'b' => array_sum(array_column($prioritasRows, 'total'))],
                        ['kunci' => 'total_bulan', 'a' => $total, 'b' => array_sum(array_column($bulanRows, 'total'))],
                        ['kunci' => 'total_pic', 'a' => $total, 'b' => array_sum(array_column($picRows, 'total'))],
                        ['kunci' => 'realisasi_sla', 'a' => round($realisasi, 1), 'b' => round(($metCount / $total) * 100, 1)],
                    ],
                    'cek' => [
                        ['kunci' => 'tiket_lewat_sla', 'jumlah' => $breachCount],
                        ['kunci' => 'tiket_terbuka', 'jumlah' => $tiketTerbuka],
                    ],
                ],
            ],
        ];
    }
}