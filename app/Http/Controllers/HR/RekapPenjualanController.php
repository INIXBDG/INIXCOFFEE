<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\RKM;
use App\Models\User;
use App\Models\karyawan;
use Carbon\Carbon;

class RekapPenjualanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('HR.rekapPenjualan.index', ['currentYear' => (int) date('Y')]);
    }

    public function getData($year)
    {
        $tahun = (int) $year;

        $data = $this->ambilRkm(Carbon::create($tahun, 1, 1), Carbon::create($tahun, 12, 31));

        $bulanan = [];
        for ($m = 1; $m <= 12; $m++) {
            $items = $data->filter(fn ($d) => $d->tanggal->month === $m);
            $hasil = $this->ringkas($items);
            $hasil['bulan'] = Carbon::create($tahun, $m, 1)->locale('id')->translatedFormat('F');
            $hasil['minggu'] = $items
                ->groupBy(fn ($d) => $d->tanggal->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d'))
                ->sortKeys()
                ->map(function ($grup, $senin) {
                    $awalMinggu = Carbon::parse($senin)->locale('id');

                    return $this->ringkas($grup) + [
                        'label' => $awalMinggu->translatedFormat('d M') . ' – ' . $awalMinggu->copy()->addDays(6)->translatedFormat('d M'),
                    ];
                })
                ->values();
            $bulanan[] = $hasil;
        }

        $materi = $data->groupBy('materi')
            ->map(fn ($grup, $nama) => $this->ringkas($grup) + ['nama' => $nama])
            ->sortByDesc('pendapatan')
            ->values();

        $namaSales = User::pluck('username', 'id_sales');
        $sales = $data->groupBy('id_sales')
            ->map(fn ($grup, $id) => $this->ringkas($grup) + ['nama' => $namaSales[$id] ?? ($id ?: 'Tanpa sales')])
            ->sortByDesc('pendapatan')
            ->values();

        return response()->json([
            'total' => $this->ringkas($data),
            'bulanan' => $bulanan,
            'materi' => $materi,
            'sales' => $sales,
            'audit' => $this->audit($data),
        ]);
    }

    public function ambilRkm(Carbon $awal, Carbon $akhir)
    {
        return RKM::with([
                'materi:id,nama_materi',
                'perusahaan:id,nama_perusahaan',
                'peluang' => fn ($q) => $q->withoutGlobalScopes()->with([
                    'aktivitas' => fn ($a) => $a->withoutGlobalScopes()->with(['contact', 'peserta']),
                ]),
            ])
            ->whereBetween('tanggal_awal', [$awal->toDateString(), $akhir->toDateString()])
            ->get()
            ->filter(fn ($r) => (string) $r->status === '0')
            ->map(function ($r) {
                $p = $r->peluang;
                $pax = (int) $r->pax;
                $harga = (float) ($r->harga_jual ?: ($p->harga ?? 0));
                $nett = (float) ($p->netsales ?? 0);
                $final = $p->final ?? null;

                $kunci = $r->materi
                    ? implode('|', [
                        $r->materi->id,
                        $r->tanggal_awal,
                        $r->tanggal_akhir,
                        trim((string) $r->metode_kelas),
                        trim((string) $r->instruktur_key),
                        trim((string) $r->instruktur_key2),
                        trim((string) $r->asisten_key),
                    ])
                    : 'rkm-' . $r->id;

                return (object) [
                    'kunci' => $kunci,
                    'rkm' => $r,
                    'peluang' => $p,
                    'tanggal' => Carbon::parse($r->tanggal_awal),
                    'materi' => $r->materi->nama_materi ?? 'Materi tidak diketahui',
                    'id_sales' => $r->sales_key ?: ($p->id_sales ?? null),
                    'pax' => $pax,
                    'harga' => $harga,
                    'nett' => $nett,
                    'pendapatan' => is_null($final) ? ($harga - $nett) * $pax : (float) $final,
                ];
            })
            ->values();
    }

    private function audit($data)
    {
        $karyawan = karyawan::whereIn('kode_karyawan', $data->pluck('id_sales')->filter()->unique())
            ->get()
            ->keyBy('kode_karyawan');
        $tgl = fn ($v) => $v ? Carbon::parse($v)->locale('id')->translatedFormat('d F Y') : '-';

        return $data->map(function ($d) use ($karyawan, $tgl) {
            $r = $d->rkm;
            $p = $d->peluang;
            $sales = $karyawan->get($d->id_sales);

            $masalah = array_keys(array_filter([
                'Data peluang tidak ditemukan' => ! $p,
                'Tahap peluang bukan merah, padahal RKM merah' => $p && $p->tahap !== 'merah',
                'Data peluang sudah dihapus' => $p && ! is_null($p->deleted_at),
                'Nilai final belum diisi, pendapatan dihitung dari harga dikurangi net sales' => $p && is_null($p->final),
                'Nama materi tidak ditemukan di data' => ! $r->materi,
                'Data perusahaan tidak ditemukan' => ! $r->perusahaan,
                'Data sales tidak ditemukan' => ! $sales,
                'Harga belum diisi atau nilainya 0' => $d->harga <= 0,
                'Jumlah peserta belum diisi atau nilainya 0' => $d->pax <= 0,
                'Net sales belum diisi, nilainya 0, atau minus' => $d->nett <= 0,
                'Tanggal selesai kosong atau lebih awal dari tanggal mulai' => ! $r->tanggal_akhir || Carbon::parse($r->tanggal_akhir)->lt(Carbon::parse($r->tanggal_awal)),
            ]));

            return [
                'id' => $r->id,
                'materi' => $d->materi,
                'perusahaan' => $r->perusahaan->nama_perusahaan ?? '-',
                'tanggal' => $tgl($r->tanggal_awal),
                'selesai' => $tgl($r->tanggal_akhir),
                'pax' => $d->pax,
                'sales' => $sales->nama_lengkap ?? $d->id_sales ?? '-',
                'wa' => $this->nomorWa($sales->whatsapp ?? $sales->Telepon ?? null),
                'masalah' => $masalah,
                'harga' => $d->harga,
                'nett' => $d->nett,
                'pendapatan' => $d->pendapatan,
                'catatan' => $p->catatan ?? '-',
                'link' => $p ? url('crm/peluang/detail/' . $p->id) : null,
                'info' => [
                    'ID RKM' => $r->id,
                    'Tahap Peluang' => $p->tahap ?? '-',
                    'Perusahaan Pendaftar' => $p->perusahaan_pendaftar ?? '-',
                    'Final Harga' => is_null($p->final ?? null) ? '-' : 'Rp ' . number_format((float) $p->final, 0, ',', '.'),
                    'Event' => $r->event ?? '-',
                    'Metode Kelas' => $r->metode_kelas ?? '-',
                    'Ruang' => $r->ruang ?? '-',
                    'Exam' => $r->exam == 1 ? 'Ya' : 'Tidak',
                    'Authorize' => $r->authorize == 1 ? 'Ya' : 'Tidak',
                    'Tentatif' => $p ? ($p->tentatif ? 'Ya' : 'Tidak') : '-',
                    'Update Merah' => $tgl($p->merah ?? null),
                ],
                'aktivitas' => $p ? $p->aktivitas->map(fn ($a) => [
                    'waktu' => $a->waktu_aktivitas ? Carbon::parse($a->waktu_aktivitas)->format('d-m-Y') : '-',
                    'jenis' => $a->aktivitas,
                    'kontak' => $a->contact->nama ?? $a->peserta->nama ?? '-',
                    'deskripsi' => $a->deskripsi ?? '-',
                ])->values() : [],
            ];
        })->sortByDesc(fn ($row) => count($row['masalah']))->values();
    }

    private function nomorWa($nomor): ?string
    {
        $n = preg_replace('/\D/', '', (string) $nomor);

        if (str_starts_with($n, '0')) {
            $n = '62' . substr($n, 1);
        } elseif (str_starts_with($n, '8')) {
            $n = '62' . $n;
        }

        return preg_match('/^62\d{8,13}$/', $n) ? $n : null;
    }

    private function ringkas($items): array
    {
        return [
            'kelas' => $items->unique('kunci')->count(),
            'pax' => $items->sum('pax'),
            'penawaran' => $items->sum(fn ($d) => $d->harga * $d->pax),
            'nett' => $items->sum(fn ($d) => $d->nett * $d->pax),
            'pendapatan' => round($items->sum('pendapatan')),
        ];
    }
}