@php
    $isDaily = $matrix['mode'] === 'matrix_daily';

    $codeClass = [
        'H' => 'c-h',
        'L' => 'c-l',
        'C' => 'c-c',
        'O' => 'c-o',
        'S' => 'c-s',
        'Z' => 'c-z',
        'I' => 'c-i',
        'J' => 'c-j',
        'P' => 'c-p',
        'T' => 'c-t',
        'B' => 'c-b',
        'X' => 'c-x',
    ];

    $totalCols = [
        'hadir' => 'H',
        'telat' => 'L',
        'cuti' => 'C',
        'cuti_lainnya' => 'O',
        'sakit' => 'S',
        'izin_cuti' => 'Z',
        'izin' => 'I',
        'spj' => 'J',
        'pending' => 'P',
        'tidak_hadir' => 'T',
        'tanpa_pulang' => '!',
    ];

    if ($isDaily) {
        $nameWidth = 14;
        $totalWidth = 2.3;
        $dataWidth = round((100 - $nameWidth - $totalWidth * count($totalCols)) / count($matrix['days']), 3);
    } else {
        $nameWidth = 18;
        $totalWidth = 6;
        $dataWidth = round((100 - $nameWidth - $totalWidth * 2) / count($matrix['months']), 3);
    }
@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Attendance - {{ $period }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 8mm 12mm 8mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7pt;
            line-height: 1.15;
            color: #1a1a1a;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }

        .header h1 {
            margin: 0 0 3px 0;
            font-size: 13pt;
            text-transform: uppercase;
        }

        .header .meta {
            font-size: 8pt;
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary {
            table-layout: fixed;
            margin-bottom: 8px;
        }

        .summary td {
            background: #f8f9fa;
            border: 0.5px solid #dee2e6;
            text-align: center;
            padding: 4px 2px;
        }

        .summary .k {
            font-size: 5.5pt;
            color: #666;
            text-transform: uppercase;
        }

        .summary .v {
            font-size: 10pt;
            font-weight: bold;
        }

        .matrix {
            table-layout: fixed;
        }

        .matrix thead {
            display: table-header-group;
        }

        .matrix tr {
            page-break-inside: avoid;
        }

        .matrix th {
            background: #2c3e50;
            color: #fff;
            border: 0.5px solid #2c3e50;
            padding: 3px 0;
            font-size: 6pt;
            text-align: center;
            vertical-align: middle;
        }

        .matrix th.wk {
            background: #6b7280;
        }

        .matrix th.hol {
            background: #b45309;
        }

        .matrix th.tot {
            background: #1a3a5c;
        }

        .matrix td {
            border: 0.5px solid #d1d5db;
            padding: 2px 0;
            font-size: 6pt;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
        }

        .matrix th.name,
        .matrix td.name {
            text-align: left;
            padding-left: 3px;
        }

        .name .nm {
            font-weight: bold;
            font-size: 6.5pt;
        }

        .name .jb {
            font-size: 5pt;
            color: #666;
        }

        .c-h {
            background: #ffffff;
            color: #059669;
        }

        .c-l {
            background: #fee2e2;
            color: #dc2626;
            font-weight: bold;
        }

        .c-c {
            background: #e0f2fe;
            color: #0284c7;
        }

        .c-o {
            background: #cffafe;
            color: #0891b2;
        }

        .c-s {
            background: #ede9fe;
            color: #7c3aed;
        }

        .c-z {
            background: #fef9c3;
            color: #a16207;
        }

        .c-i {
            background: #ccfbf1;
            color: #0d9488;
        }

        .c-j {
            background: #e0e7ff;
            color: #4f46e5;
        }

        .c-p {
            background: #ffedd5;
            color: #ea580c;
        }

        .c-t {
            background: #e5e7eb;
            color: #374151;
            font-weight: bold;
        }

        .c-b {
            background: #fef3c7;
            color: #d97706;
        }

        .c-x {
            background: #f3f4f6;
            color: #999999;
        }

        .m-late {
            background: #fee2e2;
            color: #b91c1c;
        }

        .m-ok {
            background: #d1fae5;
            color: #047857;
        }

        .m-none {
            background: #f9fafb;
            color: #9ca3af;
        }

        .legend {
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .legend span {
            padding: 1px 4px;
            font-size: 6.5pt;
            border: 0.5px solid #d1d5db;
        }

        .signature {
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .signature td {
            text-align: center;
            vertical-align: top;
        }
    </style>
</head>

<body>

    <div class="header">
        <h1>Laporan Kehadiran Karyawan</h1>
        <div class="meta">
            Periode: <strong>{{ $period }}</strong> &nbsp;|&nbsp;
            Tipe: <strong>{{ $isDaily ? 'HARIAN' : 'REKAP' }}</strong> &nbsp;|&nbsp;
            Dicetak: {{ $generated_at }}
        </div>
    </div>

    <table class="summary">
        <tr>
            @foreach ([
        'Attendance' => $summary['attendance_rate'] . '%',
        'Ketepatan Waktu' => $summary['punctuality_rate'] . '%',
        'Hadir' => $summary['hadir'],
        'Telat' => $summary['telat'],
        'Rata2 Telat' => $summary['avg_late_minutes'] . ' mnt',
        'Cuti' => $summary['cuti'] + $summary['cuti_lainnya'],
        'Sakit' => $summary['sakit'],
        'Izin' => $summary['izin_cuti'],
        'Izin 3 Jam' => $summary['izin'],
        'Tanpa Ket.' => $summary['tidak_hadir'],
    ] as $label => $value)
                <td>
                    <div class="k">{{ $label }}</div>
                    <div class="v">{{ $value }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    <table class="matrix">
        <thead>
            <tr>
                <th class="name" style="width: {{ $nameWidth }}%">Karyawan</th>
                @if ($isDaily)
                    @foreach ($matrix['days'] as $day)
                        <th class="{{ $day['holiday'] ? 'hol' : ($day['weekend'] ? 'wk' : '') }}"
                            style="width: {{ $dataWidth }}%">{{ $day['day'] }}</th>
                    @endforeach
                    @foreach ($totalCols as $short)
                        <th class="tot" style="width: {{ $totalWidth }}%">{{ $short }}</th>
                    @endforeach
                @else
                    @foreach ($matrix['months'] as $month)
                        <th style="width: {{ $dataWidth }}%">{{ $month['label'] }}</th>
                    @endforeach
                    <th class="tot" style="width: {{ $totalWidth }}%">Telat (kali)</th>
                    <th class="tot" style="width: {{ $totalWidth }}%">Telat (menit)</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($matrix['rows'] as $row)
                <tr>
                    <td class="name">
                        <div class="nm">{{ $row['nama'] }}</div>
                        <div class="jb">{{ $row['jabatan'] }} - {{ $row['divisi'] }}</div>
                    </td>
                    @if ($isDaily)
                        @foreach ($row['cells'] as $cell)
                            @php
                                $code = $cell['code'];
                                $text = $cell['text'] ?? ($code === 'X' ? '•' : ($code === '-' ? '' : $code));
                            @endphp
                            <td class="{{ $codeClass[$code] ?? '' }}">
                                {{ $text }}{{ !empty($cell['nc']) ? '!' : '' }}</td>
                        @endforeach
                        @foreach ($totalCols as $key => $short)
                            <td><strong>{{ $row['totals'][$key] }}</strong></td>
                        @endforeach
                    @else
                        @foreach ($row['cells'] as $cell)
                            <td class="m-{{ $cell['state'] }}">{{ $cell['text'] }}</td>
                        @endforeach
                        <td><strong>{{ $row['totals']['late_count'] }}</strong></td>
                        <td><strong>{{ $row['totals']['late_minutes'] }}</strong></td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td
                        colspan="{{ $isDaily ? 1 + count($matrix['days']) + count($totalCols) : 3 + count($matrix['months']) }}">
                        Tidak ada data pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if ($isDaily)
        <div class="legend">
            <span class="c-h">✓ Hadir</span>
            <span class="c-l">Angka = menit telat</span>
            <span class="c-c">C Cuti</span>
            <span class="c-o">O Cuti Lainnya</span>
            <span class="c-s">S Sakit</span>
            <span class="c-z">Z Izin</span>
            <span class="c-i">I Izin 3 Jam</span>
            <span class="c-j">J SPJ</span>
            <span class="c-p">P Menunggu</span>
            <span class="c-t">T Tanpa Keterangan</span>
            <span class="c-b">B Libur</span>
            <span class="c-x">• Akhir Pekan</span>
            <span>! Tanpa Absen Pulang</span>
        </div>
    @endif
</body>

</html>
