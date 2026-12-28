<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Data Registrasi</title>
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
    <h3>Data Registrasi</h3>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Peserta</th>
                <th>Perusahaan</th>
                <th>Materi Pelatihan</th>
                <th>Periode Pelatihan</th>
                <th>Instruktur</th>
                <th>Sales</th>
                <th>Souvenir</th>
            </tr>
        </thead>
        <tbody>
            @foreach($registrasi as $index => $data)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $data->peserta?->nama ?? '-' }}</td>
                <td>{{ $data->peserta?->perusahaan?->nama_perusahaan ?? '-' }}</td>
                <td>{{ $data->materi?->nama_materi ?? '-' }}</td>
                <td>
                    {{ $data->rkm?->tanggal_awal ?? '-' }}
                    s/d
                    {{ $data->rkm?->tanggal_akhir ?? '-' }}
                </td>
                <td>{{ $data->karyawan?->kode_karyawan ?? ($data->id_instruktur ?? '-') }}</td>
                <td>{{ $data->sales?->kode_karyawan ?? ($data->id_sales ?? '-') }}</td>
                <td>{{ $data->souvenirpeserta?->souvenir?->nama_souvenir ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
