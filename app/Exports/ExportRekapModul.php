<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExportRekapModul implements WithMultipleSheets
{
    public function __construct(private array $data, private array $filter = [])
    {
    }

    public function sheets(): array
    {
        $regular = collect($this->data['data_regular']);
        $authorize = collect($this->data['data_authorize']);

        $regularRows = $regular->flatten(1);
        $authorizeRows = $authorize->flatten(1);
        $allRows = $regularRows->concat($authorizeRows);

        return [
            new RekapWorksheet('Ringkasan', ['Keterangan', 'Nilai', 'Sumber Data'], collect([
                ['Tahun', $this->filter['tahun'] ?? 'Semua', 'Filter tahun berdasarkan Awal Training (Detail Modul, kolom H)'],
                ['Bulan', $this->filter['bulan'] ?? 'Semua', 'Filter bulan berdasarkan Awal Training (Detail Modul, kolom H)'],
                ['Triwulan', $this->filter['triwulan'] ?? 'Semua', 'Filter triwulan berdasarkan Awal Training (Detail Modul, kolom H)'],
                ['Total Nomor Modul (seluruh data)', $this->data['total_nomor'], 'Database: jumlah seluruh record NomorModul, tanpa filter'],
                ['Total Baris Modul (seluruh data)', $this->data['total_modul'], 'Database: jumlah seluruh record Modul, tanpa filter'],
                ['Total Nomor Regular (seluruh data)', $this->data['total_regular'], 'Database: jumlah record NomorModul bertipe Regular, tanpa filter'],
                ['Total Nomor Authorize (seluruh data)', $this->data['total_authorize'], 'Database: jumlah record NomorModul bertipe Authorize, tanpa filter'],
                ['Total Nomor Regular (filter)', $regularRows->pluck('no_modul')->filter()->unique()->count(), 'Detail Modul: jumlah nomor modul unik (kolom C), tipe Regular (kolom B)'],
                ['Total Nomor Authorize (filter)', $authorizeRows->pluck('no_modul')->filter()->unique()->count(), 'Detail Modul: jumlah nomor modul unik (kolom C), tipe Authorize (kolom B)'],
                ['Total Baris Modul Regular (filter)', $regularRows->count(), 'Detail Modul: jumlah baris bertipe Regular (kolom B); setara sum Regular kolom G'],
                ['Total Baris Modul Authorize (filter)', $authorizeRows->count(), 'Detail Modul: jumlah baris bertipe Authorize (kolom B); setara sum Authorize kolom G'],
                ['Pax Regular', (int) $regularRows->sum('jumlah'), 'Detail Modul: sum Jumlah (kolom J), tipe Regular (kolom B); setara sum Regular kolom H'],
                ['Pax Authorized', (int) $authorizeRows->sum('jumlah'), 'Detail Modul: sum Jumlah (kolom J), tipe Authorize (kolom B); setara sum Authorize kolom H'],
                ['Total Jumlah Modul (filter)', (int) $allRows->sum('jumlah'), 'Detail Modul: sum seluruh Jumlah (kolom J), Pax Regular + Pax Authorized'],
                ['Total Nilai Modul (filter)', (float) $allRows->sum('total'), 'Detail Modul: sum seluruh Total (kolom L)'],
            ])),
            $this->summarySheet('Regular', $regular),
            $this->summarySheet('Authorize', $authorize),
            new RekapWorksheet('Detail Modul', [
                'No', 'Tipe', 'Nomor Modul', 'Kode Materi', 'Nama Materi',
                'Kategori', 'Vendor',
                'Awal Training', 'Akhir Training', 'Jumlah', 'Harga Satuan',
                'Total', 'Note',
            ], $allRows->values()->map(function ($modul, $index) {
                return [
                    $index + 1,
                    $modul->nomorModul?->type ?? '-',
                    $modul->nomorModul?->no_modul ?? (string) $modul->no_modul,
                    $modul->materi?->kode_materi ?? $modul->kode_materi ?? '-',
                    $modul->materi?->nama_materi ?? $modul->nama_materi ?? '-',
                    $modul->materi?->kategori_materi ?: '-',
                    $modul->materi?->vendor ?: '-',
                    $this->formatDate($modul->awal_training),
                    $this->formatDate($modul->akhir_training),
                    (int) $modul->jumlah,
                    (float) $modul->harga_satuan,
                    (float) $modul->total,
                    $modul->note ?? '',
                ];
            })),
        ];
    }

    private function summarySheet(string $title, Collection $groups): RekapWorksheet
    {
        $rows = $groups->values()->map(function ($group, $index) {
            $first = $group->first();

            return [
                $index + 1,
                $first->materi?->kode_materi ?? $first->kode_materi ?? '-',
                $first->materi?->nama_materi ?? $first->nama_materi ?? '-',
                $first->materi?->kategori_materi ?: '-',
                $first->materi?->vendor ?: '-',
                $group->pluck('no_modul')->filter()->unique()->count(),
                $group->count(),
                (int) $group->sum('jumlah'),
                (float) $group->sum('total'),
            ];
        });

        return new RekapWorksheet($title, [
            'No', 'Kode Materi', 'Nama Materi', 'Kategori', 'Vendor',
            'Jumlah Nomor PO Unik', 'Jumlah Data Modul',
            $title === 'Regular' ? 'Pax Regular' : 'Pax Authorized',
            'Total',
        ], $rows);
    }

    private function formatDate($date): string
    {
        return $date ? \Carbon\Carbon::parse($date)->format('d M Y') : '-';
    }
}
