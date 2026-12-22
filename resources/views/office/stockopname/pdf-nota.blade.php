<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Nota Keluar {{ $noNota }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px; vertical-align: middle; }
        th { background: #f2f2f2; }
        .title { text-align: center; margin-bottom: 12px; }
        .title h2 { margin: 0; }
        .info td { border: none; padding: 2px 0; }
        .r { text-align: right; }
        .c { text-align: center; }
        .bukti { max-width: 70px; max-height: 70px; }
        .ttd { margin-top: 30px; width: 100%; }
        .ttd td { border: none; text-align: center; width: 50%; height: 80px; vertical-align: bottom; }
    </style>
</head>
<body>
    <div class="title">
        <h2>NOTA BARANG KELUAR</h2>
        <div>{{ $noNota }}</div>
    </div>

    <table class="info" style="margin-bottom:10px">
        <tr><td width="15%">Tanggal</td><td>: {{ $first->created_at->translatedFormat('l, d F Y H:i') }}</td></tr>
        <tr><td>PIC</td><td>: {{ $first->karyawan?->nama_lengkap ?? '-' }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th width="4%">No</th>
                <th width="12%">Kode</th>
                <th>Nama Barang</th>
                <th width="12%">Kategori</th>
                <th width="12%">Jumlah</th>
                <th width="18%">Keterangan</th>
                <th width="14%">Bukti</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($logs as $log)
                @php $img = \App\Support\BuktiImage::dataUri($log->bukti, 140); @endphp
                <tr>
                    <td class="c">{{ $loop->iteration }}</td>
                    <td>{{ $log->barang?->kode_barang ?? '-' }}</td>
                    <td>{{ $log->barang?->nama_barang ?? '-' }}</td>
                    <td>{{ $log->barang?->kategori ?? '-' }}</td>
                    <td class="r">{{ number_format($log->selisih) }} {{ $log->barang?->satuan }}</td>
                    <td>{{ $log->notes ?? '-' }}</td>
                    <td class="c">
                        @if ($img)<img src="{{ $img }}" class="bukti">@else - @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4" class="r">Total ({{ $logs->count() }} item)</th>
                <th class="r">{{ number_format($logs->sum('selisih')) }}</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>
</body>
</html>