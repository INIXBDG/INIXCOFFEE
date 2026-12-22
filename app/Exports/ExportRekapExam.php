<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExportRekapExam implements WithMultipleSheets
{
    public function __construct(private array $data)
    {
    }

    public function sheets(): array
    {
        $filter = $this->data['filter'];

        return [
            new RekapWorksheet('Ringkasan', ['Keterangan', 'Nilai'], collect([
                ['Tahun', $filter['tahun'] ?? 'Semua'],
                ['Bulan', $filter['bulan'] ?? 'Semua'],
                ['Triwulan', $filter['triwulan'] ?? 'Semua'],
                ['Total Exam', $this->data['total_exam']],
                ['Total Peserta', $this->data['total_peserta']],
                ['Total Lulus', $this->data['total_lulus']],
                ['Total Tidak Lulus', $this->data['total_tidak_lulus']],
                ['Total Tidak Exam', $this->data['total_tidak_exam']],
            ])),
            $this->summarySheet('Materi Exam', 'materi_exam', 'Materi | Kategori'),
            $this->summarySheet('Instansi', 'instansi', 'Instansi'),
            $this->summarySheet('Instruktur', 'instruktur', 'Instruktur'),
            $this->summarySheet('Kategori', 'kategori', 'Kategori Exam'),
            new RekapWorksheet('Detail Peserta', [
                'No', 'ID Dokumentasi', 'ID Exam', 'ID Peserta',
                'Tanggal Pelaksanaan', 'Nama Peserta', 'Perusahaan',
                'Materi Exam', 'Kategori RKM', 'Instruktur',
                'Status', 'Keterangan Lulus',
            ], collect($this->data['data']['semua'])->values()->map(function ($row, $index) {
                return [
                    $index + 1,
                    $row['dokumentasi_id'],
                    data_get($row, 'exam.id', '-'),
                    data_get($row, 'peserta.id', '-'),
                    $row['tanggal_pelaksanaan'],
                    data_get($row, 'peserta.nama', '-'),
                    data_get($row, 'exam.perusahaan', '-'),
                    data_get($row, 'rkm.materi') ?? data_get($row, 'exam.materi', '-'),
                    data_get($row, 'rkm.kategori', '-'),
                    data_get($row, 'rkm.instruktur', '-'),
                    $row['status'],
                    $row['keterangan_lulus'],
                ];
            })),
        ];
    }

    private function summarySheet(string $title, string $key, string $firstColumn): RekapWorksheet
    {
        $rows = collect($this->data[$key])->map(function ($group, $name) {
            return [
                $name,
                $group['total_exam'],
                $group['total_peserta'],
                $group['total_lulus'],
                $group['total_tidak_lulus'],
                $group['total_tidak_exam'],
            ];
        })->values()->map(fn ($row, $index) => array_merge([$index + 1], $row));

        return new RekapWorksheet($title, [
            'No', $firstColumn, 'Total Exam', 'Total Peserta',
            'Lulus', 'Tidak Lulus', 'Tidak Exam',
        ], $rows);
    }
}
