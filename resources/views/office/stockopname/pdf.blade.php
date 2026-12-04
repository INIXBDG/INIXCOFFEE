<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Stock Opname</title>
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
            vertical-align: top;
        }

        th {
            background: #f2f2f2;
        }

        h2 {
            margin-bottom: 4px;
        }

        .meta {
            font-size: 8px;
            color: #666;
            margin-bottom: 10px;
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
    <h2>Laporan Stock Opname</h2>
    <div class="meta">Dicetak: {{ now()->translatedFormat('l, d F Y H:i') }}</div>

    <table>
        <thead>
            <tr>
                <th width="3%">No</th>
                <th width="9%">Kode</th>
                <th width="17%">Nama Barang</th>
                <th width="6%">Awal</th>
                <th width="6%">Masuk</th>
                <th width="6%">Keluar</th>
                <th width="7%">Sekarang</th>
                <th width="9%">Kategori</th>
                <th width="6%">Satuan</th>
                <th width="11%">Notes</th>
                <th width="9%">PIC</th>
                <th width="8%">Updated</th>
                <th width="5%">Bukti</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($barang as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->kode_barang }}</td>
                    <td>{{ $item->nama_barang }}</td>
                    <td class="r">{{ number_format($item->stock_awal) }}</td>
                    <td class="r">{{ number_format($item->stock_masuk) }}</td>
                    <td class="r">{{ number_format($item->stock_keluar) }}</td>
                    <td class="r">{{ number_format($item->stock_sekarang) }}</td>
                    <td>{{ $item->kategori }}</td>
                    <td>{{ $item->satuan }}</td>
                    <td>{{ $item->notes ?? '-' }}</td>
                    <td>{{ $item->picData?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $item->updated_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>
                        @if ($item->latestBukti?->bukti_url)
                            <a href="{{ $item->latestBukti->bukti_url }}">Lihat</a>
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
