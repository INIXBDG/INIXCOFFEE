<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sesi Berakhir</title>
    <style>
        body {
            align-items: center;
            background: #f4f6f9;
            color: #263238;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
        }
        main {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 28px rgba(0, 0, 0, .08);
            max-width: 440px;
            padding: 32px;
            text-align: center;
        }
        h1 { margin-top: 0; }
        p { line-height: 1.6; }
        a, button {
            border: 0;
            border-radius: 6px;
            cursor: pointer;
            display: inline-block;
            font-size: 15px;
            margin: 8px 4px 0;
            padding: 11px 18px;
            text-decoration: none;
        }
        button { background: #182f51; color: #fff; }
        a { color: #182f51; }
    </style>
</head>
<body>
    <main>
        <h1>Sesi Berakhir</h1>
        <p>Token keamanan sudah kedaluwarsa atau sesi Anda berubah. Kembali ke aplikasi untuk memuat halaman baru. Perubahan yang belum disimpan mungkin hilang.</p>
        <a href="{{ url('/home') }}">Kembali ke aplikasi</a>
        <a href="{{ url('/login') }}">Login kembali</a>
    </main>
</body>
</html>
