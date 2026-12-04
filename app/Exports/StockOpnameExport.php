<?php

namespace App\Exports;

use App\Models\StockOpname;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StockOpnameExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $no = 0;

    public function collection()
    {
        return StockOpname::with(['latestBukti', 'picData'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Stock Awal',
            'Stock Masuk',
            'Stock Keluar',
            'Stock Sekarang',
            'Kategori',
            'Satuan',
            'Notes',
            'PIC',
            'Updated',
            'Bukti Terakhir',
        ];
    }

    public function map($item): array
    {
        $this->no++;

        return [
            $this->no,
            $item->kode_barang,
            $item->nama_barang,
            $item->stock_awal,
            $item->stock_masuk,
            $item->stock_keluar,
            $item->stock_sekarang,
            $item->kategori,
            $item->satuan,
            $item->notes ?? '-',
            $item->picData?->nama_lengkap ?? '-',
            $item->updated_at?->format('d/m/Y H:i') ?? '',
            $item->latestBukti?->bukti_url ?? '-',
        ];
    }
}