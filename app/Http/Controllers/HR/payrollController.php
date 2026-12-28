<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\karyawan;
use App\Models\LogGaji;
use App\Models\TunjanganKaryawan;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

/**
 * Dashboard Payroll & Tunjangan (HR.payroll.index + export Excel/PDF).
 */
class PayrollController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:View HR|Managament Gaji');
    }

    public function index()
    {
        return view('HR.payroll.index');
    }

    public function getPayrollDashboard(Request $request)
    {
        try {
            $bulan = (int) $request->input('month', now()->month);
            $tahun = (int) $request->input('year', now()->year);
            $search = $request->input('search', '');
            $page = max(1, (int) $request->input('page', 1));
            $perPage = 15;

            $payrollData = $this->getPayrollData($bulan, $tahun, $search);
            $payrollList = $payrollData['payrollList'];
            $totalEligible = count($payrollData['eligibleIds']);
            $totalRecords = $payrollList->count();
            $paginated = $payrollList->forPage($page, $perPage);
            $lastPage = (int) ceil($totalRecords / $perPage);

            $salaryRanges = $this->calculateSalaryRanges($payrollList);
            $allowanceByDivisi = $this->calculateAllowanceByDivisi($payrollList);
            $monthlyTrend = $this->calculateMonthlyTrend($tahun);
            $topDeductions = $this->calculateTopDeductions($payrollList, $bulan, $tahun);

            $totalBasicSalary = $payrollList->sum('basic_salary');

            $summary = [
                'total_karyawan' => $totalEligible,
                'sudah_dihitung' => $payrollList->where('status', 'Sudah Dihitung')->count(),
                'belum_dihitung' => $payrollList->where('status', 'Belum Dihitung')->count(),
                'total_gaji_pokok' => $payrollList->sum('basic_salary'),
                'total_salary' => $payrollList->sum('basic_salary'),
                'total_tunjangan' => $payrollList->sum('tunjangan_bersih'),
                'total_potongan' => $payrollList->sum('total_potongan'),
                'total_potongan_bpjs_tk' => $payrollList->sum('potongan_bpjs_tk'),
                'total_potongan_bpjs_kes' => $payrollList->sum('potongan_bpjs_kes'),
                'total_potongan_pph21' => $payrollList->sum('potongan_pph21'),
                'total_basic_salary' => $totalBasicSalary,
                'new_hire_count' => $payrollList->where('status', 'New Hire')->count(),
                'active_count' => $payrollList->where('status', 'Active')->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $paginated->values(),
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $totalRecords,
                    'last_page' => $lastPage,
                ],
                'summary' => $summary,
                'charts' => [
                    'salary_ranges' => $salaryRanges,
                    'allowance_by_divisi' => $allowanceByDivisi,
                    'monthly_trend' => $monthlyTrend,
                    'top_deductions' => $topDeductions,
                ],
                'period' => [
                    'month' => $bulan,
                    'year' => $tahun,
                    'display' => Carbon::createFromDate($tahun, $bulan, 1)->format('F Y'),
                ],
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Payroll getData error', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data payroll. Silakan coba lagi.',
            ], 500);
        }
    }

    public function exportPayrollExcel(Request $request)
    {
        $bulan = (int) $request->input('month', now()->month);
        $tahun = (int) $request->input('year', now()->year);
        $search = $request->input('search', '');

        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $payrollData = $this->getPayrollData($bulan, $tahun, $search);
        $payrollList = $payrollData['payrollList'];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payroll');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 12],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E79'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
        ];

        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ];

        $currencyStyle = [
            'numberFormat' => ['formatCode' => '#,##0'],
        ];

        $totalStyle = [
            'font' => ['bold' => true, 'size' => 11],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E7E6E6'],
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]],
        ];

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'LAPORAN PAYROLL');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $bulanNama = Carbon::createFromDate($tahun, $bulan, 1)->format('F');
        $sheet->mergeCells('A2:K2');
        $sheet->setCellValue('A2', "Periode: {$bulanNama} {$tahun}");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2')->getFont()->setItalic(true);
        $sheet->getRowDimension(2)->setRowHeight(20);

        $headers = ['No', 'Nama', 'Kode', 'Divisi', 'Jabatan', 'Gaji + Tunj. Jabatan', 'Total Tunjangan', 'Tunjangan Bersih', 'Total Potongan', 'Gaji Bersih', 'Status'];
        $sheet->fromArray($headers, null, 'A3');
        $sheet->getStyle('A3:K3')->applyFromArray($headerStyle);
        $sheet->getRowDimension(3)->setRowHeight(25);

        $rowNum = 4;
        $i = 1;
        $totals = [
            'basic_salary' => 0,
            'total_tunjangan' => 0,
            'tunjangan_bersih' => 0,
            'total_potongan' => 0,
            'gaji_bersih' => 0,
        ];

        foreach ($payrollList as $row) {
            $sheet->setCellValue("A{$rowNum}", $i++);
            $sheet->setCellValue("B{$rowNum}", $row['nama']);
            $sheet->setCellValue("C{$rowNum}", $row['kode']);
            $sheet->setCellValue("D{$rowNum}", $row['divisi']);
            $sheet->setCellValue("E{$rowNum}", $row['jabatan']);
            $sheet->setCellValue("F{$rowNum}", $row['basic_salary']);
            $sheet->setCellValue("G{$rowNum}", $row['total_tunjangan']);
            $sheet->setCellValue("H{$rowNum}", $row['tunjangan_bersih']);
            $sheet->setCellValue("I{$rowNum}", $row['total_potongan']);
            $sheet->setCellValue("J{$rowNum}", $row['gaji_bersih']);
            $sheet->setCellValue("K{$rowNum}", $row['status']);

            $totals['basic_salary'] += (float) $row['basic_salary'];
            $totals['total_tunjangan'] += (float) $row['total_tunjangan'];
            $totals['tunjangan_bersih'] += (float) $row['tunjangan_bersih'];
            $totals['total_potongan'] += (float) $row['total_potongan'];
            $totals['gaji_bersih'] += (float) $row['gaji_bersih'];

            $rowNum++;
        }

        $lastRow = $rowNum - 1;
        if ($lastRow >= 4) {
            $sheet->getStyle("A4:K{$lastRow}")->applyFromArray($dataStyle);
            $sheet->getStyle("F4:J{$lastRow}")->applyFromArray($currencyStyle);
            foreach (range('A', 'K') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $totalRow = $rowNum;
        $sheet->mergeCells("A{$totalRow}:E{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL');
        $sheet->setCellValue("F{$totalRow}", $totals['basic_salary']);
        $sheet->setCellValue("G{$totalRow}", $totals['total_tunjangan']);
        $sheet->setCellValue("H{$totalRow}", $totals['tunjangan_bersih']);
        $sheet->setCellValue("I{$totalRow}", $totals['total_potongan']);
        $sheet->setCellValue("J{$totalRow}", $totals['gaji_bersih']);
        $sheet->getStyle("A{$totalRow}:K{$totalRow}")->applyFromArray($totalStyle);
        $sheet->getStyle("F{$totalRow}:J{$totalRow}")->applyFromArray($currencyStyle);
        $sheet->getStyle("A{$totalRow}:E{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $summaryRow = $totalRow + 2;
        $sheet->mergeCells("A{$summaryRow}:C{$summaryRow}");
        $sheet->setCellValue("A{$summaryRow}", 'Ringkasan:');
        $sheet->getStyle("A{$summaryRow}")->getFont()->setBold(true);

        $summaryRow++;
        $sheet->setCellValue("A{$summaryRow}", 'Total Karyawan:');
        $sheet->setCellValue("B{$summaryRow}", count($payrollList));

        $summaryRow++;
        $sheet->setCellValue("A{$summaryRow}", 'Total Gaji Bersih:');
        $sheet->setCellValue("B{$summaryRow}", $totals['gaji_bersih']);
        $sheet->getStyle("B{$summaryRow}")->applyFromArray($currencyStyle);
        $sheet->getStyle("A{$summaryRow}:B{$summaryRow}")->applyFromArray($dataStyle);

        $filename = "Payroll_{$bulan}_{$tahun}.xlsx";
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');

        $writer->save('php://output');
        exit();
    }

    public function exportPayrollPdf(Request $request)
    {
        $bulan = (int) $request->input('month', now()->month);
        $tahun = (int) $request->input('year', now()->year);
        $search = $request->input('search', '');

        $payrollData = $this->getPayrollData($bulan, $tahun, $search);
        $payrollList = $payrollData['payrollList'];
        $totalEligible = count($payrollData['eligibleIds']);

        $summary = [
            'total_karyawan' => $totalEligible,
            'sudah_dihitung' => $payrollList->where('status', 'Sudah Dihitung')->count(),
            'belum_dihitung' => $payrollList->where('status', 'Belum Dihitung')->count(),
            'total_gaji_pokok' => $payrollList->sum('basic_salary'),
            'total_tunjangan' => $payrollList->sum('tunjangan_bersih'),
            'total_tunjangan_kotor' => $payrollList->sum('total_tunjangan'),
            'total_potongan' => $payrollList->sum('total_potongan'),
            'total_potongan_bpjs_tk' => $payrollList->sum('potongan_bpjs_tk'),
            'total_potongan_bpjs_kes' => $payrollList->sum('potongan_bpjs_kes'),
            'total_potongan_pph21' => $payrollList->sum('potongan_pph21'),
            'total_basic_salary' => $payrollList->sum('basic_salary'),
            'total_gaji_bersih' => $payrollList->sum('gaji_bersih'),
            'new_hire_count' => $payrollList->where('status', 'New Hire')->count(),
            'active_count' => $payrollList->where('status', 'Active')->count(),
        ];

        $salaryRanges = $this->calculateSalaryRanges($payrollList);
        $allowanceByDivisi = $this->calculateAllowanceByDivisi($payrollList);
        $monthlyTrend = $this->calculateMonthlyTrend($tahun);
        $topDeductions = $this->calculateTopDeductions($payrollList, $bulan, $tahun);

        $charts = [
            'salary_ranges' => $salaryRanges,
            'allowance_by_divisi' => $allowanceByDivisi,
            'monthly_trend' => $monthlyTrend,
            'top_deductions' => $topDeductions,
        ];

        $periodDisplay = Carbon::createFromDate($tahun, $bulan, 1)->format('F Y');

        $pdf = Pdf::loadView('office.HR.exports.payroll_pdf', [
            'data' => $payrollList->values(),
            'summary' => $summary,
            'charts' => $charts,
            'period' => $periodDisplay,
            'generated_at' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("laporan_payroll_{$bulan}_{$tahun}.pdf");
    }

    private function terapkanStatusAktif($query, $periodStart, $periodEnd)
    {
        return $query->where(function ($w) use ($periodStart, $periodEnd) {
            $w->where('status_aktif', '1')
                ->orWhereBetween('resigned_at', [$periodStart, $periodEnd]);
        });
    }

    private function getPayrollData($bulan, $tahun, $search = '')
    {
        $periodStart = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $periodEnd = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth();

        $karyawanIdsFromTunjangan = TunjanganKaryawan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->pluck('id_karyawan')
            ->unique()
            ->toArray();

        $baseQuery = $this->baseKaryawanQuery();
        $this->terapkanStatusAktif($baseQuery, $periodStart, $periodEnd);

        if (!empty($search)) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('kode_karyawan', 'like', "%{$search}%")
                    ->orWhere('divisi', 'like', "%{$search}%")
                    ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        $allKaryawan = $baseQuery->get();

        $eligibleByDate = $allKaryawan->filter(function ($emp) use ($periodStart, $periodEnd) {
            return $this->isEmployeeEligibleForPeriod($emp, $periodStart, $periodEnd);
        });

        $eligibleIdsByDate = $eligibleByDate->pluck('id')->toArray();

        $finalIds = array_unique(array_merge($karyawanIdsFromTunjangan, $eligibleIdsByDate));

        $finalQuery = karyawan::whereIn('id', $finalIds);
        $this->terapkanStatusAktif($finalQuery, $periodStart, $periodEnd);
        $finalKaryawan = $finalQuery->get();

        if (!empty($search)) {
            $finalKaryawan = $finalKaryawan->filter(function ($emp) use ($search) {
                return str_contains(strtolower($emp->nama_lengkap), strtolower($search))
                    || str_contains(strtolower($emp->kode_karyawan ?? ''), strtolower($search))
                    || str_contains(strtolower($emp->divisi ?? ''), strtolower($search))
                    || str_contains(strtolower($emp->jabatan ?? ''), strtolower($search));
            })->values();
        }

        $eligibleIds = $finalKaryawan->pluck('id')->toArray();

        $tunjanganData = TunjanganKaryawan::with('jenistunjangan:id,nama_tunjangan,tipe')
            ->whereIn('id_karyawan', $eligibleIds)
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->get()
            ->groupBy('id_karyawan');

        $payrollList = $finalKaryawan->map(function ($emp) use ($tunjanganData, $periodStart, $periodEnd) {
            $gajiPokok = (float) ($emp->gaji ?? 0);
            $tunjanganJabatan = (float) ($emp->tunjangan_jabatan ?? 0);

            $items = $tunjanganData->get($emp->id, collect());
            $itemsPotongan = $items->filter(fn($i) => $this->isPotonganItem($i));
            $itemsTunjangan = $items->reject(fn($i) => $this->isPotonganItem($i));

            $totalTunjangan = (float) $itemsTunjangan->sum('total');
            $totalPotongan = abs((float) $itemsPotongan->sum('total'));

            $potonganBpjsTk = 0.0;
            $potonganBpjsKes = 0.0;
            $potonganPph21 = 0.0;

            foreach ($itemsPotongan as $item) {
                $kategori = $this->categorizePotongan(optional($item->jenistunjangan)->nama_tunjangan);
                $nilai = abs((float) $item->total);
                if ($kategori === 'bpjs_tk') {
                    $potonganBpjsTk += $nilai;
                } elseif ($kategori === 'bpjs_kes') {
                    $potonganBpjsKes += $nilai;
                } elseif ($kategori === 'pph21') {
                    $potonganPph21 += $nilai;
                }
            }

            $tunjanganBersih = $totalTunjangan - $totalPotongan;
            $basicSalary = $gajiPokok + $tunjanganJabatan;
            $gajiBersih = $basicSalary + $totalTunjangan - $totalPotongan;
            $status = $this->determineEmployeeStatusForPeriod($emp, $periodStart, $periodEnd);

            return [
                'id' => $emp->id,
                'nama' => $emp->nama_lengkap,
                'kode' => $emp->kode_karyawan,
                'divisi' => $emp->divisi ?? '-',
                'jabatan' => $emp->jabatan ?? '-',
                'gaji_pokok' => $gajiPokok,
                'tunjangan_jabatan' => $tunjanganJabatan,
                'basic_salary' => $basicSalary,
                'total_tunjangan' => $totalTunjangan,
                'tunjangan_bersih' => $tunjanganBersih,
                'total_potongan' => $totalPotongan,
                'potongan_bpjs_tk' => $potonganBpjsTk,
                'potongan_bpjs_kes' => $potonganBpjsKes,
                'potongan_pph21' => $potonganPph21,
                'gaji_bersih' => $gajiBersih,
                'status' => $status,
                'details' => $items->map(fn($i) => [
                    'nama' => optional($i->jenistunjangan)->nama_tunjangan,
                    'tipe' => $this->isPotonganItem($i) ? 'Potongan' : 'Tunjangan',
                    'keterangan' => $i->keterangan,
                    'nilai' => $this->isPotonganItem($i) ? -abs((float) $i->total) : (float) $i->total,
                ])->values(),
            ];
        });

        return [
            'payrollList' => $payrollList,
            'eligibleIds' => $eligibleIds,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
        ];
    }

    private function baseKaryawanQuery()
    {
        return karyawan::query()
            ->where('status_aktif', '1')
            ->where(function ($q) {
                $q->whereNull('kode_karyawan')
                    ->orWhere('kode_karyawan', 'not like', '%OL%');
            });
    }

    private function isPotonganItem($item): bool
    {
        $ket = strtolower(trim((string) $item->keterangan));
        $tipe = strtolower(trim((string) optional($item->jenistunjangan)->tipe));
        return $ket === 'potongan' || $tipe === 'potongan' || (float) $item->total < 0;
    }

    private function getSalaryComponentsFromLogs($employeeLogs, $targetBulan, $targetTahun)
    {
        if ($employeeLogs->isEmpty()) {
            return ['gaji' => 0.0, 'tunjangan_jabatan' => 0.0];
        }

        $targetKey = ($targetTahun * 12) + $targetBulan;

        $pastOrCurrentLogs = $employeeLogs->filter(function ($log) use ($targetKey) {
            return (($log->tahun * 12) + $log->bulan) <= $targetKey;
        });

        if ($pastOrCurrentLogs->isNotEmpty()) {
            $selectedLog = $pastOrCurrentLogs->sortByDesc(function ($log) {
                return ($log->tahun * 12) + $log->bulan;
            })->first();
        } else {
            $selectedLog = $employeeLogs->sortBy(function ($log) {
                return ($log->tahun * 12) + $log->bulan;
            })->first();
        }

        return [
            'gaji' => (float) ($selectedLog->gaji ?? 0),
            'tunjangan_jabatan' => (float) ($selectedLog->tunjangan_jabatan ?? 0),
        ];
    }

    private function getGajiPokokFromLogs($employeeLogs, $targetBulan, $targetTahun)
    {
        $c = $this->getSalaryComponentsFromLogs($employeeLogs, $targetBulan, $targetTahun);
        return $c['gaji'] + $c['tunjangan_jabatan'];
    }

    private function categorizePotongan(?string $nama): string
    {
        $n = strtolower(trim($nama ?? ''));
        if ($n === '') {
            return 'lainnya';
        }

        if (str_contains($n, 'kesehatan') || str_contains($n, 'bpjs kes') || str_contains($n, 'bpjskes')) {
            return 'bpjs_kes';
        }

        if (
            str_contains($n, 'tenaga kerja') ||
            str_contains($n, 'bpjs tk') ||
            str_contains($n, 'bpjstk') ||
            str_contains($n, 'jht') ||
            str_contains($n, 'jkk') ||
            str_contains($n, 'jkm')
        ) {
            return 'bpjs_tk';
        }

        if (str_contains($n, 'pph') || str_contains($n, 'pajak')) {
            return 'pph21';
        }

        return 'lainnya';
    }

    private function isEmployeeEligibleForPeriod($emp, $periodStart, $periodEnd)
    {
        if (str_starts_with($emp->kode_karyawan ?? '', 'OL') ||
            in_array($emp->jabatan, ['Outsource', 'Pilih Jabatan'])) {
            return false;
        }

        $startDateRaw = $emp->awal_probation ?? $emp->awal_kontrak;
        if ($startDateRaw) {
            $startDate = Carbon::parse($startDateRaw)->startOfDay();
            if ($startDate->gt($periodEnd)) {
                return false;
            }
        }

        if (!empty($emp->resigned_at)) {
            $resignedAt = Carbon::parse($emp->resigned_at)->startOfDay();
            if ($resignedAt->lt($periodStart)) {
                return false;
            }
        }

        return true;
    }

    private function determineEmployeeStatusForPeriod($emp, $periodStart, $periodEnd)
    {
        $resignedAt = !empty($emp->resigned_at) ? Carbon::parse($emp->resigned_at) : null;
        $startDateRaw = $emp->awal_probation ?? $emp->awal_kontrak;
        $startDate = $startDateRaw ? Carbon::parse($startDateRaw) : null;

        if ($resignedAt && $resignedAt->between($periodStart, $periodEnd)) {
            return 'Resign';
        }

        if ($startDate && $startDate->between($periodStart, $periodEnd)) {
            return 'New Hire';
        }

        return 'Active';
    }

    private function calculateSalaryRanges($payrollList)
    {
        $ranges = [
            '< 5 Juta' => ['min' => 0, 'max' => 4999999, 'count' => 0, 'total' => 0],
            '5-10 Juta' => ['min' => 5000000, 'max' => 9999999, 'count' => 0, 'total' => 0],
            '10-20 Juta' => ['min' => 10000000, 'max' => 19999999, 'count' => 0, 'total' => 0],
            '20-50 Juta' => ['min' => 20000000, 'max' => 49999999, 'count' => 0, 'total' => 0],
            '> 50 Juta' => ['min' => 50000000, 'max' => PHP_INT_MAX, 'count' => 0, 'total' => 0],
        ];

        foreach ($payrollList as $emp) {
            $gaji = $emp['gaji_bersih'];
            foreach ($ranges as $label => $range) {
                if ($gaji >= $range['min'] && $gaji <= $range['max']) {
                    $ranges[$label]['count']++;
                    $ranges[$label]['total'] += $gaji;
                    break;
                }
            }
        }

        return [
            'labels' => array_keys($ranges),
            'counts' => array_values(array_map(fn($r) => $r['count'], $ranges)),
            'averages' => array_values(array_map(fn($r) => $r['count'] > 0 ? round($r['total'] / $r['count'], 0) : 0, $ranges)),
        ];
    }

    private function calculateAllowanceByDivisi($payrollList)
    {
        $divisi = [];

        foreach ($payrollList as $emp) {
            $d = $emp['divisi'];
            if (!isset($divisi[$d])) {
                $divisi[$d] = ['count' => 0, 'total_allowance' => 0, 'total_salary' => 0];
            }
            $divisi[$d]['count']++;
            $divisi[$d]['total_allowance'] += $emp['total_tunjangan'];
            $divisi[$d]['total_salary'] += $emp['gaji_bersih'] + $emp['total_potongan'];
        }

        $top = collect($divisi)->sortByDesc('total_allowance')->take(8);

        return [
            'labels' => $top->keys()->toArray(),
            'allowance' => $top->pluck('total_allowance')->values()->toArray(),
            'avg_salary' => $top->map(fn($v) => $v['count'] > 0 ? round($v['total_salary'] / $v['count'], 0) : 0)->values()->toArray(),
        ];
    }

    private function calculateMonthlyTrend($tahun)
    {
        $allKaryawan = $this->baseKaryawanQuery()->get();

        $eligibleIds = $allKaryawan->pluck('id')->toArray();
        $allLogGaji = LogGaji::whereIn('id_karyawan', $eligibleIds)->get()->groupBy('id_karyawan');

        $trend = [];
        for ($m = 1; $m <= 12; $m++) {
            $periodStart = Carbon::createFromDate($tahun, $m, 1)->startOfMonth();
            $periodEnd = Carbon::createFromDate($tahun, $m, 1)->endOfMonth();

            $monthlyEligible = $allKaryawan->filter(function ($emp) use ($periodStart, $periodEnd) {
                return $this->isEmployeeEligibleForPeriod($emp, $periodStart, $periodEnd);
            });

            $newHires = 0;
            $actives = 0;
            $resigns = 0;
            $totalGaji = 0;

            foreach ($monthlyEligible as $emp) {
                $status = $this->determineEmployeeStatusForPeriod($emp, $periodStart, $periodEnd);
                if ($status === 'New Hire') {
                    $newHires++;
                } elseif ($status === 'Resign') {
                    $resigns++;
                } else {
                    $actives++;
                }

                $employeeLogs = $allLogGaji->get($emp->id, collect());
                $totalGaji += $this->getGajiPokokFromLogs($employeeLogs, $m, $tahun);
            }

            $trend[] = [
                'month' => Carbon::createFromDate($tahun, $m, 1)->format('M'),
                'new_hires' => $newHires,
                'actives' => $actives,
                'resigns' => $resigns,
                'total_gaji' => $totalGaji,
            ];
        }

        return $trend;
    }

    private function calculateTopDeductions($payrollList, $bulan, $tahun)
    {
        $deductions = TunjanganKaryawan::with('jenistunjangan:id,nama_tunjangan,tipe')
            ->whereIn('id_karyawan', array_column($payrollList->toArray(), 'id'))
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->whereHas('jenistunjangan', function ($q) {
                $q->where('tipe', 'Potongan');
            })
            ->get()
            ->groupBy(function ($item) {
                return optional($item->jenistunjangan)->nama_tunjangan ?? 'Lainnya';
            })
            ->map(function ($items, $nama) {
                return [
                    'nama' => $nama,
                    'total_nilai' => abs($items->sum('total')),
                    'total_karyawan' => $items->count(),
                    'rata_rata' => round(abs($items->sum('total')) / $items->count(), 0),
                ];
            })
            ->sortByDesc('total_nilai')
            ->take(8)
            ->values();

        return [
            'labels' => $deductions->pluck('nama')->toArray(),
            'total_values' => $deductions->pluck('total_nilai')->toArray(),
            'employee_counts' => $deductions->pluck('total_karyawan')->toArray(),
            'averages' => $deductions->pluck('rata_rata')->toArray(),
        ];
    }
}