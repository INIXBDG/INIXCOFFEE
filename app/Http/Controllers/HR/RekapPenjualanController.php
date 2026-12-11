<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\Peluang;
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
        $awal = sprintf('%04d-01-01', $tahun);
        $akhir = sprintf('%04d-12-31', $tahun);

        $deal = Peluang::withoutGlobalScopes()
            ->with([
                'materiRelation',
                'perusahaan',
                'rkm' => fn ($q) => $q->withTrashed(),
                'aktivitas' => fn ($q) => $q->withoutGlobalScopes()->with(['contact', 'peserta']),
            ])
            ->whereNotNull('merah')
            ->whereBetween('periode_mulai', [$awal, $akhir])
            ->get();

        $bulanan = [];
        for ($m = 1; $m <= 12; $m++) {
            $items = $deal->filter(fn ($p) => Carbon::parse($p->periode_mulai)->month === $m);
            $data = $this->ringkas($items);
            $data['bulan'] = Carbon::create($tahun, $m, 1)->locale('id')->translatedFormat('F');
            $data['minggu'] = $items
                ->groupBy(fn ($p) => Carbon::parse($p->periode_mulai)->startOfWeek(Carbon::MONDAY)->format('Y-m-d'))
                ->sortKeys()
                ->map(function ($grup, $senin) {
                    $awalMinggu = Carbon::parse($senin)->locale('id');

                    return $this->ringkas($grup) + [
                        'label' => $awalMinggu->translatedFormat('d M') . ' – ' . $awalMinggu->copy()->addDays(6)->translatedFormat('d M'),
                    ];
                })
                ->values();
            $bulanan[] = $data;
        }

        $materi = $deal->groupBy('materi')
            ->map(fn ($grup) => $this->ringkas($grup) + [
                'nama' => $grup->first()->materiRelation->nama_materi ?? 'Materi tidak diketahui',
            ])
            ->sortByDesc('pendapatan')
            ->values();

        $namaSales = User::pluck('username', 'id_sales');
        $sales = $deal->groupBy('id_sales')
            ->map(fn ($grup, $id) => $this->ringkas($grup) + ['nama' => $namaSales[$id] ?? ($id ?: 'Tanpa sales')])
            ->sortByDesc('pendapatan')
            ->values();

        return response()->json([
            'total' => $this->ringkas($deal),
            'bulanan' => $bulanan,
            'materi' => $materi,
            'sales' => $sales,
            'audit' => $this->audit($deal),
        ]);
    }

    private function audit($merah)
    {
        $karyawan = karyawan::whereIn('kode_karyawan', $merah->pluck('id_sales')->filter()->unique())
            ->get()
            ->keyBy('kode_karyawan');
        $tgl = fn ($v) => $v ? Carbon::parse($v)->format('Y-m-d') : null;

        return $merah->map(function ($p) use ($karyawan, $tgl) {
            $sales = $karyawan->get($p->id_sales);

            $masalah = array_keys(array_filter([
                'Status kelas sudah bukan merah, tapi masih ikut dihitung' => $p->tahap !== 'merah',
                'Data kelas sudah dihapus, tapi masih ikut dihitung' => ! is_null($p->deleted_at),
                'Nilai final belum diisi, jadi pendapatan dihitung dari harga dikurangi net sales' => is_null($p->final),
                'Nama materi tidak ditemukan di data' => ! $p->materiRelation,
                'Data perusahaan tidak ditemukan' => ! $p->perusahaan,
                'Data sales tidak ditemukan' => ! $sales,
                'Harga belum diisi atau nilainya 0' => (float) $p->harga <= 0,
                'Jumlah peserta belum diisi atau nilainya 0' => (int) $p->pax <= 0,
                'Net sales belum diisi, nilainya 0, atau minus' => (float) $p->netsales <= 0,
                'Tanggal selesai kosong atau lebih awal dari tanggal mulai' => ! $p->periode_selesai || $tgl($p->periode_selesai) < $tgl($p->periode_mulai),
            ]));

            return [
                'id' => $p->id,
                'materi' => $p->materiRelation->nama_materi ?? '-',
                'perusahaan' => $p->perusahaan->nama_perusahaan ?? '-',
                'tanggal' => Carbon::parse($p->periode_mulai)->locale('id')->translatedFormat('d F Y'),
                'pax' => (int) $p->pax,
                'sales' => $sales->nama_lengkap ?? $p->id_sales ?? '-',
                'wa' => $this->nomorWa($sales->whatsapp ?? $sales->Telepon ?? null),
                'masalah' => $masalah,
                'selesai' => $p->periode_selesai ? Carbon::parse($p->periode_selesai)->locale('id')->translatedFormat('d F Y') : '-',
                'harga' => (float) $p->harga,
                'nett' => (float) $p->netsales,
                'pendapatan' => $this->nilai($p),
                'catatan' => $p->catatan ?: '-',
                'link' => url('crm/peluang/detail/' . $p->id),
                'info' => [
                    'ID RKM' => $p->id_rkm ?? '-',
                    'Tahap' => $p->tahap ?? '-',
                    'Dihapus Pada' => $p->deleted_at ? Carbon::parse($p->deleted_at)->locale('id')->translatedFormat('d F Y') : '-',
                    'Perusahaan Pendaftar' => $p->perusahaan_pendaftar ?? '-',
                    'Final Harga' => is_null($p->final) ? '-' : 'Rp ' . number_format((float) $p->final, 0, ',', '.'),
                    'Event' => $p->rkm->event ?? '-',
                    'Metode Kelas' => $p->rkm->metode_kelas ?? '-',
                    'Ruang' => $p->rkm->ruang ?? '-',
                    'Exam' => $p->rkm ? ($p->rkm->exam == 1 ? 'Ya' : 'Tidak') : '-',
                    'Authorize' => $p->rkm ? ($p->rkm->authorize == 1 ? 'Ya' : 'Tidak') : '-',
                    'Tentatif' => $p->tentatif ? 'Ya' : 'Tidak',
                    'Update Merah' => $p->merah ? Carbon::parse($p->merah)->locale('id')->translatedFormat('d F Y') : '-',
                ],
                'aktivitas' => $p->aktivitas->map(fn ($a) => [
                    'waktu' => $a->waktu_aktivitas ? Carbon::parse($a->waktu_aktivitas)->format('d-m-Y') : '-',
                    'jenis' => $a->aktivitas,
                    'kontak' => $a->contact->nama ?? $a->peserta->nama ?? '-',
                    'deskripsi' => $a->deskripsi ?? '-',
                ])->values(),
            ];
        })->sortByDesc(fn ($r) => count($r['masalah']))->values();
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

    private function nilai($p): float
    {
        if (is_null($p->final)) {
            return ((float) $p->harga - (float) $p->netsales) * (int) $p->pax;
        }

        return (float) $p->final;
    }

    private function ringkas($items): array
    {
        return [
            'kelas' => $items->count(),
            'pax' => $items->sum(fn ($p) => (int) $p->pax),
            'penawaran' => $items->sum(fn ($p) => (float) $p->harga * (int) $p->pax),
            'pendapatan' => round($items->sum(fn ($p) => $this->nilai($p))),
        ];
    }
}