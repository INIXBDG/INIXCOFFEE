<?php

namespace App\Exports;

use App\Models\StockOpname;
use App\Support\BuktiImage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class StockOpnameExport implements FromCollection, WithHeadings, WithMapping, WithDrawings, WithEvents
{
    private $rows;
    private int $no = 0;

    public function collection()
    {
        return $this->rows ??= StockOpname::with(['latestBukti', 'picData'])->latest()->get();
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
            '', // Bukti: diisi gambar lewat drawings()
        ];
    }

    public function drawings()
    {
        $drawings = [];

        foreach ($this->collection() as $i => $item) {
            $path = BuktiImage::fullPath($item->latestBukti?->bukti);
            if (!$path) {
                continue;
            }

            $d = new Drawing();
            $d->setPath($path);
            $d->setHeight(60);
            $d->setCoordinates('L' . ($i + 2)); // baris 1 = heading
            $d->setOffsetX(5);
            $d->setOffsetY(5);
            $drawings[] = $d;
        }

        return $drawings;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet->getDelegate();

                $widths = [
                    'A' => 6, 'B' => 18, 'C' => 28, 'D' => 12, 'E' => 12, 'F' => 12,
                    'G' => 14, 'H' => 20, 'I' => 12, 'J' => 30, 'K' => 20, 'L' => 14,
                ];
                foreach ($widths as $col => $w) {
                    $s->getColumnDimension($col)->setWidth($w);
                }

                $last = $this->collection()->count() + 1;
                for ($r = 2; $r <= $last; $r++) {
                    $s->getRowDimension($r)->setRowHeight(50);
                }

                $s->getStyle("A1:L{$last}")->getAlignment()->setVertical('center');
                $s->getStyle('A1:L1')->getFont()->setBold(true);
            },
        ];
    }
}