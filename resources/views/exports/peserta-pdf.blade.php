<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Peserta</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #111;
        }

        h3 {
            margin: 0 0 10px 0;
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #333;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <h3>Data Peserta</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Jenis Kelamin</th>
                <th>Nomor Handphone</th>
                <th>Alamat</th>
                <th>Perusahaan</th>
                <th>Tanggal Lahir</th>
            </tr>
        </thead>
        <tbody>
            @foreach($dataPeserta as $index => $peserta)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $peserta->nama ?? '-' }}</td>
                <td>{{ $peserta->email ?? '-' }}</td>
                <td>{{ $peserta->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                <td>{{ $peserta->no_hp ?? '-' }}</td>
                <td>{{ $peserta->alamat ?? '-' }}</td>
                <td>{{ $peserta->perusahaan?->nama_perusahaan ?? '-' }}</td>
                <td>{{ $peserta->tanggal_lahir ? \Carbon\Carbon::parse($peserta->tanggal_lahir)->format('d F Y') : '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
