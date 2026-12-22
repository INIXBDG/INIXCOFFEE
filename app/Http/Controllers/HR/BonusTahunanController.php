<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Models\BonusTahunan;
use App\Models\karyawan;
use App\Models\LogGaji;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class BonusTahunanController extends Controller
{
    private static bool $tableEnsured = false;

    private bool $tampilDesimal = true;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View HR|Managament Gaji');
    }

    private function ensureTableExists(): void
    {
        if (self::$tableEnsured) {
            return;
        }

        if (!Schema::hasTable('bonus_tahunans')) {
            Schema::create('bonus_tahunans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('karyawan_id')->constrained('karyawans')->onDelete('cascade');
                $table->integer('tahun')->index();
                $table->integer('bulan')->default(12)->index();
                $table->string('nama_lengkap')->nullable();
                $table->string('nip', 100)->nullable();
                $table->string('divisi', 150)->nullable();
                $table->string('jabatan')->nullable();
                $table->decimal('basic_salary', 15, 2)->default(0);
                $table->string('rekening_maybank')->nullable();
                $table->string('status_karyawan')->nullable();
                $table->date('tanggal_bergabung')->nullable();
                $table->integer('masa_kerja_bulan')->default(0);
                $table->string('masa_kerja_teks')->nullable();
                $table->string('skema_bonus', 30)->default('standar');
                $table->decimal('multiplier', 10, 4)->default(1)->change();
                $table->decimal('nominal_bonus', 15, 2)->default(0);
                $table->text('catatan')->nullable();
                $table->boolean('is_locked')->default(false);
                $table->boolean('is_edited')->default(false);
                $table->boolean('is_excluded')->default(false);
                $table->timestamps();

                $table->unique(['karyawan_id', 'tahun', 'bulan'], 'unique_bonus_karyawan_periode');
            });
        } else {
            $additions = [
                'nama_lengkap' => fn (Blueprint $t) => $t->string('nama_lengkap')->nullable(),
                'nip' => fn (Blueprint $t) => $t->string('nip', 100)->nullable(),
                'divisi' => fn (Blueprint $t) => $t->string('divisi', 150)->nullable(),
                'is_edited' => fn (Blueprint $t) => $t->boolean('is_edited')->default(false),
                'is_excluded' => fn (Blueprint $t) => $t->boolean('is_excluded')->default(false),
            ];

            foreach ($additions as $column => $definition) {
                if (!Schema::hasColumn('bonus_tahunans', $column)) {
                    Schema::table('bonus_tahunans', function (Blueprint $t) use ($definition) {
                        $definition($t);
                    });
                }
            }
        }

        self::$tableEnsured = true;
    }

    public function index(Request $request)
    {
        $this->ensureTableExists();

        $tahunSekarang = (int) $request->input('year', now()->year);
        $divisiList = karyawan::query()
            ->whereNotNull('divisi')
            ->where('divisi', '!=', '')
            ->where('divisi', '!=', 'Pilih Divisi')
            ->distinct()
            ->orderBy('divisi')
            ->pluck('divisi');

        return view('HR.bonus_tahunan.index', compact('tahunSekarang', 'divisiList'));
    }

    public function getData(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        try {
            $tahun = (int) $request->input('year', now()->year);
            $search = trim($request->input('search', ''));
            $divisi = $request->input('divisi');
            $statusKaryawan = $request->input('status_karyawan');
            $skema = $request->input('skema_bonus');

            $dataset = $this->generateBonusData($tahun, $search, $divisi, $statusKaryawan, $skema);

            return response()->json([
                'success' => true,
                'data' => $dataset['items'],
                'summary' => $dataset['summary'],
                'period' => [
                    'year' => $tahun,
                    'year_bonus' => $tahun - 1,
                    'month' => 12,
                    'month_name' => 'Desember',
                    'cutoff_date' => Carbon::create($tahun - 1, 12, 31)->translatedFormat('d F Y'),
                ],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Bonus Tahunan getData Error: ' . $e->getMessage(), [
                'exception' => $e
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateSkema(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        $validated = $request->validate([
            'karyawan_id' => 'required|integer|exists:karyawans,id',
            'tahun' => 'required|integer',
            'skema_bonus' => 'required|string|in:standar,2x,4x,custom',
            'full_edit' => 'nullable|boolean',
            'basic_salary' => 'nullable|numeric|min:0',
            'custom_nominal' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string|max:500',
            'nama_lengkap' => 'nullable|string|max:255',
            'nip' => 'nullable|string|max:100',
            'divisi' => 'nullable|string|max:150',
            'jabatan' => 'nullable|string|max:255',
            'rekening_maybank' => 'nullable|string|max:100',
            'status_karyawan' => 'nullable|string|in:Karyawan Tetap,Karyawan Kontrak,Karyawan Probation',
            'tanggal_bergabung' => 'nullable|date',
            'masa_kerja_bulan' => 'nullable|integer|min:0|max:12',
            'masa_kerja_teks' => 'nullable|string|max:100',
        ]);

        $tahun = (int) $validated['tahun'];
        $emp = karyawan::findOrFail($validated['karyawan_id']);
        $saved = BonusTahunan::where('karyawan_id', $emp->id)->where('tahun', $tahun)->where('bulan', 12)->first();

        if ($saved && $saved->is_excluded) {
            return response()->json([
                'success' => false,
                'message' => "{$emp->nama_lengkap} sedang dikeluarkan dari perhitungan bonus.",
            ], 422);
        }

        $skema = $validated['skema_bonus'];
        $fullEdit = $request->boolean('full_edit');

        $customInput = $request->filled('custom_nominal')
            ? (float) $validated['custom_nominal']
            : ($saved ? (float) $saved->nominal_bonus : 0.0);

        if ($fullEdit) {
            $bulanKerja = (int) ($validated['masa_kerja_bulan'] ?? 0);

            if ($bulanKerja <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bulan kerja harus diisi minimal 1 bulan.',
                ], 422);
            }

            $basicSalary = (float) ($validated['basic_salary'] ?? 0);
            $teks = trim((string) ($validated['masa_kerja_teks'] ?? ''));

            $attributes = [
                'nama_lengkap' => $validated['nama_lengkap'] ?? $emp->nama_lengkap,
                'nip' => $validated['nip'] ?? $emp->nip,
                'divisi' => $validated['divisi'] ?? $emp->divisi,
                'jabatan' => $validated['jabatan'] ?? $emp->jabatan,
                'basic_salary' => $basicSalary,
                'rekening_maybank' => ($validated['rekening_maybank'] ?? '') !== '' ? $validated['rekening_maybank'] : null,
                'status_karyawan' => $validated['status_karyawan'] ?? 'Karyawan Tetap',
                'tanggal_bergabung' => !empty($validated['tanggal_bergabung']) ? $validated['tanggal_bergabung'] : null,
                'masa_kerja_bulan' => $bulanKerja,
                'masa_kerja_teks' => $teks !== '' ? $teks : $this->teksBulan($bulanKerja),
                'is_edited' => true,
            ];
        } elseif ($saved && $saved->is_edited) {
            $bulanKerja = (int) $saved->masa_kerja_bulan;

            if ($bulanKerja <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => "{$emp->nama_lengkap} belum berhak menerima bonus pencairan Desember {$tahun}.",
                ], 422);
            }

            $basicSalary = (float) $saved->basic_salary;
            $attributes = [];
        } else {
            $masa = $this->hitungMasaKerja($emp, $tahun);

            if (!$masa['berhak']) {
                return response()->json([
                    'success' => false,
                    'message' => "{$emp->nama_lengkap} belum berhak menerima bonus pencairan Desember {$tahun} karena tidak bekerja pada tahun " . ($tahun - 1) . '.',
                ], 422);
            }

            $bulanKerja = $masa['bulan_kerja'];
            $basicSalary = ($saved && (float) $saved->basic_salary > 0)
                ? (float) $saved->basic_salary
                : $this->getBasicSalaryForEmployee($emp, $tahun);

            $attributes = [
                'nama_lengkap' => $emp->nama_lengkap,
                'nip' => $emp->nip,
                'divisi' => $emp->divisi,
                'jabatan' => $emp->jabatan,
                'basic_salary' => $basicSalary,
                'rekening_maybank' => $emp->rekening_maybank,
                'status_karyawan' => $this->determineStatusKaryawan($emp, $masa['cutoff']),
                'tanggal_bergabung' => $masa['join_date']?->toDateString(),
                'masa_kerja_bulan' => $bulanKerja,
                'masa_kerja_teks' => $masa['teks'],
            ];
        }

        $calc = $this->calculateBonusNominal($bulanKerja, $skema, $basicSalary, $customInput);

        $attributes['skema_bonus'] = $skema;
        $attributes['multiplier'] = $calc['multiplier'];
        $attributes['nominal_bonus'] = $calc['nominal'];
        $attributes['catatan'] = $request->has('catatan')
            ? ($validated['catatan'] ?? null)
            : ($saved ? $saved->catatan : null);

        $bonus = BonusTahunan::updateOrCreate(
            [
                'karyawan_id' => $emp->id,
                'tahun' => $tahun,
                'bulan' => 12,
            ],
            $attributes
        );

        return response()->json([
            'success' => true,
            'message' => "Data bonus untuk " . ($bonus->nama_lengkap ?: $emp->nama_lengkap) . " berhasil diperbarui.",
            'data' => $bonus,
        ]);
    }

    public function toggleInclude(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        $validated = $request->validate([
            'tahun' => 'required|integer',
            'ikut' => 'required|boolean',
            'karyawan_id' => 'nullable|integer|exists:karyawans,id',
            'karyawan_ids' => 'nullable|array',
            'karyawan_ids.*' => 'integer|exists:karyawans,id',
        ]);

        $ids = collect($validated['karyawan_ids'] ?? []);
        if (!empty($validated['karyawan_id'])) {
            $ids->push((int) $validated['karyawan_id']);
        }
        $ids = $ids->unique()->values();

        if ($ids->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada karyawan yang dipilih.'], 422);
        }

        $tahun = (int) $validated['tahun'];
        $ikut = $request->boolean('ikut');

        DB::beginTransaction();
        try {
            foreach ($ids as $id) {
                $bonus = BonusTahunan::firstOrNew([
                    'karyawan_id' => $id,
                    'tahun' => $tahun,
                    'bulan' => 12,
                ]);
                $bonus->is_excluded = !$ikut;
                $bonus->save();
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $ids->count() . ' karyawan ' . ($ikut ? 'diikutsertakan dalam' : 'dikeluarkan dari') . ' perhitungan bonus.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menyimpan: ' . $e->getMessage()], 500);
        }
    }

    public function bulkUpdate(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        $validated = $request->validate([
            'tahun' => 'required|integer',
            'skema_bonus' => 'required|string|in:standar,2x,4x',
            'karyawan_ids' => 'nullable|array',
            'karyawan_ids.*' => 'integer|exists:karyawans,id',
        ]);

        $tahun = (int) $validated['tahun'];
        $skema = $validated['skema_bonus'];

        $dataset = $this->generateBonusData($tahun);
        $items = $dataset['items'];

        if (!empty($validated['karyawan_ids'])) {
            $items = $items->whereIn('karyawan_id', $validated['karyawan_ids']);
        }

        $eligible = $items->where('berhak', true)->values();
        $skippedCount = $items->where('berhak', false)->count();
        $updatedCount = 0;

        DB::beginTransaction();
        try {
            foreach ($eligible as $item) {
                $calc = $this->calculateBonusNominal((int) $item['bulan_kerja'], $skema, (float) $item['basic_salary']);

                BonusTahunan::updateOrCreate(
                    [
                        'karyawan_id' => $item['karyawan_id'],
                        'tahun' => $tahun,
                        'bulan' => 12,
                    ],
                    [
                        'nama_lengkap' => $item['nama_lengkap'],
                        'nip' => $item['nip'] === '-' ? null : $item['nip'],
                        'divisi' => $item['divisi'] === '-' ? null : $item['divisi'],
                        'jabatan' => $item['jabatan'],
                        'basic_salary' => $item['basic_salary'],
                        'rekening_maybank' => $item['rekening_maybank'] === '-' ? null : $item['rekening_maybank'],
                        'status_karyawan' => $item['status_karyawan'],
                        'tanggal_bergabung' => $item['tanggal_bergabung_raw'],
                        'masa_kerja_bulan' => $item['masa_kerja_bulan'],
                        'masa_kerja_teks' => $item['masa_kerja'],
                        'skema_bonus' => $skema,
                        'multiplier' => $calc['multiplier'],
                        'nominal_bonus' => $calc['nominal'],
                    ]
                );
                $updatedCount++;
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Berhasil memperbarui {$updatedCount} karyawan ke skema {$skema}. {$skippedCount} karyawan dilewati karena belum berhak.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal bulk update: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function recalculateAll(Request $request): JsonResponse
    {
        $this->ensureTableExists();

        $tahun = (int) $request->input('year', now()->year);

        DB::beginTransaction();

        try {
            $bonuses = BonusTahunan::where('tahun', $tahun)
                ->where('bulan', 12)
                ->get();

            foreach ($bonuses as $bonus) {
                if ($bonus->is_excluded || $bonus->skema_bonus === 'custom') continue;

                $emp = karyawan::find($bonus->karyawan_id);
                if (!$emp) continue;

                $basicSalary = $bonus->is_edited
                    ? (float) $bonus->basic_salary
                    : $this->getBasicSalaryForEmployee($emp, $tahun);
                if ($basicSalary <= 0) continue;

                $bulanKerja = max(1, min(12, (int) $bonus->masa_kerja_bulan));
                $calc = $this->calculateBonusNominal($bulanKerja, $bonus->skema_bonus, $basicSalary);

                $bonus->update([
                    'basic_salary'  => $basicSalary,
                    'multiplier'    => $calc['multiplier'],
                    'nominal_bonus' => $calc['nominal'],
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Seluruh data bonus tahunan {$tahun} berhasil dihitung ulang menggunakan gaji terbaru.",
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghitung ulang: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function exportExcel(Request $request)
    {
        $this->ensureTableExists();
        $this->tampilDesimal = filter_var($request->input('desimal', true), FILTER_VALIDATE_BOOLEAN);

        $tahun = (int) $request->input('year', now()->year);
        $tahunBonus = $tahun - 1;
        $search = trim($request->input('search', ''));
        $divisi = $request->input('divisi');
        $statusKaryawan = $request->input('status_karyawan');
        $skema = $request->input('skema_bonus');

        $dataset = $this->generateBonusData($tahun, $search, $divisi, $statusKaryawan, $skema);
        $items = $dataset['items']->where('berhak', true)->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle("Bonus Tahunan {$tahun}");

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E79'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ];

        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ];

        $currencyStyle = [
            'numberFormat' => ['formatCode' => $this->tampilDesimal ? '#,##0.00' : '#,##0'],
        ];

        $totalStyle = [
            'font' => ['bold' => true, 'size' => 11],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E7E6E6'],
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
        ];

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', "DAFTAR PENCAIRAN BONUS TAHUNAN - DESEMBER {$tahun}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', "PT INIXINDO AMIETE MANDIRI • Periode Kerja: Januari - Desember {$tahunBonus} • Pencairan: Desember {$tahun}");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
        $sheet->getRowDimension(2)->setRowHeight(18);

        $headers = [
            'No',
            'Jabatan',
            'Nama Lengkap',
            'Basic Salary (Rp)',
            'Rekening Maybank',
            'Status Karyawan',
            'Masa Kerja',
            'Skema Bonus',
            'Nominal Bonus (Rp)',
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:I4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(26);

        $rowNum = 5;
        $i = 1;
        $totalBasic = 0;
        $totalBonus = 0;

        foreach ($items as $row) {
            $sheet->setCellValue("A{$rowNum}", $i++);
            $sheet->setCellValue("B{$rowNum}", $row['jabatan']);
            $sheet->setCellValue("C{$rowNum}", $row['nama_lengkap']);
            $sheet->setCellValue("D{$rowNum}", $this->tampilDesimal ? $row['basic_salary'] : $this->potong((float) $row['basic_salary']));
            $sheet->setCellValueExplicit("E{$rowNum}", (string) $row['rekening_maybank'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue("F{$rowNum}", $row['status_karyawan']);
            $sheet->setCellValue("G{$rowNum}", $row['masa_kerja']);
            $sheet->setCellValue("H{$rowNum}", strtoupper($row['skema_bonus']));
            $sheet->setCellValue("I{$rowNum}", $this->tampilDesimal ? $row['nominal_bonus'] : $this->potong((float) $row['nominal_bonus']));

            $totalBasic += (float) $row['basic_salary'];
            $totalBonus += (float) $row['nominal_bonus'];

            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 5) {
            $sheet->getStyle("A5:I{$lastRow}")->applyFromArray($dataStyle);
            $sheet->getStyle("D5:D{$lastRow}")->applyFromArray($currencyStyle);
            $sheet->getStyle("I5:I{$lastRow}")->applyFromArray($currencyStyle);

            $sheet->getStyle("A5:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E5:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        $sheet->mergeCells("A{$rowNum}:C{$rowNum}");
        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        if ($lastRow >= 5 && $this->tampilDesimal) {
            $sheet->setCellValue("D{$rowNum}", "=SUM(D5:D{$lastRow})");
            $sheet->setCellValue("I{$rowNum}", "=SUM(I5:I{$lastRow})");
        } elseif ($lastRow >= 5) {
            $sheet->setCellValue("D{$rowNum}", $this->potong($totalBasic));
            $sheet->setCellValue("I{$rowNum}", $this->potong($totalBonus));
        } else {
            $sheet->setCellValue("D{$rowNum}", 0);
            $sheet->setCellValue("I{$rowNum}", 0);
        }

        $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray($totalStyle);
        $sheet->getStyle("A{$rowNum}:I{$rowNum}")->applyFromArray($totalStyle);
        $sheet->getStyle("D{$rowNum}")->applyFromArray($currencyStyle);
        $sheet->getStyle("I{$rowNum}")->applyFromArray($currencyStyle);
        $sheet->getStyle("A{$rowNum}:C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "Bonus_Tahunan_Desember_{$tahun}.xlsx";
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer->save('php://output');
        exit();
    }

    public function exportPdf(Request $request)
    {
        $this->ensureTableExists();
        $this->tampilDesimal = filter_var($request->input('desimal', true), FILTER_VALIDATE_BOOLEAN);
        $tahun = (int) $request->input('year', now()->year);
        $tahunBonus = $tahun - 1;
        $mode = $request->input('mode', 'rekap');
        if (!in_array($mode, ['rekap', 'per_orang', 'semua_surat'], true)) {
            $mode = 'rekap';
        }
        $polos = filter_var($request->input('polos', false), FILTER_VALIDATE_BOOLEAN);
        $nomorSurat = trim((string) $request->input('nomor_surat', ''));
        if ($nomorSurat === '') {
            $nomorSurat = '........../HRD-INIX/XII/' . $tahun;
        }

        if ($mode === 'per_orang') {
            $karyawanId = (int) $request->input('karyawan_id', 0);
            $dataset = $this->generateBonusData($tahun);
            $items = $dataset['items']
                ->where('berhak', true)
                ->where('karyawan_id', $karyawanId)
                ->values();

            if ($items->isEmpty()) {
                abort(404, 'Data karyawan tidak ditemukan atau belum berhak menerima bonus.');
            }
        } else {
            $search = trim($request->input('search', ''));
            $divisi = $request->input('divisi');
            $statusKaryawan = $request->input('status_karyawan');
            $skema = $request->input('skema_bonus');

            $dataset = $this->generateBonusData($tahun, $search, $divisi, $statusKaryawan, $skema);
            $items = $dataset['items']->where('berhak', true)->values();
        }

        $items = $items->map(fn ($row) => $this->decorateItem($row, $tahunBonus))->values();

        $totalBonus = round((float) $items->sum('nominal_bonus'), 2);
        $totalBasic = round((float) $items->sum('basic_salary'), 2);

        $summary = [
            'total_karyawan'      => $items->count(),
            'total_basic_salary'  => $totalBasic,
            'total_nominal_bonus' => $totalBonus,
            'total_basic_fmt'     => $this->rp($totalBasic),
            'total_bonus_fmt'     => $this->rp($totalBonus),
            'total_terbilang'     => $this->terbilangRupiah($totalBonus),
        ];

        $data = [
            'items' => $items,
            'summary' => $summary,
            'tahun' => $tahun,
            'tahunBonus' => $tahunBonus,
            'polos' => $polos,
            'tampilDesimal' => $this->tampilDesimal,
            'nomorSurat' => $nomorSurat,
            'profil' => $this->companyProfile(),
            'ttd' => $this->resolveTandaTangan(),
            'logo' => $polos ? null : $this->assetDataUri('assets/img/inixs'),
            'background' => $polos ? null : $this->assetDataUri('assets/surat/backgrounds/kops'),
        ];

        $view = $mode === 'rekap' ? 'HR.bonus_tahunan.pdf_rekap' : 'HR.bonus_tahunan.pdf_surat';

        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'portrait');

        $suffix = $polos ? '_Polos' : '';

        if ($mode === 'per_orang') {
            $nama = Str::slug($items->first()['nama_lengkap'], '_');
            return $pdf->download("Surat_Bonus_{$nama}_Desember_{$tahun}{$suffix}.pdf");
        }

        if ($mode === 'semua_surat') {
            return $pdf->download("Surat_Bonus_Per_Karyawan_Desember_{$tahun}{$suffix}.pdf");
        }

        return $pdf->download("Surat_Rekap_Bonus_Tahunan_Desember_{$tahun}{$suffix}.pdf");
    }

    private function resolveTandaTangan(): array
    {
        $user = Auth::user();

        $namaPembuat = '';
        $jabatanPembuat = '';

        if ($user) {
            $namaPembuat = (string) ($user->nama_lengkap ?? $user->name ?? $user->nama ?? $user->username ?? $user->email ?? '');

            $karyawanUser = $user->karyawan ?? null;
            if (!$karyawanUser instanceof karyawan && $namaPembuat !== '') {
                $karyawanUser = karyawan::whereRaw('LOWER(TRIM(nama_lengkap)) = ?', [mb_strtolower(trim($namaPembuat))])->first();
            }

            if ($karyawanUser instanceof karyawan) {
                $namaPembuat = $karyawanUser->nama_lengkap ?: $namaPembuat;
                $jabatanPembuat = (string) ($karyawanUser->jabatan ?? '');
            }
        }

        $gm = $this->findKaryawanByJabatan(['gm', 'general manager']);
        $dirut = $this->findKaryawanByJabatan(['direktur utama']);

        return [
            [
                'peran' => 'Dibuat oleh,',
                'nama' => $namaPembuat,
                'jabatan' => $jabatanPembuat,
            ],
            [
                'peran' => 'Disetujui oleh,',
                'nama' => $gm?->nama_lengkap ?? '',
                'jabatan' => $gm?->jabatan ?? 'GM',
            ],
            [
                'peran' => 'Disetujui oleh,',
                'nama' => $dirut?->nama_lengkap ?? '',
                'jabatan' => $dirut?->jabatan ?? 'Direktur Utama',
            ],
        ];
    }

    private function findKaryawanByJabatan(array $jabatanList): ?karyawan
    {
        $placeholders = implode(',', array_fill(0, count($jabatanList), '?'));

        return karyawan::query()
            ->whereRaw("LOWER(TRIM(jabatan)) IN ({$placeholders})", $jabatanList)
            ->where('status_aktif', '1')
            ->orderBy('id')
            ->first();
    }

    private function companyProfile(): array
    {
        return [
            'nama' => 'INIXINDO',
            'unit' => 'Human Resources Department',
            'alamat' => 'Alamat lengkap perusahaan',
            'kontak' => 'Telp. (000) 0000000  |  Email: hrd@perusahaan.co.id',
            'kota' => '.....................',
        ];
    }

    private function assetDataUri(string $basePath): ?string
    {
        $basePath = preg_replace('/\.(png|jpe?g)$/i', '', $basePath);

        foreach (['png', 'jpg', 'jpeg'] as $ext) {
            $path = public_path("{$basePath}.{$ext}");
            if (is_file($path)) {
                $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
            }
        }

        return null;
    }

    private function decorateItem(array $row, int $tahunBonus): array
    {
        $skema = $row['skema_bonus'];
        $labels = [
            'standar' => 'Standar (Prorata)',
            '2x' => '2x Basic Salary',
            '4x' => '4x Basic Salary',
            'custom' => 'Custom (Nominal Khusus)',
        ];
        $pengali = ['standar' => 1, '2x' => 2, '4x' => 4][$skema] ?? null;
        $basicFmt = 'Rp ' . $this->rp((float) $row['basic_salary']);

        if ($skema === 'custom' || $pengali === null) {
            $rumus = 'Nominal ditetapkan secara khusus';
        } else {
            // urutan sama persis dengan calculateBonusNominal(): kali dulu, baru bagi 12
            $rumus = ($pengali > 1 ? "{$pengali} × " : '')
                . "({$basicFmt} × {$row['bulan_kerja']} bulan ÷ 12)";
        }

        $bulanMulai = 'Januari';
        if (empty($row['is_direksi']) && !empty($row['tanggal_bergabung_raw'])) {
            $join = Carbon::parse($row['tanggal_bergabung_raw']);
            if ($join->year === $tahunBonus) {
                $bulanMulai = $join->translatedFormat('F');
            }
        }

        return array_merge($row, [
            'skema_label'  => $labels[$skema] ?? strtoupper($skema),
            'rumus'        => $rumus,
            'periode_teks' => "{$bulanMulai} - Desember {$tahunBonus}",
            'basic_fmt'    => $this->rp((float) $row['basic_salary']),
            'nominal_fmt'  => $this->rp((float) $row['nominal_bonus']),
            'terbilang'    => $this->terbilangRupiah((float) $row['nominal_bonus']),
        ]);
    }

    private function terbilangRupiah(float $angka): string
    {
        $angka = round(abs($angka), 2);
        $rupiah = (int) floor($angka);
        $sen = $this->tampilDesimal ? (int) round(($angka - $rupiah) * 100) : 0;

        $teks = $rupiah === 0 ? 'Nol' : ucfirst(trim($this->terbilang($rupiah)));
        $teks .= ' rupiah';

        if ($sen > 0) {
            $teks .= ' ' . trim($this->terbilang($sen)) . ' sen';
        }

        return $teks;
    }

    private function terbilang(int $angka): string
    {
        $huruf = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($angka < 12) {
            return $huruf[$angka];
        }
        if ($angka < 20) {
            return $this->terbilang($angka - 10) . ' belas';
        }
        if ($angka < 100) {
            return $this->terbilang(intdiv($angka, 10)) . ' puluh' . ($angka % 10 ? ' ' . $this->terbilang($angka % 10) : '');
        }
        if ($angka < 200) {
            return 'seratus' . ($angka - 100 ? ' ' . $this->terbilang($angka - 100) : '');
        }
        if ($angka < 1000) {
            return $this->terbilang(intdiv($angka, 100)) . ' ratus' . ($angka % 100 ? ' ' . $this->terbilang($angka % 100) : '');
        }
        if ($angka < 2000) {
            return 'seribu' . ($angka - 1000 ? ' ' . $this->terbilang($angka - 1000) : '');
        }
        if ($angka < 1000000) {
            return $this->terbilang(intdiv($angka, 1000)) . ' ribu' . ($angka % 1000 ? ' ' . $this->terbilang($angka % 1000) : '');
        }
        if ($angka < 1000000000) {
            return $this->terbilang(intdiv($angka, 1000000)) . ' juta' . ($angka % 1000000 ? ' ' . $this->terbilang($angka % 1000000) : '');
        }
        if ($angka < 1000000000000) {
            return $this->terbilang(intdiv($angka, 1000000000)) . ' miliar' . ($angka % 1000000000 ? ' ' . $this->terbilang($angka % 1000000000) : '');
        }

        return $this->terbilang(intdiv($angka, 1000000000000)) . ' triliun' . ($angka % 1000000000000 ? ' ' . $this->terbilang($angka % 1000000000000) : '');
    }

    private function baseEmployeeQuery()
    {
        return karyawan::query()
            ->whereNotNull('nip')
            ->where('nip', '!=', '')
            ->where('status_aktif', '1')
            ->whereRaw("LOWER(TRIM(COALESCE(jabatan, ''))) <> ?", ['outsource'])
            ->whereRaw("LOWER(TRIM(COALESCE(jabatan, ''))) <> ?", ['pilih jabatan'])
            ->where(function ($q) {
                $q->whereNull('kode_karyawan')
                  ->orWhere('kode_karyawan', 'NOT LIKE', 'OL%');
            })
            ->where(function ($q) {
                $q->whereNull('divisi')
                  ->orWhere('divisi', '!=', 'Pilih Divisi');
            });
    }

    private function generateBonusData(int $tahun, string $search = '', ?string $divisi = null, ?string $statusFilter = null, ?string $skemaFilter = null): array
    {
        $employees = $this->baseEmployeeQuery()->orderBy('divisi')->orderBy('nama_lengkap')->get();

        $savedRecords = BonusTahunan::where('tahun', $tahun)
            ->where('bulan', 12)
            ->get()
            ->keyBy('karyawan_id');

        $searchLower = mb_strtolower($search);
        $items = collect();

        foreach ($employees as $emp) {
            $masa = $this->hitungMasaKerja($emp, $tahun);
            $saved = $savedRecords->get($emp->id);
            $edited = $saved && $saved->is_edited;

            $statusStr = ($edited && !empty($saved->status_karyawan))
                ? $saved->status_karyawan
                : $this->determineStatusKaryawan($emp, $masa['cutoff']);

            $nama = ($edited && !empty($saved->nama_lengkap)) ? $saved->nama_lengkap : ($emp->nama_lengkap ?? '-');
            $nip = ($edited && !empty($saved->nip)) ? $saved->nip : ($emp->nip ?? '-');
            $divisiItem = ($edited && !empty($saved->divisi)) ? $saved->divisi : ($emp->divisi ?? '-');
            $jabatan = ($edited && !empty($saved->jabatan)) ? $saved->jabatan : ($emp->jabatan ?? '-');
            $rekening = $edited ? ($saved->rekening_maybank ?: '-') : ($emp->rekening_maybank ?: '-');

            if ($edited) {
                $bulanKerja = (int) $saved->masa_kerja_bulan;
                $berhak = $bulanKerja > 0;
                $joinDate = $saved->tanggal_bergabung ? Carbon::parse($saved->tanggal_bergabung) : null;
                $teks = $berhak ? ($saved->masa_kerja_teks ?: $this->teksBulan($bulanKerja)) : '-';
                $basicSalary = (float) $saved->basic_salary;
                $keterangan = 'Data diedit manual';
            } else {
                $bulanKerja = $masa['bulan_kerja'];
                $berhak = $masa['berhak'];
                $joinDate = $masa['join_date'];
                $teks = $masa['teks'];
                $keterangan = $masa['keterangan'];
                $basicSalary = ($saved && (float) $saved->basic_salary > 0)
                    ? (float) $saved->basic_salary
                    : $this->getBasicSalaryForEmployee($emp, $tahun);
            }

            $excluded = $saved && (bool) $saved->is_excluded;
            $berhakAsli = $berhak;

            if ($excluded) {
                $berhak = false;
                $keterangan = 'Dikecualikan dari perhitungan bonus';
            }

            $catatan = null;

            if (!$berhak) {
                $skema = 'standar';
                $multiplier = 0;
                $nominal = 0;
            } elseif ($saved) {
                $skema = $saved->skema_bonus;
                $catatan = $saved->catatan;

                if ($skema === 'custom') {
                    $nominal = (float) $saved->nominal_bonus;
                    $multiplier = (float) $saved->multiplier;
                } else {
                    $calc = $this->calculateBonusNominal($bulanKerja, $skema, $basicSalary);
                    $multiplier = $calc['multiplier'];
                    $nominal = $calc['nominal'];
                }
            } else {
                $skema = 'standar';
                $calc = $this->calculateBonusNominal($bulanKerja, $skema, $basicSalary);
                $multiplier = $calc['multiplier'];
                $nominal = $calc['nominal'];
            }

            if ($statusFilter && $statusFilter !== 'all' && $statusStr !== $statusFilter) {
                continue;
            }

            if ($divisi && $divisi !== 'all' && $divisi !== 'Pilih Divisi' && $divisiItem !== $divisi) {
                continue;
            }

            if ($skemaFilter && $skemaFilter !== 'all' && $skema !== $skemaFilter) {
                continue;
            }

            if ($searchLower !== '') {
                $hay = mb_strtolower(implode(' | ', [$nama, $nip, $jabatan, $divisiItem, $rekening]));
                if (!str_contains($hay, $searchLower)) {
                    continue;
                }
            }

            $items->push([
                'id' => $saved ? $saved->id : null,
                'karyawan_id' => $emp->id,
                'nip' => $nip,
                'nama_lengkap' => $nama,
                'divisi' => $divisiItem,
                'jabatan' => $jabatan,
                'basic_salary' => $basicSalary,
                'rekening_maybank' => $rekening,
                'status_karyawan' => $statusStr,
                'tanggal_bergabung' => $joinDate ? $joinDate->translatedFormat('d M Y') : '-',
                'tanggal_bergabung_raw' => $joinDate?->toDateString(),
                'masa_kerja' => $teks,
                'masa_kerja_bulan' => $bulanKerja,
                'bulan_kerja' => $bulanKerja,
                'skema_bonus' => $skema,
                'multiplier' => $multiplier,
                'nominal_bonus' => $nominal,
                'catatan' => $catatan,
                'is_saved' => (bool) $saved,
                'is_edited' => (bool) $edited,
                'is_direksi' => strcasecmp(trim((string) $divisiItem), 'Direksi') === 0,
                'berhak' => $berhak,
                'keterangan' => $keterangan,
                'is_excluded' => $excluded,
                'berhak_asli' => $berhakAsli,
            ]);
        }

        $eligible = $items->where('berhak', true);

        $summary = [
            'total_karyawan' => $eligible->count(),
            'total_tidak_berhak' => $items->where('berhak', false)->count(),
            'total_basic_salary' => round($eligible->sum('basic_salary'), 2),
            'total_nominal_bonus' => round($eligible->sum('nominal_bonus'), 2),
            'count_standar' => $eligible->where('skema_bonus', 'standar')->count(),
            'count_2x' => $eligible->where('skema_bonus', '2x')->count(),
            'count_4x' => $eligible->where('skema_bonus', '4x')->count(),
            'count_custom' => $eligible->where('skema_bonus', 'custom')->count(),
            'total_tidak_berhak' => $items->where('berhak', false)->where('is_excluded', false)->count(),
            'total_dikecualikan' => $items->where('is_excluded', true)->count(),
        ];

        return [
            'items' => $items->values(),
            'summary' => $summary,
        ];
    }

    private function hitungMasaKerja($emp, int $tahun): array
    {
        $tahunBonus = $tahun - 1;
        $cutoff = Carbon::create($tahunBonus, 12, 31)->endOfDay();
        $joinDate = $this->determineJoinDate($emp);
        $isDireksi = $this->isDireksi($emp);

        $bulanKerja = $this->calculateBulanKerjaTahunBonus($joinDate, $tahunBonus, $isDireksi);
        $berhak = $bulanKerja > 0;

        if ($isDireksi) {
            $teks = '12 Bulan';
            $keterangan = 'Direksi - masa kerja default 12 bulan';
        } elseif (!$berhak) {
            $teks = '-';
            $keterangan = "Masuk setelah {$tahunBonus} - belum berhak bonus";
        } else {
            $totalBulan = ($joinDate && $joinDate->lte($cutoff)) ? (int) $joinDate->diffInMonths($cutoff) : 0;
            $teks = $this->formatMasaKerja($totalBulan);
            $keterangan = $joinDate && $joinDate->year === $tahunBonus
                ? "Dihitung {$bulanKerja} bulan (awal kerja s/d Des {$tahunBonus})"
                : "Full 12 bulan tahun {$tahunBonus}";
        }

        return [
            'join_date' => $joinDate,
            'cutoff' => $cutoff,
            'bulan_kerja' => $bulanKerja,
            'teks' => $teks,
            'berhak' => $berhak,
            'is_direksi' => $isDireksi,
            'keterangan' => $keterangan,
        ];
    }

    private function isDireksi($emp): bool
    {
        return strcasecmp(trim((string) ($emp->divisi ?? '')), 'Direksi') === 0;
    }

    private function calculateBulanKerjaTahunBonus(?Carbon $joinDate, int $tahunBonus, bool $isDireksi = false): int
    {
        if ($isDireksi) {
            return 12;
        }

        if (!$joinDate) {
            return 0;
        }

        $joinYear = $joinDate->year;

        if ($joinYear < $tahunBonus) {
            return 12;
        }

        if ($joinYear === $tahunBonus) {
            return max(0, min(12, 12 - $joinDate->month + 1));
        }

        return 0;
    }

    private function calculateBonusNominal(int $bulanKerja, string $skema, float $basicSalary, float $customNominal = 0): array
    {
        if ($skema === 'custom') {
            return [
                'multiplier' => $basicSalary > 0 ? round($customNominal / $basicSalary, 4) : 1.0,
                'nominal'    => $customNominal,
            ];
        }

        $pengali = ['standar' => 1, '2x' => 2, '4x' => 4][$skema] ?? 1;

        // kali dulu, baru bagi 12. Presisi mengikuti kolom DB (2 desimal), bukan ke rupiah.
        $nominal = round(($basicSalary * $bulanKerja * $pengali) / 12, 2);

        return [
            'multiplier' => round($pengali * $bulanKerja / 12, 4),
            'nominal'    => $nominal,
        ];
    }

    private function determineJoinDate($emp): ?Carbon
    {
        $raw = $emp->awal_probation ?? $emp->awal_kontrak ?? $emp->awal_tetap ?? $emp->created_at;
        return $raw ? Carbon::parse($raw)->startOfDay() : null;
    }

    private function formatMasaKerja(int $totalBulan): string
    {
        if ($totalBulan <= 0) {
            return '< 1 Bln';
        }
        $thn = (int) floor($totalBulan / 12);
        $bln = $totalBulan % 12;

        if ($thn > 0 && $bln > 0) {
            return "{$thn} Thn {$bln} Bln";
        } elseif ($thn > 0) {
            return "{$thn} Tahun";
        }

        return "{$bln} Bulan";
    }

    private function teksBulan(int $bulan): string
    {
        return $bulan >= 12 ? '12 Bulan' : "{$bulan} Bulan";
    }

    private function determineStatusKaryawan($emp, Carbon $cutoff): string
    {
        if (!empty($emp->awal_tetap) && Carbon::parse($emp->awal_tetap)->lte(now())) {
            return 'Karyawan Tetap';
        }

        if (!empty($emp->awal_kontrak) && Carbon::parse($emp->awal_kontrak)->lte(now())) {
            return 'Karyawan Kontrak';
        }

        if (!empty($emp->awal_probation) && Carbon::parse($emp->awal_probation)->lte(now())) {
            return 'Karyawan Probation';
        }

        return 'Karyawan Tetap';
    }

    private function getBasicSalaryForEmployee($emp, int $tahun): float
    {
        $log = LogGaji::where('id_karyawan', $emp->id)
            ->where('tahun', '<=', $tahun)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->first();

        if ($log && ((float) ($log->gaji ?? 0) > 0)) {
            return (float) ($log->gaji ?? 0);
        }

        return (float) ($emp->gaji ?? 0);
    }

    private function potong(float $angka): float
    {
        $angka = round($angka, 2);
        return $angka >= 0 ? floor($angka) : ceil($angka);
    }

    private function rp(float $angka): string
    {
        if ($this->tampilDesimal) {
            return number_format(round($angka, 2), 2, ',', '.');
        }

        return number_format($this->potong($angka), 0, ',', '.');
    }
}