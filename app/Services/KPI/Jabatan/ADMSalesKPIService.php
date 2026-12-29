<?php

namespace App\Services\KPI\Jabatan;

use App\Models\ApprovalPendapatan;
use App\Models\ApprovalPendapatanSales;
use App\Models\LaporanHarianSales;
use App\Models\perhitunganNetSales;
use App\Models\PesertaWebinarSales;
use App\Models\RKM;
use App\Models\YearMapping;
use App\Traits\KPIDefaultResponseTrait;
use Carbon\Carbon;

class ADMSalesKPIService
{
    use KPIDefaultResponseTrait;

    private const FIELD_SINKRON = [
        'materi' => ['Materi', 'materi', 'materi', 'materi'],
        'perusahaan' => ['Perusahaan', 'perusahaan', 'perusahaan', 'perusahaan'],
        'tanggal_mulai' => ['Tanggal mulai', 'tanggal_mulai', 'tanggal_mulai', 'tanggal'],
        'tanggal_selesai' => ['Tanggal selesai', 'tanggal_selesai', 'tanggal_selesai', 'tanggal'],
        'harga_net' => ['Harga net', 'harga_net', 'harga_net', 'uang'],
        'pax' => ['Pax', 'pax', 'pax', 'angka'],
        'total_kotor' => ['Total penjualan kotor', 'total_penjualan_kotor', 'total_penjualan_kotor', 'uang'],
        'diskon' => ['Diskon / PA', 'diskon', 'diskon', 'uang'],
        'total_diskon' => ['Total diskon', 'total_diskon', 'total_diskon', 'uang'],
        'total_pa' => ['Total PA', 'total_pa', 'total_pa', 'uang'],
        'total_cashback' => ['Cashback', 'total_cashback', 'total_cashback', 'uang'],
        'total_uang_saku' => ['Uang saku', 'total_uang_saku', 'total_uang_saku', 'uang'],
        'total_akomodasi' => ['Akomodasi', 'total_akomodasi', 'total_akomodasi', 'uang'],
        'oleh_oleh' => ['Oleh-oleh peserta', 'oleh_oleh', 'oleh_oleh', 'uang'],
        'biaya_lain_lain' => ['Biaya lain-lain', 'biaya_lain_lain', 'biaya_lain_lain', 'uang'],
        'entertainment' => ['Entertainment', 'entertainment', 'entertainment', 'uang'],
        'jenis_transport' => ['Jenis transport', 'jenis_transport', 'jenis_transport', 'teks'],
        'biaya_transport' => ['Biaya transport', 'biaya_transport', 'biaya_transport', 'uang'],
        'bersih' => ['Total penjualan bersih', 'total_penjualan_sales', 'total_penjualan_bersih', 'uang'],
    ];

    private const KELOMPOK_FIELD = [
        'materi' => 'Identitas & Jadwal',
        'perusahaan' => 'Identitas & Jadwal',
        'tanggal_mulai' => 'Identitas & Jadwal',
        'tanggal_selesai' => 'Identitas & Jadwal',
        'harga_net' => 'Harga & Peserta (Pax)',
        'pax' => 'Harga & Peserta (Pax)',
        'total_kotor' => 'Total Penjualan',
        'bersih' => 'Total Penjualan',
        'diskon' => 'Komponen Biaya & Diskon',
        'total_diskon' => 'Komponen Biaya & Diskon',
        'total_pa' => 'Komponen Biaya & Diskon',
        'total_cashback' => 'Komponen Biaya & Diskon',
        'total_uang_saku' => 'Komponen Biaya & Diskon',
        'total_akomodasi' => 'Komponen Biaya & Diskon',
        'oleh_oleh' => 'Komponen Biaya & Diskon',
        'biaya_lain_lain' => 'Komponen Biaya & Diskon',
        'entertainment' => 'Komponen Biaya & Diskon',
        'jenis_transport' => 'Komponen Biaya & Diskon',
        'biaya_transport' => 'Komponen Biaya & Diskon',
    ];

    public function calculateLaporanMOM($item, $personId)
    {
        $hasil = $this->calculateLaporanMOMDetail($item, $personId);

        return $hasil['progress'] ?? 0;
    }

    public function calculateLaporanMOMDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $first = $details->first();

        $tahun = (int) optional($first)->detail_jangka;
        $nilaiTarget = (float) optional($first)->nilai_target;

