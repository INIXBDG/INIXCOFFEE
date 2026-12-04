<?php

namespace App\Exports;

use App\Models\StockOpnameLog;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StockOpnameLogExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $no = 0;

    public function collection()
    {
        return StockOpnameLog::with(['barang', 'karyawan'])->latest()->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Update',
            'Nama Barang',
            'Jenis',
            'Nilai Sebelumnya',
            'Nilai Hari Ini',
            'Selisih',
            'Notes',
            'PIC',
            'Bukti',
        ];
    }

    public function map($log): array
    {
        $this->no++;

        $jenis = match ($log->jenis_transaksi) {
            'masuk' => 'Masuk',
            'keluar' => 'Keluar',
            'awal' => 'Stock Awal',
            default => $log->jenis_transaksi ?? '-',
        };

        return [
            $this->no,
            $log->updated_at?->format('d/m/Y H:i') ?? '',
            $log->barang?->nama_barang ?? '-',
            $jenis,
            $log->stock_sebelumnya ?? 0,
            $log->stock_hari_ini ?? 0,
            $log->selisih ?? 0,
            $log->notes ?? '-',
            $log->karyawan?->nama_lengkap ?? '-',
            $log->bukti_url ?? '-',
        ];
    }
}