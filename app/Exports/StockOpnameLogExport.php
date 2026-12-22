<?php

namespace App\Exports;

use App\Models\StockOpnameLog;
use App\Support\BuktiImage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class StockOpnameLogExport implements FromCollection, WithHeadings, WithMapping, WithDrawings, WithEvents
{
    private $rows;

    public function collection()
    {
        return $this->rows ??= StockOpnameLog::with(['barang', 'karyawan'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'No Nota',
            'Nama Barang',
            'Jenis',
            'Nilai Sebelumnya',
            'Nilai Hari Ini',
            'Selisih',
            'Notes',
            'Bukti',
        ];
    }

    public function map($log): array
    {
        static $no = 0;
        $no++;

        $jenis = match ($log->jenis_transaksi) {
            'masuk' => 'Masuk',
            'keluar' => 'Keluar',
            'awal' => 'Stock Awal',
            default => $log->jenis_transaksi ?? '-',
        };

        return [
            $no,
   <?php

namespace App\Exports;

use App\Models\StockOpnameLog;
use App\Support\BuktiImage;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

class StockOpnameLogExport implements FromCollection, WithHeadings, WithMapping, WithDrawings, WithEvents
{
    private $rows;

    public function collection()
    {
        return $this->rows ??= StockOpnameLog::with(['barang', 'karyawan'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'No Nota',
            'Nama Barang',
            'Jenis',
            'Nilai Sebelumnya',
            'Nilai Hari Ini',
            'Selisih',
            'Notes',
            'Bukti',
        ];
    }

    public function map($log): array
    {
        static $no = 0;
        $no++;

        $jenis = match ($log->jenis_transaksi) {
            'masuk' => 'Masuk',
            'keluar' => 'Keluar',
            'awal' => 'Stock Awal',
            default => $log->jenis_transaksi ?? '-',
        };

        return [
            $no,
            $log->updated_at?->format('d/m/Y H:i') ?? '-',
            $log->no_nota ?? '-',
            $log->barang?->nama_barang ?? '-',
            $jenis,
            $log->stock_sebelumnya ?? 0,
            $log->stock_hari_ini ?? 0,
            $log->selisih ?? 0,
            $log->notes ?? '-',
            '', // Bukti: diisi gambar lewat drawings()
        ];
    }

    public function drawings()
    {
        $drawings = [];

        foreach ($this->collection() as $i => $log) {
            $path = BuktiImage::fullPath($log->bukti);
            if (!$path) {
                continue;
            }

            $d = new Drawing();
            $d->setPath($path);
            $d->setHeight(60);
            $d->setCoordinates('J' . ($i + 2)); // baris 1 = heading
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

                $widths = ['A' => 6, 'B' => 18, 'C' => 24, 'D' => 28, 'E' => 12, 'F' => 16, 'G' => 16, 'H' => 10, 'I' => 30, 'J' => 14];
                foreach ($widths as $col => $w) {
                    $s->getColumnDimension($col)->setWidth($w);
                }

                $last = $this->collection()->count() + 1;
                for ($r = 2; $r <= $last; $r++) {
                    $s->getRowDimension($r)->setRowHeight(50);
                }

                $s->getStyle("A1:J{$last}")->getAlignment()->setVertical('center');
                $s->getStyle('A1:J1')->getFont()->setBold(true);
            },
        ];
    }
}