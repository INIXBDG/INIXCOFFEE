<?php

namespace App\Http\Controllers\HR;

use App\Exports\FeedbackInstrukturExport;
use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\Nilaifeedback;
use App\Models\RKM;
use App\Models\souvenir;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FeedbackInstukturController extends Controller
{
    public function index()
    {
        return view('HR.feedback_instruktur.index');
    }

    public function exportPdf(Request $request)
    {
        $report = $this->getExportReport($request);

        if ($request->input('report') === 'kelas') {
            return $this->exportKelasPdf($report);
        }

        if ($request->input('report') === 'kelas_instruktur') {
            return $this->exportKelasPeranPdf($report, $request->boolean('include_asisten'), $request->input('kode_karyawan'));
        }

        return Pdf::loadView('HR.feedback_instruktur.export_pdf', [
            'report' => $report,
            'months' => $this->getReportMonths($report),
            'periodLabel' => $this->getPeriodLabel($report['tahun'], $report['jenis_periode'], $report['periode']),
            'printedAt' => Carbon::now()->translatedFormat('l, d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->download('rekap-feedback-instruktur-' . $report['tahun'] . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $report = $this->getExportReport($request);

        if ($request->input('report') === 'kelas') {
            return $this->exportKelasExcel($report);
        }

        if ($request->input('report') === 'kelas_instruktur') {
            return $this->exportKelasPeranExcel($report, $request->boolean('include_asisten'), $request->input('kode_karyawan'));
        }

        $months = $this->getReportMonths($report);

        $rows = collect($report['per_instruktur'])
            ->filter(fn($item) => !empty($item['kode_karyawan']) && trim($item['kode_karyawan']) !== '-' && $item['total_feedback'] > 0 && $item['total_penilaian'] > 0)
            ->values()
            ->map(fn($item, $index) => [$index + 1, $item['kode_karyawan'], $item['nama'], ...array_map(fn($month) => $item['rata_rata_per_bulan'][$month] ?? '', $months), $item['rata_rata']])
            ->push(['', '', 'Grand Total', ...array_map(fn($month) => $report['average_feedback_per_bulan'][$month] ?? '', $months), $report['average_feedback']['instruktur'] ?? 0]);

        return Excel::download(new FeedbackInstrukturExport($rows->all(), array_map(fn($month) => Carbon::createFromDate($report['tahun'], $month, 1)->translatedFormat('F'), $months)), 'rekap-feedback-instruktur-' . $report['tahun'] . '.xlsx');
    }

    private function getExportReport(Request $request): array
    {
        $type = $request->input('type', 'year');
        $periodRules = $type === 'month' ? ['required', 'integer', 'between:1,12'] : ($type === 'quarter' ? ['required', 'integer', 'between:1,4'] : ['nullable']);

        $filters = $request->validate([
            'year' => ['required', 'integer', 'min:2023', 'max:' . date('Y')],
            'type' => ['required', 'in:year,month,quarter'],
            'period' => $periodRules,
            'report' => ['nullable', 'in:feedback,kelas,kelas_instruktur'],
            'include_asisten' => ['nullable', 'boolean'],
            'kode_karyawan' => ['nullable', 'string', 'max:50'],
        ]);

        $response = $this->getDataFeedbackInstruktur((int) $filters['year'], $filters['type'], $filters['period'] ?? null);

        if ($response->getStatusCode() !== 200) {
            abort(500, 'Gagal menyiapkan data export feedback instruktur.');
        }

        return $response->getData(true);
    }

    private function getPeriodLabel(int $year, string $type, ?int $period): string
    {
        if ($type === 'month') {
            return Carbon::createFromDate($year, $period, 1)->translatedFormat('F Y');
        }

        if ($type === 'quarter') {
            return 'Kuartal ' . $period . ' ' . $year;
        }

        return 'Januari - Desember ' . $year;
    }

    private function getReportMonths(array $report): array
    {
        if ($report['jenis_periode'] === 'month') {
            return [(int) $report['periode']];
        }

        if ($report['jenis_periode'] === 'quarter') {
            $firstMonth = ((int) $report['periode'] - 1) * 3 + 1;

            return range($firstMonth, $firstMonth + 2);
        }

        return range(1, 12);
    }

    private function getKelasExportRows(array $report, array $months): array
    {
        $rows = collect($report['per_kelas'])->map(fn($item) => [$item['kode_karyawan'], $item['nama'], ...array_map(fn($month) => $item['kelas_per_bulan'][$month] ?? '-', $months), $item['total_kelas'], (float) $item['persentase']])->all();

        $rows[] = ['', 'Grand Total', ...array_map(fn($month) => $report['total_kelas_per_bulan'][$month] ?? 0, $months), $report['total_kelas'] ?? 0, 100];

        return $rows;
    }

    private function getKelasPeranData(array $report, array $months, bool $includeAsisten, ?string $kode = null): ?array
    {
        $items = collect($report['per_kelas_peran'] ?? [])
            ->map(function ($item) use ($includeAsisten) {
                $totalUtama = (int) $item['total_utama'];
                $totalAsistenSaja = $includeAsisten ? (int) $item['total_asisten'] : 0;

                return [
                    'kode_karyawan' => $item['kode_karyawan'],
                    'nama' => $item['nama'],
                    'total_i1' => (int) ($item['total_i1'] ?? 0),
                    'total_i2' => (int) ($item['total_i2'] ?? 0),
                    'total_as' => (int) ($item['total_as'] ?? 0),
                    'total_asisten_saja' => $totalAsistenSaja,
                    'total' => $totalUtama + $totalAsistenSaja,
                    'utama_per_bulan' => $item['utama_per_bulan'] ?? [],
                    'asisten_per_bulan' => $includeAsisten ? $item['asisten_per_bulan'] ?? [] : [],
                    'i1_per_bulan' => $item['i1_per_bulan'] ?? [],
                    'i2_per_bulan' => $item['i2_per_bulan'] ?? [],
                    'as_per_bulan' => $item['as_per_bulan'] ?? [],
                ];
            })
            ->filter(fn($item) => $item['total'] > 0)
            ->values();

        $grand = (int) $items->sum('total');

        $selected = $kode !== null && $kode !== '' ? $items->firstWhere('kode_karyawan', $kode) : $items->first();

        if (!$selected) {
            return null;
        }

        $rows = [];

        foreach ($months as $month) {
            $rows[$month] = [
                'i1' => (int) ($selected['i1_per_bulan'][$month] ?? 0),
                'i2' => (int) ($selected['i2_per_bulan'][$month] ?? 0),
                'as' => (int) ($selected['as_per_bulan'][$month] ?? 0),
                'total' => (int) ($selected['utama_per_bulan'][$month] ?? 0) + (int) ($selected['asisten_per_bulan'][$month] ?? 0),
            ];
        }

        $selected['rows'] = $rows;
        $selected['grand'] = $grand;
        $selected['persentase'] = $grand > 0 ? round(($selected['total'] / $grand) * 100, 2) : 0;

        return $selected;
    }

    private function exportKelasPeranExcel(array $report, bool $includeAsisten, ?string $kode = null)
    {
        $months = $this->getReportMonths($report);
        $monthLabels = $this->getKelasMonthLabels($report, $months);
        $item = $this->getKelasPeranData($report, $months, $includeAsisten, $kode);

        $rows = [];

        if ($item !== null) {
            foreach ($months as $index => $month) {
                $row = $item['rows'][$month];

                $rows[] = [$item['kode_karyawan'], $item['nama'], $monthLabels[$index], $row['i1'], $row['i2'], $row['as'], $row['total']];
            }

            $rows[] = ['', '', 'Grand Total', $item['total_i1'], $item['total_i2'], $item['total_as'], $item['total']];
        }

        $headings = ['Kode Karyawan', 'Nama Instruktur', 'Bulan', 'Instruktur', 'Instruktur 2', $includeAsisten ? 'Asisten' : 'Asisten (tidak dihitung)', 'Total Kelas'];

        $suffix = $item !== null ? '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $item['kode_karyawan']) : '';

        return $this->downloadSimpleExcel($rows, $headings, 'rekap-kelas-per-instruktur' . $suffix . '-' . $report['tahun'] . '.xlsx');
    }

    private function exportKelasPeranPdf(array $report, bool $includeAsisten, ?string $kode = null)
    {
        $months = $this->getReportMonths($report);
        $monthLabels = $this->getKelasMonthLabels($report, $months);
        $periodLabel = $this->getPeriodLabel($report['tahun'], $report['jenis_periode'], $report['periode'] !== null ? (int) $report['periode'] : null);
        $printedAt = Carbon::now()->translatedFormat('l, d F Y H:i');
        $item = $this->getKelasPeranData($report, $months, $includeAsisten, $kode);

        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
            h2 { margin: 0 0 4px 0; }
            .meta { color: #555; margin-bottom: 10px; }
            .info { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
            .info td { border: 1px solid #444; padding: 6px 8px; width: 33.33%; }
            .info .label { color: #555; font-size: 9px; }
            .info .value { font-size: 13px; font-weight: bold; }
            table.data { width: 100%; border-collapse: collapse; }
            table.data th, table.data td { border: 1px solid #444; padding: 5px 8px; }
            table.data th { background: #e9ecef; text-align: center; }
            .center { text-align: center; }
            .muted { color: #777; }
            .total td { font-weight: bold; background: #f1f3f5; }
        </style></head><body>';

        $html .= '<h2>Rekap Kelas Per Instruktur</h2>';
        $html .= '<div class="meta">Periode: ' . e($periodLabel) . ' | Asisten: ' . ($includeAsisten ? 'Dihitung' : 'Tidak dihitung') . ' | Dicetak: ' . e($printedAt) . '</div>';

        if ($item !== null) {
            $rincian = 'Instruktur ' . $item['total_i1'] . ' + Instruktur 2 ' . $item['total_i2'] . ($includeAsisten ? ' + Asisten ' . $item['total_asisten_saja'] : '');

            $html .= '<table class="info"><tr>' . '<td><div class="label">Instruktur</div><div class="value">' . e($item['nama']) . '</div>' . '<div class="label">Kode: ' . e($item['kode_karyawan']) . '</div></td>' . '<td><div class="label">Total Kelas</div><div class="value">' . e($item['total']) . '</div>' . '<div class="label">' . e($rincian) . '</div></td>' . '<td><div class="label">Persentase</div><div class="value">' . number_format((float) $item['persentase'], 2, ',', '.') . '%</div>' . '<div class="label">dari ' . e($item['grand']) . ' penugasan mengajar</div></td>' . '</tr></table>';
        }

        $html .= '<table class="data"><thead><tr>' . '<th>Bulan</th><th>Instruktur</th><th>Instruktur 2</th>' . '<th>Asisten' . ($includeAsisten ? '' : '<br><span class="muted">(tidak dihitung)</span>') . '</th>' . '<th>Total Kelas</th></tr></thead><tbody>';

        if ($item === null) {
            $html .= '<tr><td class="center" colspan="5">' . 'Tidak ada data kelas instruktur pada periode ini.</td></tr>';
        } else {
            foreach ($months as $index => $month) {
                $row = $item['rows'][$month];

                $html .= '<tr><td>' . e($monthLabels[$index]) . '</td>' . '<td class="center">' . e($row['i1'] > 0 ? $row['i1'] : '-') . '</td>' . '<td class="center">' . e($row['i2'] > 0 ? $row['i2'] : '-') . '</td>' . '<td class="center' . ($includeAsisten ? '' : ' muted') . '">' . e($row['as'] > 0 ? $row['as'] : '-') . '</td>' . '<td class="center"><b>' . e($row['total'] > 0 ? $row['total'] : '-') . '</b></td></tr>';
            }
        }

        $html .= '</tbody>';

        if ($item !== null) {
            $html .= '<tfoot><tr class="total"><td>Grand Total</td>' . '<td class="center">' . e($item['total_i1']) . '</td>' . '<td class="center">' . e($item['total_i2']) . '</td>' . '<td class="center' . ($includeAsisten ? '' : ' muted') . '">' . e($item['total_as']) . '</td>' . '<td class="center">' . e($item['total']) . '</td></tr></tfoot>';
        }

        $html .= '</table></body></html>';

        $suffix = $item !== null ? '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $item['kode_karyawan']) : '';

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->download('rekap-kelas-per-instruktur' . $suffix . '-' . $report['tahun'] . '.pdf');
    }

    private function getKelasMonthLabels(array $report, array $months): array
    {
        return array_map(fn($month) => Carbon::createFromDate($report['tahun'], $month, 1)->translatedFormat('F'), $months);
    }

    private function downloadSimpleExcel(array $rows, array $headings, string $filename)
    {
        $export = new class ($rows, $headings) implements FromArray, WithHeadings, ShouldAutoSize, WithStyles {
            public function __construct(private array $rows, private array $headings) {}

            public function array(): array
            {
                return $this->rows;
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function styles(Worksheet $sheet): array
            {
                return [
                    1 => ['font' => ['bold' => true]],
                    count($this->rows) + 1 => ['font' => ['bold' => true]],
                ];
            }
        };

        return Excel::download($export, $filename);
    }

    private function exportKelasExcel(array $report)
    {
        $months = $this->getReportMonths($report);
        $rows = $this->getKelasExportRows($report, $months);
        $headings = ['Kode Karyawan', 'Nama Instruktur', ...$this->getKelasMonthLabels($report, $months), 'Grand Total', 'Persentase (%)'];

        return $this->downloadSimpleExcel($rows, $headings, 'rekap-kelas-instruktur-' . $report['tahun'] . '.xlsx');
    }

    private function exportKelasPdf(array $report)
    {
        $months = $this->getReportMonths($report);
        $monthLabels = $this->getKelasMonthLabels($report, $months);
        $periodLabel = $this->getPeriodLabel($report['tahun'], $report['jenis_periode'], $report['periode'] !== null ? (int) $report['periode'] : null);
        $printedAt = Carbon::now()->translatedFormat('l, d F Y H:i');

        $html = '<html><head><meta charset="utf-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
            h2 { margin: 0 0 4px 0; }
            .meta { color: #555; margin-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #444; padding: 4px 6px; }
            th { background: #e9ecef; text-align: center; }
            .center { text-align: center; }
            .total td { font-weight: bold; background: #f1f3f5; }
        </style></head><body>';

        $html .= '<h2>Rekap Kelas Instruktur</h2>';
        $html .= '<div class="meta">Periode: ' . e($periodLabel) . ' | Dicetak: ' . e($printedAt) . '</div>';
        $html .= '<table><thead><tr><th>Kode Karyawan</th><th>Nama Instruktur</th>';

        foreach ($monthLabels as $label) {
            $html .= '<th>' . e($label) . '</th>';
        }

        $html .= '<th>Grand Total</th><th>Persentase</th></tr></thead><tbody>';

        if (empty($report['per_kelas'])) {
            $html .= '<tr><td class="center" colspan="' . (count($months) + 4) . '">' . 'Tidak ada data kelas instruktur pada periode ini.</td></tr>';
        }

        foreach ($report['per_kelas'] as $item) {
            $html .= '<tr><td>' . e($item['kode_karyawan']) . '</td><td>' . e($item['nama']) . '</td>';

            foreach ($months as $month) {
                $html .= '<td class="center">' . e($item['kelas_per_bulan'][$month] ?? '-') . '</td>';
            }

            $html .= '<td class="center"><b>' . e($item['total_kelas']) . '</b></td>' . '<td class="center">' . number_format((float) $item['persentase'], 2, ',', '.') . '%</td></tr>';
        }

        $html .= '</tbody>';

        if (!empty($report['per_kelas'])) {
            $html .= '<tfoot><tr class="total"><td colspan="2">Grand Total</td>';

            foreach ($months as $month) {
                $html .= '<td class="center">' . e($report['total_kelas_per_bulan'][$month] ?? 0) . '</td>';
            }

            $html .= '<td class="center">' . e($report['total_kelas'] ?? 0) . '</td>' . '<td class="center">100%</td></tr></tfoot>';
        }

        $html .= '</table></body></html>';

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download('rekap-kelas-instruktur-' . $report['tahun'] . '.pdf');
    }

    private function getInstructorFeedbackSources(): array
    {
        return [
            'instruktur' => [
                'relation' => 'instruktur',
                'key' => 'instruktur_key',
                'fields' => ['I1', 'I2', 'I3', 'I4', 'I5', 'I6', 'I7', 'I8'],
            ],
            'instruktur2' => [
                'relation' => 'instruktur2',
                'key' => 'instruktur_key2',
                'fields' => ['I1b', 'I2b', 'I3b', 'I4b', 'I5b', 'I6b', 'I7b', 'I8b'],
            ],
            'asisten' => [
                'relation' => 'asisten',
                'key' => 'asisten_key',
                'fields' => ['I1as', 'I2as', 'I3as', 'I4as', 'I5as', 'I6as', 'I7as', 'I8as'],
            ],
        ];
    }

    private function getPeriodRange(int $year, string $type, $period): array
    {
        if ($type === 'month') {
            if (!in_array((int) $period, range(1, 12), true)) {
                throw new \InvalidArgumentException('Bulan harus bernilai 1 sampai 12.');
            }

            $start = Carbon::create($year, (int) $period, 1)->startOfDay();

            return [$start, $start->copy()->endOfMonth()];
        }

        if ($type === 'quarter') {
            if (!in_array((int) $period, [1, 2, 3, 4], true)) {
                throw new \InvalidArgumentException('Kuartal harus bernilai 1 sampai 4.');
            }

            $start = Carbon::create($year, ((int) $period - 1) * 3 + 1, 1)->startOfDay();

            return [$start, $start->copy()->addMonths(2)->endOfMonth()];
        }

        if ($type !== 'year') {
            throw new \InvalidArgumentException('Periode harus month, quarter, atau year.');
        }

        return [Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay()];
    }

    private function hitungRekapKelasMerah(Carbon $startDate, Carbon $endDate, array $feedbackSources): array
    {
        $ikutiTanggalAwal = request()->boolean('ikuti_tanggal_awal', true);
        $gabungKelas = request()->boolean('gabung_kelas', true);

        $awalPeriode = $startDate->copy()->startOfDay();
        $akhirPeriode = $endDate->copy()->endOfDay();

        $acuanTanggal = function ($rkm) use ($ikutiTanggalAwal) {
            $tanggal = Carbon::parse($rkm->tanggal_awal);

            return $ikutiTanggalAwal ? $tanggal : $tanggal->copy()->startOfWeek(Carbon::MONDAY);
        };

        $semuaKelas = RKM::with(['peluang', 'analisisrkm'])
            ->whereBetween('tanggal_awal', [$awalPeriode->toDateString(), $akhirPeriode->copy()->addDays(6)->toDateString()])
            ->get()
            ->filter(fn($r) => $acuanTanggal($r)->between($awalPeriode, $akhirPeriode))
            ->values();

        $kelasMerah = $semuaKelas
            ->filter(fn($r) => (string) $r->status === '0')
            ->sortBy(fn($r) => $r->tanggal_awal . '-' . str_pad((string) $r->id, 10, '0', STR_PAD_LEFT))
            ->values();

        $rkmMerah = $kelasMerah->load(['instruktur', 'instruktur2', 'asisten', 'materi:id,nama_materi']);

        $kelasDigabung = [];
        $sudahAda = [];

        $kelasHitung = $kelasMerah
            ->filter(function ($r) use ($gabungKelas, &$kelasDigabung, &$sudahAda) {
                if (!$gabungKelas || !$r->materi) {
                    return true;
                }

                $kunci = implode('|', [
                    $r->materi->id,
                    $r->tanggal_awal,
                    $r->tanggal_akhir,
                    trim((string) $r->metode_kelas),
                    trim((string) $r->instruktur_key),
                    trim((string) $r->instruktur_key2),
                    trim((string) $r->asisten_key),
                ]);

                if (isset($sudahAda[$kunci])) {
                    $kelasDigabung[$r->id] = true;

                    return false;
                }

                $sudahAda[$kunci] = true;

                return true;
            })
            ->values();

        $infoKelas = [
            'tentatif'       => $kelasMerah->filter(fn($r) => (int) ($r->peluang->tentatif ?? 0) === 1)->count(),
            'webinar'        => $kelasMerah->filter(fn($r) => $r->event === 'Webinar')->count(),
            'exam'           => $kelasMerah->filter(fn($r) => (string) $r->exam === '1')->count(),
            'peluang_merah'  => $kelasMerah->filter(fn($r) => ($r->peluang->tahap ?? null) === 'merah')->count(),
            'punya_analisis' => $kelasMerah->filter(fn($r) => (bool) $r->analisisrkm)->count(),
            'tanpa_analisis' => $kelasMerah->filter(fn($r) => !$r->analisisrkm)->count(),
            'kelas_merah'    => $kelasMerah->count(),
            'kelas_biru'     => $semuaKelas->filter(fn($r) => (string) $r->status === '1')->count(),
            'kelas_hitam'    => $semuaKelas->filter(fn($r) => !in_array((string) $r->status, ['0', '1', '3'], true))->count(),
        ];

        $daftarTanpaAnalisis = $kelasMerah
            ->filter(fn($r) => !$r->analisisrkm)
            ->load(['materi:id,nama_materi', 'perusahaan:id,nama_perusahaan'])
            ->map(fn($r) => [
                'id'         => $r->id,
                'materi'     => $r->materi->nama_materi ?? '-',
                'perusahaan' => $r->perusahaan->nama_perusahaan ?? '-',
                'metode'     => $r->metode_kelas ?? '-',
                'pax'        => $r->pax,
                'mulai'      => Carbon::parse($r->tanggal_awal)->format('d-m-Y'),
                'dihitung'   => isset($kelasDigabung[$r->id]) ? 'Digabung' : 'Ya',
            ])
            ->values();

        $perKelas = [];
        $perKelasPeran = [];

        foreach ($kelasHitung as $rkm) {
            $month = (int) $acuanTanggal($rkm)->format('n');

            // --- Instruktur utama (satu kelas dihitung satu kali) ---
            $kode = '-';
            $nama = 'Belum Ditentukan';

            if ($rkm) {
                foreach ($feedbackSources as $source) {
                    $kodeSumber = trim((string) ($rkm->{$source['key']} ?? ''));
                    $karyawan = $rkm->{$source['relation']};

                    if ($kodeSumber === '' || $kodeSumber === '-' || !$karyawan) {
                        continue;
                    }

                    $kode = $kodeSumber;
                    $nama = $karyawan->nama ?? ($karyawan->nama_lengkap ?? $kodeSumber);

                    break;
                }
            }

            if (!isset($perKelas[$kode])) {
                $perKelas[$kode] = [
                    'kode_karyawan' => $kode,
                    'nama' => $nama,
                    'total_kelas' => 0,
                    'kelas_per_bulan' => [],
                ];
            }

            $perKelas[$kode]['total_kelas']++;
            $perKelas[$kode]['kelas_per_bulan'][$month] = ($perKelas[$kode]['kelas_per_bulan'][$month] ?? 0) + 1;

            if (!$rkm) {
                continue;
            }

            // --- Per peran (instruktur / instruktur 2 / asisten) ---
            $pengajar = [];

            foreach ($feedbackSources as $sourceName => $source) {
                $kodePengajar = trim((string) ($rkm->{$source['key']} ?? ''));
                $karyawanPengajar = $rkm->{$source['relation']};

                if ($kodePengajar === '' || $kodePengajar === '-' || !$karyawanPengajar) {
                    continue;
                }

                $pengajar[$kodePengajar] ??= [
                    'nama' => $karyawanPengajar->nama ?? ($karyawanPengajar->nama_lengkap ?? $kodePengajar),
                    'i1' => false,
                    'i2' => false,
                    'as' => false,
                ];

                if ($sourceName === 'instruktur') {
                    $pengajar[$kodePengajar]['i1'] = true;
                } elseif ($sourceName === 'instruktur2') {
                    $pengajar[$kodePengajar]['i2'] = true;
                } else {
                    $pengajar[$kodePengajar]['as'] = true;
                }
            }

            foreach ($pengajar as $kodePengajar => $info) {
                $perKelasPeran[$kodePengajar] ??= [
                    'kode_karyawan' => $kodePengajar,
                    'nama' => $info['nama'],
                    'total_utama' => 0,
                    'total_asisten' => 0,
                    'total_i1' => 0,
                    'total_i2' => 0,
                    'total_as' => 0,
                    'utama_per_bulan' => [],
                    'asisten_per_bulan' => [],
                    'i1_per_bulan' => [],
                    'i2_per_bulan' => [],
                    'as_per_bulan' => [],
                ];

                $target = &$perKelasPeran[$kodePengajar];

                if ($info['i1'] || $info['i2']) {
                    $target['total_utama']++;
                    $target['utama_per_bulan'][$month] = ($target['utama_per_bulan'][$month] ?? 0) + 1;
                } elseif ($info['as']) {
                    $target['total_asisten']++;
                    $target['asisten_per_bulan'][$month] = ($target['asisten_per_bulan'][$month] ?? 0) + 1;
                }

                if ($info['i1']) {
                    $target['total_i1']++;
                    $target['i1_per_bulan'][$month] = ($target['i1_per_bulan'][$month] ?? 0) + 1;
                }

                if ($info['i2']) {
                    $target['total_i2']++;
                    $target['i2_per_bulan'][$month] = ($target['i2_per_bulan'][$month] ?? 0) + 1;
                }

                if ($info['as']) {
                    $target['total_as']++;
                    $target['as_per_bulan'][$month] = ($target['as_per_bulan'][$month] ?? 0) + 1;
                }

                unset($target);
            }
        }

        $perKelas = collect($perKelas)->sortBy('nama')->values();
        $totalKelas = (int) $perKelas->sum('total_kelas');

        $perKelas = $perKelas->map(function ($instructor) use ($totalKelas) {
            $instructor['persentase'] = $totalKelas > 0 ? round(($instructor['total_kelas'] / $totalKelas) * 100, 2) : 0;

            return $instructor;
        });

        $totalKelasPerBulan = [];
        foreach ($perKelas as $instructor) {
            foreach ($instructor['kelas_per_bulan'] as $month => $count) {
                $totalKelasPerBulan[$month] = ($totalKelasPerBulan[$month] ?? 0) + $count;
            }
        }

        return [
            'per_kelas' => $perKelas,
            'per_kelas_peran' => collect($perKelasPeran)->sortBy('nama')->values(),
            'total_kelas_per_bulan' => $totalKelasPerBulan,
            'total_kelas' => $totalKelas,
            'info' => $infoKelas,
            'tanpa_analisis' => $daftarTanpaAnalisis,
        ];
    }

    public function getDataFeedbackInstruktur($year, $type = 'year', $period = null)
    {
        try {
            [$startDate, $endDate] = $this->getPeriodRange((int) $year, $type, $period);
            $feedbackSources = $this->getInstructorFeedbackSources();

            // ===== 1. FEEDBACK (tetap dari Nilaifeedback) =====
            $feedbacks = Nilaifeedback::with(['rkm.instruktur', 'rkm.instruktur2', 'rkm.asisten', 'regist'])
                ->whereHas('rkm', function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('tanggal_awal', [$startDate, $endDate]);
                })
                ->get();

            $monthlyFeedbackValues = [];
            foreach ($feedbacks as $feedback) {
                if (!$feedback->rkm) {
                    continue;
                }

                $month = (int) Carbon::parse($feedback->rkm->tanggal_awal)->format('n');
                foreach ($feedbackSources as $source) {
                    foreach ($source['fields'] as $field) {
                        $value = $feedback->{$field};
                        if (is_numeric($value)) {
                            $monthlyFeedbackValues[$month][] = (float) $value;
                        }
                    }
                }
            }

            $allInstructorValues = collect($monthlyFeedbackValues)->flatten();
            $averageFeedbackPerMonth = collect($monthlyFeedbackValues)->map(fn($values) => round(collect($values)->avg(), 1));

            $averageFeedback = [
                'instruktur' => round($allInstructorValues->avg() ?? 0, 1),
            ];

            $perInstruktur = [];

            foreach ($feedbacks as $feedback) {
                $rkm = $feedback->rkm;

                if (!$rkm) {
                    continue;
                }

                $instructorsInFeedback = [];

                foreach ($feedbackSources as $config) {
                    $kode = trim((string) ($rkm->{$config['key']} ?? ''));

                    if ($kode === '' || $kode === '-') {
                        continue;
                    }

                    $karyawan = $rkm->{$config['relation']};

                    if (!$karyawan) {
                        continue;
                    }

                    if (!isset($instructorsInFeedback[$kode])) {
                        $instructorsInFeedback[$kode] = [
                            'nama' => $karyawan->nama ?? ($karyawan->nama_lengkap ?? $kode),
                            'nilai' => collect(),
                        ];
                    }

                    $instructorsInFeedback[$kode]['nilai'] = $instructorsInFeedback[$kode]['nilai']->merge(collect($config['fields'])->map(fn($field) => $feedback->{$field})->filter(fn($value) => $value !== null && $value !== '' && is_numeric($value)));
                }

                foreach ($instructorsInFeedback as $kode => $instructor) {
                    if ($instructor['nilai']->isEmpty()) {
                        continue;
                    }

                    if (!isset($perInstruktur[$kode])) {
                        $perInstruktur[$kode] = [
                            'kode_karyawan' => $kode,
                            'nama' => $instructor['nama'],
                            'peran' => 'instruktur',
                            'total_feedback' => 0,
                            'total_penilaian' => 0,
                            'total_nilai' => 0,
                            'per_bulan' => [],
                        ];
                    }

                    $month = (int) Carbon::parse($rkm->tanggal_awal)->format('n');
                    if (!isset($perInstruktur[$kode]['per_bulan'][$month])) {
                        $perInstruktur[$kode]['per_bulan'][$month] = [
                            'total_feedback' => 0,
                            'total_penilaian' => 0,
                            'total_nilai' => 0,
                        ];
                    }

                    $perInstruktur[$kode]['total_feedback']++;
                    $perInstruktur[$kode]['total_penilaian'] += $instructor['nilai']->count();
                    $perInstruktur[$kode]['total_nilai'] += $instructor['nilai']->sum();
                    $perInstruktur[$kode]['per_bulan'][$month]['total_feedback']++;
                    $perInstruktur[$kode]['per_bulan'][$month]['total_penilaian'] += $instructor['nilai']->count();
                    $perInstruktur[$kode]['per_bulan'][$month]['total_nilai'] += $instructor['nilai']->sum();
                }
            }

            $perInstruktur = collect($perInstruktur)
                ->map(function ($item) {
                    $item['rata_rata'] = $item['total_penilaian'] > 0 ? round($item['total_nilai'] / $item['total_penilaian'], 1) : 0;

                    $item['rata_rata_per_bulan'] = collect($item['per_bulan'])->map(fn($month) => round($month['total_nilai'] / $month['total_penilaian'], 1));

                    unset($item['total_nilai'], $item['per_bulan']);

                    return $item;
                })
                ->sortBy('nama')
                ->values();

            // ===== 2. REKAP KELAS (dari Peluang merah) =====
            $kelas = $this->hitungRekapKelasMerah($startDate, $endDate, $feedbackSources);

            return response()->json(
                [
                    'status' => 'success',
                    'title' => 'Berhasil!',
                    'tahun' => (int) $year,
                    'jenis_periode' => $type,
                    'periode' => $period,
                    'total_feedback' => $feedbacks->count(),
                    'average_feedback' => $averageFeedback,
                    'average_feedback_per_bulan' => $averageFeedbackPerMonth,
                    'per_instruktur' => $perInstruktur,
                    'per_kelas' => $kelas['per_kelas'],
                    'per_kelas_peran' => $kelas['per_kelas_peran'],
                    'total_kelas_per_bulan' => $kelas['total_kelas_per_bulan'],
                    'total_kelas' => $kelas['total_kelas'],
                    'info_kelas' => $kelas['info'],
                    'daftar_tanpa_analisis' => $kelas['tanpa_analisis'],
                ],
                200,
            );
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil feedback instruktur', [
                'tahun' => $year,
                'jenis_periode' => $type,
                'periode' => $period,
                'error' => $e->getMessage(),
            ]);

            return response()->json(
                [
                    'status' => 'error',
                    'title' => 'Gagal!',
                    'message' => 'Terjadi kesalahan saat mengambil data feedback instruktur.',
                ],
                500,
            );
        }
    }

    public function getDetailRkmInstruktur($kode_karyawan, $peran, $year, $type = 'year', $period = null)
    {
        try {
            if ($peran !== 'instruktur') {
                return response()->json(
                    [
                        'status' => 'error',
                        'message' => 'Peran tidak valid.',
                    ],
                    400,
                );
            }

            $feedbackSources = $this->getInstructorFeedbackSources();

            $query = RKM::with(['materi', 'perusahaan', 'nilaifeedback'])
                ->where(function ($query) use ($feedbackSources, $kode_karyawan) {
                    foreach ($feedbackSources as $source) {
                        $query->orWhere($source['key'], $kode_karyawan);
                    }
                })
                ->whereYear('tanggal_awal', $year);

            if ($type === 'month') {
                $query->whereMonth('tanggal_awal', $period);
            } elseif ($type === 'quarter') {
                $startMonth = ((int) $period - 1) * 3 + 1;
                $startDate = Carbon::create((int) $year, $startMonth, 1)->startOfDay();
                $endDate = $startDate->copy()->addMonths(3)->subSecond();

                $query->whereBetween('tanggal_awal', [$startDate, $endDate]);
            }

            $rkms = $query->get();

            $data = $rkms->map(function ($rkm) use ($feedbackSources, $kode_karyawan) {
                $tglAwal = Carbon::parse($rkm->tanggal_awal)->translatedFormat('d M Y');
                $tglAkhir = Carbon::parse($rkm->tanggal_akhir)->translatedFormat('d M Y');
                $tanggalString = $tglAwal === $tglAkhir ? $tglAwal : $tglAwal . ' - ' . $tglAkhir;

                $allValues = collect();
                foreach ($rkm->nilaifeedback as $feedback) {
                    foreach ($feedbackSources as $source) {
                        if (($rkm->{$source['key']} ?? null) !== $kode_karyawan) {
                            continue;
                        }

                        foreach ($source['fields'] as $field) {
                            $value = $feedback->{$field};
                            if ($value !== null && $value !== '' && is_numeric($value)) {
                                $allValues->push((float) $value);
                            }
                        }
                    }
                }

                $rataRata = $allValues->isNotEmpty() ? round($allValues->avg(), 1) : 0;

                return [
                    'nama_materi' => $rkm->materi->nama_materi ?? ($rkm->materi->nama ?? '-'),
                    'nama_perusahaan' => $rkm->perusahaan->nama_perusahaan ?? ($rkm->perusahaan->nama ?? '-'),
                    'tanggal' => $tanggalString,
                    'metode_kelas' => $rkm->metode_kelas ?? '-',
                    'rata_rata_feedback' => $rataRata,
                ];
            });

            return response()->json(
                [
                    'status' => 'success',
                    'peran_label' => 'Instruktur',
                    'data' => $data,
                ],
                200,
            );
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil detail RKM instruktur', ['error' => $e->getMessage()]);

            return response()->json(
                [
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan saat memuat detail RKM.',
                ],
                500,
            );
        }
    }
}
