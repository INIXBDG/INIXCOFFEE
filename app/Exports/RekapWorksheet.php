<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class RekapWorksheet extends DefaultValueBinder implements
    FromCollection, WithHeadings, WithTitle, ShouldAutoSize, WithCustomValueBinder
{
    public function __construct(
        private string $sheetName,
        private array $headers,
        private Collection $rows
    ) {
    }

    public function title(): string
    {
        return $this->sheetName;
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    // Pertahankan kode/nomor sebagai teks dan cegah isi teks menjadi formula Excel.
    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
