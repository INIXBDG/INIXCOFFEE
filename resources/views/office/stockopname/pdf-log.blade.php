<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Log Stock Opname</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f8f9fa;
            font-weight: bold;
        }

        .header {
            text-align: center;
            margin-bottom: 15px;
        }

        .header h3 {
            margin: 5px 0;
        }

        .meta {
            font-size: 8px;
            color: #666;
        }

        .r {
            text-align: right;
        }

        a {
            color: #0d6efd;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="header">
        <h3>LOG STOCK OPNAME</h3>
        <div class="meta">Dicetak: {{ now()->translatedFormat('l, d F Y H:i') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="13%">Tanggal</th>
                <th width="18%">Barang</th>
                <th width="8%">Jenis</th>
                <th width="9%">Sebelumnya</th>
                <th width="9%">Hari Ini</th>
                <th width="7%">Selisih</th>
                <th width="14%">Notes</th>
                <th width="12%">PIC</th>
                <th width="6%">Bukti</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($dataLog as $index => $log)
                @php
                    $jenis = match ($log->jenis_transaksi) {
                        'masuk' => 'Masuk',
                        'keluar' => 'Keluar',
                        'awal' => 'Stock Awal',
                        default => $log->jenis_transaksi ?? '-',
                    };
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $log->updated_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                    <td>{{ $log->barang?->nama_barang ?? '-' }}</td>
                    <td>{{ $jenis }}</td>
                    <td class="r">{{ number_format($log->stock_sebelumnya ?? 0) }}</td>
                    <td class="r">{{ number_format($log->stock_hari_ini ?? 0) }}</td>
                    <td class="r">{{ number_format($log->selisih ?? 0) }}</td>
                    <td>{{ $log->notes ?? '-' }}</td>
                    <td>{{ $log->karyawan?->nama_lengkap ?? '-' }}</td>
                    <td style="text-align:center">
                        @php $img = \App\Support\BuktiImage::dataUri($log->bukti, 80); @endphp
                        @if ($img)
                            <img src="{{ $img }}" style="max-width:45px;max-height:45px">
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