        if ($details->isEmpty() || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $now = now();
        $bulanBerjalan = $tahun < $now->year ? 12 : ($tahun > $now->year ? 0 : $now->month);

        $batas = $tahun < $now->year ? Carbon::create($tahun, 12, 31)->endOfDay() : ($tahun > $now->year ? null : $now->copy()->endOfDay());

        $laporans = LaporanHarianSales::where(function ($q) {
            $q->where('is_draft', false)->orWhereNull('is_draft');
        })
            ->whereYear('tanggal_pelaksanaan', $tahun)
            ->withCount('catatanClient')
            ->with('catatanClient:id,laporan_id,nama_perusahaan')
            ->get(['id', 'tanggal_pelaksanaan', 'jenis_meeting', 'topic', 'is_draft']);

        $drafts = LaporanHarianSales::where('is_draft', true)
            ->whereYear('tanggal_pelaksanaan', $tahun)
            ->get(['id', 'tanggal_pelaksanaan', 'jenis_meeting', 'topic']);

        $draftTgl = $drafts->map(fn($l) => Carbon::parse($l->tanggal_pelaksanaan)->toDateString())->flip();
        $laporanTgl = $laporans->groupBy(fn($l) => Carbon::parse($l->tanggal_pelaksanaan)->toDateString());
        $laporanBulan = $laporans->groupBy(fn($l) => Carbon::parse($l->tanggal_pelaksanaan)->month);

        $poolBackup = $laporans->filter(fn($l) => $l->catatan_client_count > 0 && !in_array(Carbon::parse($l->tanggal_pelaksanaan)->dayOfWeekIso, [1, 3, 5]))->groupBy(fn($l) => Carbon::parse($l->tanggal_pelaksanaan)->startOfWeek()->toDateString());

        $slotWajib = 0;
        $slotLangsung = 0;
        $slotBackup = 0;
        $clientSisa = 0;
        $clientSisaList = [];
        $slotPerBulan = [];
        $slotDetail = [];

        if ($batas) {
            $minggu = Carbon::create($tahun, 1, 1)->startOfWeek();

            while ($minggu->lte($batas)) {
                $idxKosong = [];
                $kunciMinggu = $minggu->toDateString();
                $pool = isset($poolBackup[$kunciMinggu]) ? $poolBackup[$kunciMinggu]->values()->all() : [];

                foreach ([0, 2, 4] as $offset) {
                    $tgl = $minggu->copy()->addDays($offset);

                    if ($tgl->year !== $tahun || $tgl->gt($batas)) {
                        continue;
                    }

                    $bln = $tgl->month;
                    $tglStr = $tgl->toDateString();
                    $slotPerBulan[$bln] ??= ['expected' => 0, 'terpenuhi' => 0, 'langsung' => 0, 'backup' => 0];
                    $slotPerBulan[$bln]['expected']++;
                    $slotWajib++;

                    if ($laporanTgl->has($tglStr)) {
                        $m = $laporanTgl->get($tglStr)->first();
                        $slotLangsung++;
                        $slotPerBulan[$bln]['terpenuhi']++;
                        $slotPerBulan[$bln]['langsung']++;
                        $slotDetail[] = [
                            'tanggal' => $tglStr,
                            'hari' => ['Senin', 'Rabu', 'Jumat'][intdiv($offset, 2)],
                            'status' => 'langsung',
                            'jenis' => $m->jenis_meeting,
                            'topic' => $m->topic,
                            'pengganti' => null,
                            'draft' => false,
                        ];
                    } else {
                        $idxKosong[] = count($slotDetail);
                        $slotDetail[] = [
                            'tanggal' => $tglStr,
                            'hari' => ['Senin', 'Rabu', 'Jumat'][intdiv($offset, 2)],
                            'status' => 'kosong',
                            'jenis' => null,
                            'topic' => null,
                            'pengganti' => null,
                            'draft' => $draftTgl->has($tglStr),
                        ];
                    }
                }

                foreach ($idxKosong as $i) {
                    if (empty($pool)) {
                        break;
                    }
                    $m = array_shift($pool);
                    $bln = Carbon::parse($slotDetail[$i]['tanggal'])->month;
                    $slotBackup++;
                    $slotPerBulan[$bln]['terpenuhi']++;
                    $slotPerBulan[$bln]['backup']++;
                    $slotDetail[$i]['status'] = 'backup';
                    $slotDetail[$i]['pengganti'] = [
                        'tanggal' => Carbon::parse($m->tanggal_pelaksanaan)->toDateString(),
                        'klien' => $m->catatanClient->pluck('nama_perusahaan')->filter()->implode(', '),
                        'topic' => $m->topic,
                    ];
                }

                $clientSisa += count($pool);
                foreach ($pool as $sisa) {
                    $clientSisaList[] = [
                        'tanggal' => Carbon::parse($sisa->tanggal_pelaksanaan)->toDateString(),
                        'jenis' => $sisa->jenis_meeting,
                        'klien' => $sisa->catatanClient->pluck('nama_perusahaan')->filter()->implode(', '),
                        'topic' => $sisa->topic,
                    ];
                }
                $minggu->addWeek();
            }
        }

        $slotTerpenuhi = $slotLangsung + $slotBackup;
        $slotKosong = $slotWajib - $slotTerpenuhi;

        $progress = $slotWajib > 0 ? round(($slotTerpenuhi / $slotWajib) * 100, 1) : 0;

        $perHariWajib = [
            'Senin' => ['hari' => 'Senin', 'wajib' => 0, 'langsung' => 0, 'backup' => 0, 'kosong' => 0, 'skor' => 0],
            'Rabu' => ['hari' => 'Rabu', 'wajib' => 0, 'langsung' => 0, 'backup' => 0, 'kosong' => 0, 'skor' => 0],
            'Jumat' => ['hari' => 'Jumat', 'wajib' => 0, 'langsung' => 0, 'backup' => 0, 'kosong' => 0, 'skor' => 0],
        ];
        foreach ($slotDetail as $sl) {
            $h = $sl['hari'];
            if (!isset($perHariWajib[$h])) {
                continue;
            }
            $perHariWajib[$h]['wajib']++;
            $perHariWajib[$h][$sl['status']]++;
        }
        foreach ($perHariWajib as $h => $v) {
            $terpenuhiH = $v['langsung'] + $v['backup'];
            $perHariWajib[$h]['skor'] = $v['wajib'] > 0 ? round(($terpenuhiH / $v['wajib']) * 100, 1) : 0;
        }

        $monthlyData = [];
        $monthlyProgress = [];
        $perBulan = [];
        for ($m = 1; $m <= $bulanBerjalan; $m++) {
            $sm = $slotPerBulan[$m] ?? null;
            $skor = $sm && $sm['expected'] > 0 ? ($sm['terpenuhi'] / $sm['expected']) * 100 : 0;

            $key = sprintf('%d-%02d', $tahun, $m);
            $monthlyData[$key] = round($skor, 1);
            $monthlyProgress[$key] = $nilaiTarget > 0 ? round(($skor / $nilaiTarget) * 100, 1) : 0;

            $perBulan[$key] = [
                'slot_wajib' => (int) ($sm['expected'] ?? 0),
                'langsung' => (int) ($sm['langsung'] ?? 0),
                'backup' => (int) ($sm['backup'] ?? 0),
                'kosong' => (int) (($sm['expected'] ?? 0) - ($sm['terpenuhi'] ?? 0)),
                'mom' => $laporanBulan->has($m) ? $laporanBulan[$m]->count() : 0,
                'mom_client' => $laporanBulan->has($m) ? $laporanBulan[$m]->where('catatan_client_count', '>', 0)->count() : 0,
                'skor' => round($skor, 1),
            ];
        }

        $dailyBreakdownPerMonth = [];
        $perHari = LaporanHarianSales::where(function ($q) {
            $q->where('is_draft', false)->orWhereNull('is_draft');
        })
            ->whereYear('tanggal_pelaksanaan', $tahun)
            ->selectRaw('tanggal_pelaksanaan as tanggal, COUNT(*) as total')
            ->groupBy('tanggal')
            ->get();

        foreach ($perHari as $row) {
            $d = Carbon::parse($row->tanggal);
            $dailyBreakdownPerMonth[$d->format('Y-m')][$d->format('Y-m-d')] = (float) $row->total;
        }
        ksort($dailyBreakdownPerMonth);

        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $progress - $nilaiTarget), '0'), '.');

        $draftDiSlotKosong = count(array_filter($slotDetail, fn($x) => $x['status'] === 'kosong' && $x['draft']));
        $potensiSetelahDraft = $slotWajib > 0 ? round((($slotTerpenuhi + $draftDiSlotKosong) / $slotWajib) * 100, 1) : $progress;
        $hariGanda = $laporanTgl->filter(fn($g) => $g->count() > 1)->count();

        usort($clientSisaList, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $slotTerpenuhi,
                'below' => max(0, $slotKosong),
            ],
            'mom_detail' => [
                'slot_wajib' => $slotWajib,
                'terpenuhi' => $slotLangsung,
                'dibackup_client' => $slotBackup,
                'kosong' => $slotKosong,
            ],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => [],
            'analisis' => [
                'tipe' => 'adm_mom',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'bulan_berjalan' => $bulanBerjalan,
                    'slot' => [
                        'wajib' => $slotWajib,
                        'langsung' => $slotLangsung,
                        'backup' => $slotBackup,
                        'kosong' => $slotKosong,
                        'client_sisa' => $clientSisa,
                    ],
                    'per_hari' => array_values($perHariWajib),
                    'draft_di_slot_kosong' => $draftDiSlotKosong,
                    'potensi_setelah_draft' => $potensiSetelahDraft,
                    'slots' => $slotDetail,
                    'per_bulan' => $perBulan,
                    'per_jenis' => $laporans->groupBy(fn($l) => trim((string) $l->jenis_meeting) ?: '-')->map->count()->sortDesc()->all(),
                    'drafts' => $drafts
                        ->sortByDesc('tanggal_pelaksanaan')
                        ->map(
                            fn($l) => [
                                'tanggal' => Carbon::parse($l->tanggal_pelaksanaan)->toDateString(),
                                'jenis' => $l->jenis_meeting,
                                'topic' => $l->topic,
                            ],
                        )
                        ->values()
                        ->all(),
                    'client_sisa_list' => $clientSisaList,
                    'sumber' => [
                        'final' => $laporans->count(),
                        'draft' => $drafts->count(),
                        'client' => $laporans->where('catatan_client_count', '>', 0)->count(),
                    ],
                    'kontrol' => [['kunci' => 'slot_wajib', 'a' => $slotWajib, 'b' => array_sum(array_column($slotPerBulan, 'expected'))], ['kunci' => 'slot_terpenuhi', 'a' => $slotTerpenuhi, 'b' => array_sum(array_column($slotPerBulan, 'terpenuhi'))], ['kunci' => 'slot_status', 'a' => $slotWajib, 'b' => count($slotDetail)], ['kunci' => 'mom_bulan', 'a' => $laporans->count(), 'b' => $laporanBulan->sum(fn($g) => $g->count())]],
                    'cek' => [['kunci' => 'slot_kosong', 'jumlah' => $slotKosong], ['kunci' => 'draft_di_slot_kosong', 'jumlah' => $draftDiSlotKosong], ['kunci' => 'draft_total', 'jumlah' => $drafts->count()], ['kunci' => 'backup_dipakai', 'jumlah' => $slotBackup], ['kunci' => 'client_tak_terpakai', 'jumlah' => $clientSisa], ['kunci' => 'hari_ganda', 'jumlah' => $hariGanda]],
                ],
            ],
        ];
    }

    public function calculateAkurasiKelengkapanDataPenjualan($item, $personId)
    {
        $hasil = $this->calculateAkurasiKelengkapanDataPenjualanDetail($item, $personId);

        return $hasil['progress'] ?? 0;
    }

    public function calculateAkurasiKelengkapanDataPenjualanDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $detail = $details->first();

        $nilaiTarget = (float) optional($detail)->nilai_target;
        $tahun = (int) (optional($detail)->detail_jangka ?? now()->year);

        if ($details->isEmpty() || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $norm = fn($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v)));

        $normNilai = function ($v, string $tipe) {
            switch ($tipe) {
                case 'uang':
                    return (int) round((float) ($v ?? 0));
                case 'angka':
                case 'materi':
                case 'perusahaan':
                    return (int) ($v ?? 0);
                case 'tanggal':
                    if (!$v) {
                        return '';
                    }
                    return $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : substr((string) $v, 0, 10);
                default:
                    $t = trim((string) ($v ?? ''));
                    return $t === '-' ? '' : $t;
            }
        };

        $nilaiSisi = function ($rows, int $indeks) use ($normNilai) {
            $hasil = [];
            foreach (self::FIELD_SINKRON as $kunci => $def) {
                $nilai = $rows->map(function ($row) use ($normNilai, $kunci, $def, $indeks) {
                    $mentah = $row->{$def[$indeks]} ?? null;

                    if ($kunci === 'total_kotor' && $mentah === null) {
                        $mentah = (float) ($row->harga_net ?? 0) * (int) ($row->pax ?? 0);
                    }

                    return $normNilai($mentah, $def[3]);
                });

                $hasil[$kunci] = in_array($def[3], ['uang', 'angka'], true) ? $nilai->sum() : ($nilai->first(fn($v) => !empty($v)) ?? $nilai->first());
            }

            $hasil['harga_net'] = $hasil['pax'] > 0
                ? (int) round($rows->sum(fn($r) => (float) ($r->harga_net ?? 0) * (int) ($r->pax ?? 0)) / $hasil['pax'])
                : (int) round((float) ($rows->first()->harga_net ?? 0));

            return $hasil;
        };

        $hasil = [
            'total' => 0,
            'sama' => 0,
            'selisih' => 0,
            'hanya_sales' => 0,
            'hanya_finance' => 0,
            'belum_keduanya' => 0,
            'per_bulan' => [],
            'per_hari' => [],
        ];

        $daftar = [];
        $selisihField = [];
        $selisihKelompok = [
            'Identitas & Jadwal' => 0,
            'Harga & Peserta (Pax)' => 0,
            'Komponen Biaya & Diskon' => 0,
            'Total Penjualan' => 0,
        ];
        $selisihBanyak = 0;
        $rkmTanpaData = 0;

        $mulai = Carbon::create($tahun, 1, 1)->startOfDay();
        $selesai = Carbon::create($tahun, 12, 31)->startOfDay();
        $hariIni = now()->startOfDay();
        if ($selesai->gt($hariIni)) {
            $selesai = $hariIni;
        }

        $fileExcluded = 'approval_pendapatan_excluded.json';
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $excludedIds = $disk->exists($fileExcluded) ? array_map('intval', json_decode($disk->get($fileExcluded), true) ?: []) : [];

        $rkm = $mulai->gt($selesai)
            ? collect()
            : RKM::whereDate('tanggal_awal', '>=', $mulai->toDateString())
                ->whereDate('tanggal_awal', '<=', $selesai->toDateString())
                ->whereNotIn('id', $excludedIds)
                ->orderBy('tanggal_awal')
                ->orderBy('id')
                ->get(['id', 'materi_key', 'perusahaan_key', 'tanggal_awal', 'tanggal_akhir']);

        if ($rkm->isNotEmpty()) {
            $ids = $rkm->pluck('id')->all();

            $finance = ApprovalPendapatan::whereIn('id_rkm', $ids)->get()->keyBy('id_rkm');
            $sales = ApprovalPendapatanSales::whereIn('id_rkm', $ids)->get()->keyBy('id_rkm');
            $adaPA = perhitunganNetSales::whereIn('id_rkm', $ids)->whereNull('deleted_at')->distinct()->pluck('id_rkm')->flip();

            $layak = $tahun <= 2026
                ? RKM::whereIn('id', $ids)
                    ->where('status', '0')
                    ->whereDoesntHave('peluang', function ($p) {
                        $p->where('tentatif', 1)->orWhere('tahap', 'lost');
                    })
                    ->pluck('id')
                    ->flip()
                : $adaPA;

            [$dipakai, $dilewati] = $rkm->partition(fn($r) => $layak->has($r->id) || $sales->has($r->id) || $finance->has($r->id));
            $rkmTanpaData = $dilewati->count();

            $kelas = $dipakai->groupBy(fn($r) => implode('|', [$r->materi_key, $r->perusahaan_key, Carbon::parse($r->tanggal_awal)->format('Y-m-d'), Carbon::parse($r->tanggal_akhir)->format('Y-m-d')]));

            foreach ($kelas as $grup) {
                $idRkm = $grup->first()->id;
                $f = $grup->map(fn($r) => $finance->get($r->id))->filter()->values();
                $s = $grup->map(fn($r) => $sales->get($r->id))->filter()->values();

                $bedaField = [];

                if ($f->isNotEmpty() && $s->isNotEmpty()) {
                    $nilaiS = $nilaiSisi($s, 1);
                    $nilaiF = $nilaiSisi($f, 2);
                    $kelompokHit = [];

                    foreach (self::FIELD_SINKRON as $kunci => $def) {
                        $a = $nilaiS[$kunci];
                        $b = $nilaiF[$kunci];
                        $cocok = is_string($a) || is_string($b) ? $norm($a) === $norm($b) : $a === $b;
                        if (!$cocok) {
                            $bedaField[] = ['kolom' => $def[0], 'tipe' => $def[3], 'sales' => $a, 'finance' => $b];
                            $selisihField[$def[0]] = ($selisihField[$def[0]] ?? 0) + 1;
                            $kel = self::KELOMPOK_FIELD[$kunci] ?? 'Lainnya';
                            $kelompokHit[$kel] = true;
                        }
                    }

                    foreach (array_keys($kelompokHit) as $kel) {
                        $selisihKelompok[$kel] = ($selisihKelompok[$kel] ?? 0) + 1;
                    }

                    $status = count($bedaField) > 0 ? 'selisih' : 'sama';
                    if (count($bedaField) >= 3) {
                        $selisihBanyak++;
                    }
                } elseif ($f->isNotEmpty()) {
                    $status = 'hanya_finance';
                } elseif ($s->isNotEmpty()) {
                    $status = 'hanya_sales';
                } else {
                    $status = 'belum_keduanya';
                }

                $tgl = Carbon::parse($grup->first()->tanggal_awal);
                $bulan = $tgl->format('Y-m');
                $hari = $tgl->format('Y-m-d');

                $hasil['total']++;
                $hasil[$status]++;

                $hasil['per_bulan'][$bulan]['total'] = ($hasil['per_bulan'][$bulan]['total'] ?? 0) + 1;
                $hasil['per_bulan'][$bulan][$status] = ($hasil['per_bulan'][$bulan][$status] ?? 0) + 1;
                $hasil['per_hari'][$bulan][$hari]['total'] = ($hasil['per_hari'][$bulan][$hari]['total'] ?? 0) + 1;

                if ($status === 'sama') {
                    $hasil['per_hari'][$bulan][$hari]['sama'] = ($hasil['per_hari'][$bulan][$hari]['sama'] ?? 0) + 1;
                } else {
                    $daftar[] = ['id_rkm' => $idRkm, 'tanggal' => $hari, 'status' => $status, 'beda' => $bedaField];
                }
            }
        }

        usort($daftar, fn($x, $y) => strcmp($y['tanggal'], $x['tanggal']));
        $totalBermasalah = count($daftar);
        arsort($selisihField);
        arsort($selisihKelompok);

        $progress = $hasil['total'] > 0 ? round(($hasil['sama'] / $hasil['total']) * 100, 1) : 0;

        $monthlyData = [];
        $monthlyProgress = [];
        foreach ($hasil['per_bulan'] as $bulan => $v) {
            $sama = $v['sama'] ?? 0;
            $monthlyData[$bulan] = $sama;
            $monthlyProgress[$bulan] = $v['total'] > 0 ? round(($sama / $v['total']) * 100, 1) : 0;
        }

        $dailyBreakdownPerMonth = [];
        $dailyProgressPerMonth = [];
        foreach ($hasil['per_hari'] as $bulan => $hari) {
            foreach ($hari as $tgl => $v) {
                $sama = $v['sama'] ?? 0;
                $dailyBreakdownPerMonth[$bulan][$tgl] = $sama;
                $dailyProgressPerMonth[$bulan][$tgl] = $v['total'] > 0 ? round(($sama / $v['total']) * 100, 1) : 0;
            }
        }

        ksort($monthlyData);
        ksort($monthlyProgress);
        ksort($dailyBreakdownPerMonth);
        ksort($dailyProgressPerMonth);
        ksort($hasil['per_bulan']);

        return [
            'progress' => $progress,
            'gap' => rtrim(rtrim(sprintf('%.1f', $progress - $nilaiTarget), '0'), '.'),
            'pie_chart' => [
                'above' => $hasil['sama'],
                'below' => max(0, $hasil['total'] - $hasil['sama']),
            ],
            'ringkasan' => [
                'total' => $hasil['total'],
                'sama' => $hasil['sama'],
                'selisih' => $hasil['selisih'],
                'hanya_sales' => $hasil['hanya_sales'],
                'hanya_finance' => $hasil['hanya_finance'],
                'belum_keduanya' => $hasil['belum_keduanya'],
            ],
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $dailyBreakdownPerMonth,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $dailyProgressPerMonth,
            'analisis' => [
                'tipe' => 'adm_akurasi',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'jumlah_rkm' => $rkm->count(),
                    'rkm_tanpa_data' => $rkmTanpaData,
                    'jumlah_kolom' => count(self::FIELD_SINKRON),
                    'selisih_banyak' => $selisihBanyak,
                    'selisih_kelompok' => $selisihKelompok,
                    'ringkasan' => [
                        'total' => $hasil['total'],
                        'sama' => $hasil['sama'],
                        'selisih' => $hasil['selisih'],
                        'hanya_sales' => $hasil['hanya_sales'],
                        'hanya_finance' => $hasil['hanya_finance'],
                        'belum_keduanya' => $hasil['belum_keduanya'],
                    ],
                    'per_bulan' => $hasil['per_bulan'],
                    'selisih_field' => $selisihField,
                    'daftar' => $daftar,
                    'total_bermasalah' => $totalBermasalah,
                    'kontrol' => [['kunci' => 'total_status', 'a' => $hasil['total'], 'b' => $hasil['sama'] + $hasil['selisih'] + $hasil['hanya_sales'] + $hasil['hanya_finance'] + $hasil['belum_keduanya']], ['kunci' => 'total_bulan', 'a' => $hasil['total'], 'b' => array_sum(array_column($hasil['per_bulan'], 'total'))], ['kunci' => 'sama_bulan', 'a' => $hasil['sama'], 'b' => array_sum(array_column($hasil['per_bulan'], 'sama'))], ['kunci' => 'bermasalah', 'a' => $hasil['total'] - $hasil['sama'], 'b' => $totalBermasalah]],
                    'cek' => [['kunci' => 'selisih', 'jumlah' => $hasil['selisih']], ['kunci' => 'hanya_sales', 'jumlah' => $hasil['hanya_sales']], ['kunci' => 'hanya_finance', 'jumlah' => $hasil['hanya_finance']], ['kunci' => 'belum_keduanya', 'jumlah' => $hasil['belum_keduanya']], ['kunci' => 'selisih_banyak', 'jumlah' => $selisihBanyak], ['kunci' => 'rkm_tanpa_data', 'jumlah' => $rkmTanpaData]],
                ],
            ],
        ];
    }
    public function calculateKonsistensiWebinarAdminSales($item, $personId)
    {
        $hasil = $this->calculateKonsistensiWebinarAdminSalesDetail($item, $personId);

        return $hasil['progress'] ?? 0;
    }

    public function calculateKonsistensiWebinarAdminSalesDetail($itemDetail, $personId = null)
    {
        $details = $itemDetail->detailTargetKPI;
        $first = $details->first();

        $tahun = (int) optional($first)->detail_jangka;
        $nilaiTarget = (float) optional($first)->nilai_target;

        if ($details->isEmpty() || $tahun < 2000 || $tahun > now()->year + 5) {
            return $this->getDefaultDetailResponse();
        }

        $now = now();
        $hariIni = $now->copy()->startOfDay();
        $berjalan = $tahun < $now->year ? 12 : ($tahun > $now->year ? 0 : $now->month);

        $totalWebinar = 0;
        $terisi = 0;
        $webinarBelumDiisi = [];
        $webinarList = [];
        $pesertaPerBulan = [];
        $statusPerBulan = [];
        $daily = [];
        $semua = collect();
        $bulanTanpaJadwal = $berjalan;

        if ($berjalan > 0) {
            $mappings = YearMapping::where('year', $tahun)
                ->where('month', '<=', $berjalan)
                ->with('eventDetail')
                ->orderBy('month')
                ->get(['id', 'month', 'planned_date', 'theme']);

            $bulanTanpaJadwal = max(0, $berjalan - $mappings->pluck('month')->unique()->count());

            $semua = PesertaWebinarSales::whereIn('year_mapping_id', $mappings->pluck('id'))->get();
            $pesertaRows = $semua->groupBy('year_mapping_id');

            foreach ($mappings as $mp) {
                $bln = (int) $mp->month;
                $rows = $pesertaRows->get($mp->id, collect());
                $jml = $rows->count();
                $sudahIsi = $jml > 0;
                $planned = $mp->planned_date ? Carbon::parse($mp->planned_date)->startOfDay() : null;

                $totalWebinar++;
                $statusPerBulan[$bln]['total'] = ($statusPerBulan[$bln]['total'] ?? 0) + 1;
                $statusPerBulan[$bln]['terisi'] = ($statusPerBulan[$bln]['terisi'] ?? 0) + ($sudahIsi ? 1 : 0);
                $pesertaPerBulan[$bln] = ($pesertaPerBulan[$bln] ?? 0) + $jml;

                $item = [
                    'id' => $mp->id,
                    'bulan' => $bln,
                    'tema' => $mp->theme,
                    'judul' => optional($mp->eventDetail)->title,
                    'planned_date' => $planned ? $planned->toDateString() : null,
                    'peserta' => $jml,
                    'status' => $sudahIsi ? 'terisi' : 'kosong',
                    'hari_lewat' => !$sudahIsi && $planned && $planned->lt($hariIni) ? $planned->diffInDays($hariIni) : null,
                    'tanpa_hp' => $rows->filter(fn($r) => blank($r->no_hp))->count(),
                    'tanpa_perusahaan' => $rows->filter(fn($r) => blank($r->id_perusahaan))->count(),
                    'tanpa_sales' => $rows->filter(fn($r) => blank($r->id_sales))->count(),
                    'email_ganda' => $rows->pluck('email_peserta')->map(fn($e) => mb_strtolower(trim((string) $e)))->filter()->countBy()->filter(fn($n) => $n > 1)->count(),
                ];
                $webinarList[] = $item;

                if ($sudahIsi) {
                    $terisi++;

                    if ($planned) {
                        $daily[$planned->format('Y-m')][$planned->format('Y-m-d')] = $jml;
                    }
                } else {
                    $webinarBelumDiisi[] = [
                        'id' => $mp->id,
                        'bulan' => $bln,
                        'tema' => $mp->theme,
                        'judul' => $item['judul'],
                        'planned_date' => $item['planned_date'],
                    ];
                }
            }
            ksort($daily);
        }

        $progress = $totalWebinar > 0 ? round(($terisi / $totalWebinar) * 100, 1) : 0;

        $monthlyData = [];
        $monthlyProgress = [];
        $perBulan = [];
        for ($m = 1; $m <= $berjalan; $m++) {
            $key = sprintf('%d-%02d', $tahun, $m);
            $st = $statusPerBulan[$m] ?? null;

            $totM = (int) ($st['total'] ?? 0);
            $isiM = (int) ($st['terisi'] ?? 0);
            $lengkap = $totM > 0 && $isiM === $totM;

            $monthlyData[$key] = $lengkap ? 1 : 0;
            $monthlyProgress[$key] = $totM > 0 ? round(($isiM / $totM) * 100, 1) : 0;
            $perBulan[$key] = [
                'total' => $totM,
                'terisi' => $isiM,
                'kosong' => max(0, $totM - $isiM),
                'peserta' => (int) ($pesertaPerBulan[$m] ?? 0),
                'pct' => $totM > 0 ? round(($isiM / $totM) * 100, 1) : 0,
            ];
        }

        $gap = $progress > $nilaiTarget ? 0 : rtrim(rtrim(sprintf('%.1f', $progress - $nilaiTarget), '0'), '.');

        $kosongList = array_filter($webinarList, fn($w) => $w['status'] === 'kosong');
        $kosongLewat = count(array_filter($kosongList, fn($w) => $w['hari_lewat'] !== null));$kosongBelumLewat = count($kosongList) -$kosongLewat;

        return [
            'progress' => $progress,
            'gap' => $gap,
            'pie_chart' => [
                'above' => $terisi,
                'below' => max(0, $totalWebinar -$terisi),
            ],
            'bulan_berjalan' => $berjalan,
            'total_webinar' => $totalWebinar,
            'webinar_terisi' => $terisi,
            'webinar_belum_diisi' => $webinarBelumDiisi,
            'peserta_per_bulan' => $pesertaPerBulan,
            'monthly_data' => $monthlyData,
            'daily_breakdown_per_month' => $daily,
            'monthly_progress' => $monthlyProgress,
            'daily_progress_per_month' => $daily,
            'analisis' => [
                'tipe' => 'adm_webinar',
                'data' => [
                    'tahun' => $tahun,
                    'target' => $nilaiTarget,
                    'progress' => $progress,
                    'bulan_berjalan' => $berjalan,
                    'total_webinar' => $totalWebinar,
                    'terisi' => $terisi,
                    'total_peserta' => $semua->count(),
                    'per_bulan' => $perBulan,
                    'ringkasan_kosong' => [
                        'lewat' => $kosongLewat,
                        'belum_jatuh_tempo' => $kosongBelumLewat,
                    ],
                    'webinar' => $webinarList,
                    'kelengkapan' => [
                        'tanpa_hp' => $semua->filter(fn($r) => blank($r->no_hp))->count(),
                        'tanpa_perusahaan' => $semua->filter(fn($r) => blank($r->id_perusahaan))->count(),
                        'tanpa_sales' => $semua->filter(fn($r) => blank($r->id_sales))->count(),
                        'email_ganda' => array_sum(array_column($webinarList, 'email_ganda')),
                    ],
                    'per_sales' => $semua->filter(fn($r) => !blank($r->id_sales))->countBy(fn($r) => (string)$r->id_sales)->sortDesc()->all(),
                    'per_info' => $semua->countBy(fn($r) => blank($r->info) ? '(kosong)' : mb_strtolower(trim($r->info)))->sortDesc()->all(),
                    'per_paket' => $semua->countBy(fn($r) => blank($r->paket) ? '(kosong)' : mb_strtolower(trim($r->paket)))->sortDesc()->all(),
                    'bulan_tanpa_jadwal' => $bulanTanpaJadwal,
                    'kontrol' => [['kunci' => 'total_webinar', 'a' => $totalWebinar, 'b' => count($webinarList)], ['kunci' => 'terisi', 'a' => $terisi, 'b' => array_sum(array_column($statusPerBulan, 'terisi'))], ['kunci' => 'peserta', 'a' => $semua->count(), 'b' => array_sum($pesertaPerBulan)]],
                    'cek' => [['kunci' => 'webinar_kosong', 'jumlah' => count($kosongList)], ['kunci' => 'kosong_sudah_lewat', 'jumlah' =>$kosongLewat], ['kunci' => 'bulan_tanpa_jadwal', 'jumlah' => $bulanTanpaJadwal], ['kunci' => 'tanpa_judul', 'jumlah' => count(array_filter($webinarList, fn($w) => blank($w['judul'])))], ['kunci' => 'tanpa_hp', 'jumlah' => $semua->filter(fn($r) => blank($r->no_hp))->count()], ['kunci' => 'tanpa_perusahaan', 'jumlah' =>$semua->filter(fn($r) => blank($r->id_perusahaan))->count()], ['kunci' => 'tanpa_sales', 'jumlah' => $semua->filter(fn($r) => blank($r->id_sales))->count()], ['kunci' => 'email_ganda', 'jumlah' => array_sum(array_column($webinarList, 'email_ganda'))]],
                ],
            ],
        ];
    }
}