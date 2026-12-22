<?php

namespace App\Imports;

use App\Models\KategoriDaftarTugas;
use App\Models\KontrolTugas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DaftarTugasImport implements ToModel, WithHeadingRow, WithValidation, WithBatchInserts, WithChunkReading, SkipsEmptyRows, SkipsOnFailure
{
    private const TIPE = [
        'harian' => 'Harian',
        'mingguan' => 'Mingguan',
        'bulanan' => 'Bulanan',
        'quartal' => 'Quartal',
        'semester' => 'Semester',
        'tahunan' => 'Tahunan',
    ];

    private const SHIFT = [
        'shift 1' => 'Shift 1',
        'shift 2' => 'Shift 2',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    private const BULAN = [
        'januari' => 'January',
        'februari' => 'February',
        'maret' => 'March',
        'april' => 'April',
        'mei' => 'May',
        'juni' => 'June',
        'juli' => 'July',
        'agustus' => 'August',
        'september' => 'September',
        'oktober' => 'October',
        'november' => 'November',
        'desember' => 'December',
    ];

    protected $userId;
    protected $jabatanPembuat;
    protected $seen = [];
    protected $urutanKategori = null;
    protected $urutanTugas = null;
    protected $stats = ['created' => 0, 'skipped' => 0, 'errors' => []];

    public function __construct($userId, $jabatanPembuat = null)
    {
        $this->userId = $userId;
        $this->jabatanPembuat = $jabatanPembuat;
    }

    protected function parseDate($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }

        if (is_numeric($value) && $value > 20000 && $value < 80000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($value))->toDateString();
            } catch (\Throwable $e) {
                return null;
            }
        }

        $text = trim(preg_replace('/\s+/', ' ', (string) $value), " -\t\n\r\0\x0B");
        $text = str_ireplace(array_keys(self::BULAN), array_values(self::BULAN), $text);

        $formats = ['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'd F Y', 'j F Y', 'Y-m-d H:i:s', 'd-m-Y H:i:s', 'd/m/Y H:i:s'];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, $text);
            } catch (\Throwable $e) {
                continue;
            }

            if ($date && strcasecmp($date->format($format), $text) === 0) {
                return $date->toDateString();
            }

            if ($date && Carbon::hasFormat($text, $format) && !$date->getLastErrors()) {
                $normalized = ltrim($date->format($format), '0');
                if (strcasecmp($normalized, ltrim($text, '0')) === 0) {
                    return $date->toDateString();
                }
            }
        }

        return null;
    }

    protected function normalizeTurunan(string $tipe, ?string $shift): array
    {
        if ($shift === null || $shift === '') {
            return [true, null];
        }

        if ($tipe === 'Harian') {
            $s = self::SHIFT[strtolower($shift)] ?? null;
            return in_array($s, ['Shift 1', 'Shift 2'], true) ? [true, $s] : [false, null];
        }

        if ($tipe === 'Mingguan') {
            $s = self::SHIFT[strtolower($shift)] ?? null;
            return in_array($s, ['Sabtu', 'Minggu'], true) ? [true, $s] : [false, null];
        }

        if ($tipe === 'Bulanan') {
            if (is_numeric($shift) && (int) $shift >= 1 && (int) $shift <= 31) {
                return [true, str_pad((string) (int) $shift, 2, '0', STR_PAD_LEFT)];
            }
            return [false, null];
        }

        return [true, null];
    }

    protected function nextUrutanKategori(): int
    {
        if ($this->urutanKategori === null) {
            $this->urutanKategori = (int) (KategoriDaftarTugas::max('urutan') ?? 0);
        }
        return ++$this->urutanKategori;
    }

    protected function nextUrutanTugas(): int
    {
        if ($this->urutanTugas === null) {
            $this->urutanTugas = (int) (KontrolTugas::max('urutan') ?? 0);
        }
        return ++$this->urutanTugas;
    }

    protected function skip(string $message)
    {
        $this->stats['skipped']++;
        $this->stats['errors'][] = $message;
        return null;
    }

    public function prepareForValidation($data, $index)
    {
        foreach (['tugas', 'tipe', 'shift', 'keterangan'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = trim($data[$key]);
            }
        }

        if (!empty($data['tipe'])) {
            $data['tipe'] = self::TIPE[strtolower($data['tipe'])] ?? $data['tipe'];
        }

        return $data;
    }

    public function model(array $row)
    {
        if (empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) {
            return null;
        }

        $tugas = trim((string) ($row['tugas'] ?? ''));
        if ($tugas === '') {
            return null;
        }

        $tipeInput = trim((string) ($row['tipe'] ?? ''));
        if ($tipeInput === '') {
            return $this->skip("Tugas '{$tugas}' tidak memiliki tipe");
        }

        $tipe = self::TIPE[strtolower($tipeInput)] ?? null;
        if (!$tipe) {
            return $this->skip("Tugas '{$tugas}' memiliki tipe tidak valid: '{$tipeInput}'");
        }

        $rawDate = $row['deadline_date'] ?? null;
        $deadline = $this->parseDate($rawDate);
        if (!$deadline) {
            $shown = is_scalar($rawDate) ? (string) $rawDate : '';
            return $this->skip("Tugas '{$tugas}' memiliki deadline_date tidak valid: '{$shown}'");
        }

        $shiftInput = isset($row['shift']) ? trim((string) $row['shift']) : null;
        [$shiftOk, $tipeTurunan] = $this->normalizeTurunan($tipe, $shiftInput);
        if (!$shiftOk) {
            return $this->skip("Tugas '{$tugas}' memiliki shift tidak sesuai untuk tipe {$tipe}: '{$shiftInput}'");
        }

        $judul = Str::title($tugas);

        $kategori = KategoriDaftarTugas::where('judul_kategori', $judul)
            ->where('id_user', $this->userId)
            ->where('Tipe', $tipe)
            ->where(function ($q) use ($tipeTurunan) {
                $tipeTurunan === null ? $q->whereNull('tipe_turunan') : $q->where('tipe_turunan', $tipeTurunan);
            })
            ->first();

        if (!$kategori) {
            $kategori = KategoriDaftarTugas::create([
                'judul_kategori' => $judul,
                'id_user' => $this->userId,
                'Tipe' => $tipe,
                'tipe_turunan' => $tipeTurunan,
                'Jabatan_Pembuat' => $this->jabatanPembuat ?? Auth::user()->jabatan,
                'urutan' => $this->nextUrutanKategori(),
            ]);
        }

        $key = $kategori->id . '|' . $deadline;
        if (isset($this->seen[$key])) {
            return $this->skip("Tugas '{$tugas}' untuk tanggal {$deadline} dobel di dalam file");
        }
        $this->seen[$key] = true;

        $exists = KontrolTugas::where('id_karyawan', $this->userId)
            ->where('id_DaftarTugas', $kategori->id)
            ->whereDate('Deadline_Date', $deadline)
            ->exists();

        if ($exists) {
            return $this->skip("Tugas '{$tugas}' untuk tanggal {$deadline} sudah ada");
        }

        $this->stats['created']++;

        return new KontrolTugas([
            'id_karyawan' => $this->userId,
            'id_DaftarTugas' => $kategori->id,
            'status' => 0,
            'Deadline_Date' => $deadline,
            'urutan' => $this->nextUrutanTugas(),
            'bukti' => null,
        ]);
    }

    public function onFailure(Failure ...$failures)
    {
        foreach ($failures as $failure) {
            $this->stats['skipped']++;
            $this->stats['errors'][] = 'Baris ' . $failure->row() . ': ' . implode(', ', $failure->errors());
        }
    }

    public function rules(): array
    {
        return [
            '*.tugas' => 'nullable|string|max:255',
            '*.tipe' => 'nullable|in:Harian,Mingguan,Bulanan,Quartal,Semester,Tahunan',
            '*.deadline_date' => 'nullable',
            '*.shift' => 'nullable',
            '*.keterangan' => 'nullable|string|max:500',
        ];
    }

    public function batchSize(): int
    {
        return 100;
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function getStats()
    {
        return $this->stats;
    }
}