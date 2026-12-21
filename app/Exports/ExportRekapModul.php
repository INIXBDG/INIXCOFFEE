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
            new RekapWorksheet('Ringkasan', ['Keterangan', 'Nilai'], collect([
                ['Tahun', $this->filter['tahun'] ?? 'Semua'],
                ['Bulan', $this->filter['bulan'] ?? 'Semua'],
                ['Triwulan', $this->filter['triwulan'] ?? 'Semua'],
                ['Total Nomor Modul (seluruh data)', $this->data['total_nomor']],
                ['Total Baris Modul (seluruh data)', $this->data['total_modul']],
                ['Total Nomor Regular (seluruh data)', $this->data['total_regular']],
                ['Total Nomor Authorize (seluruh data)', $this->data['total_authorize']],
                ['Total Nomor Regular (filter)', $regularRows->pluck('no_modul')->filter()->unique()->count()],
                ['Total Nomor Authorize (filter)', $authorizeRows->pluck('no_modul')->filter()->unique()->count()],
                ['Total Baris Modul Regular (filter)', $regularRows->count()],
                ['Total Baris Modul Authorize (filter)', $authorizeRows->count()],
                ['Jumlah Modul Regular (filter)', (int) $regularRows->sum('jumlah')],
                ['Jumlah Modul Authorize (filter)', (int) $authorizeRows->sum('jumlah')],
                ['Total Jumlah Modul (filter)', (int) $allRows->sum('jumlah')],
                ['Total Nilai Modul (filter)', (float) $allRows->sum('total')],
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
            'No', 'Kode Materi', 'Nama Materi', 'Kategori', 'Vendor', 'Jumlah Nomor Modul',
            'Jumlah Baris', 'Jumlah Modul', 'Total',
        ], $rows);
    }

    private function formatDate($date): string
    {
        return $date ? \Carbon\Carbon::parse($date)->format('d M Y') : '-';
    }
}
