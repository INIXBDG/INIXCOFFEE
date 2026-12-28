<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan Tugas Office Boy</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            margin: 15px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }

        .header h2 {
            margin: 5px 0;
            font-size: 14px;
        }

        .header p {
            margin: 2px 0;
            font-size: 8px;
            font-style: italic;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.data th {
            background: #f5f5f5;
            padding: 6px 4px;
            text-align: left;
            border: 1px solid #ccc;
            font-weight: bold;
            font-size: 8px;
        }

        table.data td {
            padding: 5px 4px;
            border: 1px solid #ccc;
            vertical-align: top;
            font-size: 8px;
        }

        .text-center {
            text-align: center;
        }

        .status-selesai {
            background: #d4edda;
            color: #155724;
            padding: 2px 5px;
            font-weight: bold;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            padding: 2px 5px;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 7px;
            font-weight: bold;
        }

        .badge-harian {
            background: #cce5ff;
            color: #004085;
        }

        .badge-mingguan {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-bulanan {
            background: #d4edda;
            color: #155724;
        }

        .badge-quartal {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-semester {
            background: #e2e3e5;
            color: #383d41;
        }

        .badge-tahunan {
            background: #fff3cd;
            color: #856404;
        }

        table.summary {
            width: 40%;
            border-collapse: collapse;
            margin: 10px 0;
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
        }

        table.summary td {
            padding: 4px 8px;
            font-size: 8px;
        }

        table.summary td.val {
            text-align: right;
            font-weight: bold;
        }

        .no-bukti {
            color: #999;
            font-style: italic;
        }

        .has-bukti {
            color: #198754;
            font-weight: bold;
        }
    </style>
</head>

<body>
    @php
        $badgeOf = fn($t) => match ($t) {
            'Harian' => 'badge-harian',
            'Mingguan' => 'badge-mingguan',
            'Bulanan' => 'badge-bulanan',
            'Quartal' => 'badge-quartal',
            'Semester' => 'badge-semester',
            'Tahunan' => 'badge-tahunan',
            default => '',
        };
        $fmt = fn($d, $f = 'd/m/Y') => $d ? \Carbon\Carbon::parse($d)->translatedFormat($f) : '-';
    @endphp

    <div class="header">
        <h2>LAPORAN {{ $reportType === 'kategori' ? 'KATEGORI TUGAS' : 'PELAKSANAAN TUGAS' }} OFFICE BOY</h2>
        <p>Office Management System</p>
        @if ($reportType !== 'kategori')
            <p>Periode: {{ $startDate ? $fmt($startDate, 'd F Y') : 'Awal' }} s/d
                {{ $endDate ? $fmt($endDate, 'd F Y') : 'Sekarang' }}</p>
        @endif
        <p>Export: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i:s') }} | User:
            {{ auth()->user()->karyawan->nama_lengkap ?? auth()->user()->username }}</p>
    </div>

    @if ($reportType !== 'kategori')
        <table class="summary">
            <tr>
                <td colspan="2"><strong>RINGKASAN EKSEKUSI</strong></td>
            </tr>
            <tr>
                <td>Total Tugas</td>
                <td class="val">{{ $totalTugas }}</td>
            </tr>
            <tr>
                <td>Selesai</td>
                <td class="val">{{ $totalSelesai }}</td>
            </tr>
            <tr>
                <td>Pending</td>
                <td class="val">{{ $totalPending }}</td>
            </tr>
            <tr>
                <td>Completion Rate</td>
                <td class="val">{{ $totalTugas > 0 ? round(($totalSelesai / $totalTugas) * 100, 1) : 0 }}%</td>
            </tr>
        </table>
    @endif

    <table class="data">
        @if ($reportType === 'kategori')
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="30%">Nama Tugas</th>
                    <th width="12%">Tipe</th>
                    <th width="12%">Shift</th>
                    <th width="19%">PIC</th>
                    <th width="12%">Dibuat</th>
                    <th width="10%">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data as $item)
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $item->judul_kategori }}</td>
                        <td class="text-center"><span
                                class="badge {{ $badgeOf($item->Tipe) }}">{{ $item->Tipe }}</span></td>
                        <td class="text-center">{{ $item->tipe_turunan ?: '-' }}</td>
                        <td>{{ $item->karyawan?->nama_lengkap ?? '-' }}</td>
                        <td class="text-center">{{ $fmt($item->created_at) }}</td>
                        <td class="text-center">{{ $counts[$item->id] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        @else
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="9%">Assign</th>
                    <th width="19%">Tugas</th>
                    <th width="9%">Tipe</th>
                    <th width="8%">Shift</th>
                    <th width="13%">Office Boy</th>
                    <th width="9%">Deadline</th>
                    <th width="9%">Status</th>
                    <th width="9%">Bukti</th>
                    <th width="11%">Selesai</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data as $item)
                    @php
                        $b =
                            is_string($item->bukti) && str_starts_with($item->bukti, '{')
                                ? (json_decode($item->bukti, true) ?:
                                [])
                                : (is_array($item->bukti)
                                    ? $item->bukti
                                    : []);
                        $hasBefore =
                            !empty($b['before']) ||
                            (is_string($item->bukti) && $item->bukti && !str_starts_with($item->bukti, '{'));
                        $hasAfter = !empty($b['after']);
                        $buktiText = $hasAfter
                            ? ($hasBefore
                                ? 'Before + After'
                                : 'After')
                            : ($hasBefore
                                ? 'Before saja'
                                : null);
                        $selesaiTgl =
                            $item->status == 1
                                ? (!empty($b['tanggal_selesai'])
                                    ? $fmt($b['tanggal_selesai'], 'd/m/Y') .
                                        (!empty($b['waktu_selesai']) ? ' ' . substr($b['waktu_selesai'], 0, 5) : '')
                                    : ($item->updated_at
                                        ? $fmt($item->updated_at, 'd/m/Y H:i')
                                        : '-'))
                                : '-';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td class="text-center">{{ $fmt($item->created_at) }}</td>
                        <td>{{ $item->kategoriDaftarTugas?->judul_kategori ?? '-' }}</td>
                        <td class="text-center"><span
                                class="badge {{ $badgeOf($item->kategoriDaftarTugas?->Tipe) }}">{{ $item->kategoriDaftarTugas?->Tipe ?? '-' }}</span>
                        </td>
                        <td class="text-center">{{ $item->kategoriDaftarTugas?->tipe_turunan ?: '-' }}</td>
                        <td>{{ $item->karyawan?->nama_lengkap ?? '-' }}</td>
                        <td class="text-center">{{ $fmt($item->Deadline_Date) }}</td>
                        <td class="text-center">
                            <span
                                class="{{ $item->status == 1 ? 'status-selesai' : 'status-pending' }}">{{ $item->status == 1 ? 'Selesai' : 'Pending' }}</span>
                        </td>
                        <td class="text-center">
                            @if ($buktiText)
                                <span class="has-bukti">{{ $buktiText }}</span>
                            @else
                                <span class="no-bukti">-</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $selesaiTgl }}</td>
                    </tr>
                @endforeach
            </tbody>
        @endif
    </table>
</body>

</html>
