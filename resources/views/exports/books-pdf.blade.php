<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Data Buku - {{ date('Y-m-d H:i:s') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .subtitle {
            font-size: 14px;
            color: #666;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 10px;
            color: #666;
        }
        .no {
            text-align: center;
            width: 30px;
        }
        .center {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">LAPORAN DATA BUKU</div>
        <div class="subtitle">Sistem Perpustakaan Digital</div>
        <div class="subtitle">Tanggal Export: {{ date('d/m/Y H:i:s') }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="no">No</th>
                <th>Kode Buku</th>
                <th>Judul</th>
                <th>Pengarang</th>
                <th>Penerbit</th>
                <th class="center">Tahun</th>
                <th>Kategori</th>
                <th class="center">Stok</th>
            </tr>
        </thead>
        <tbody>
            @forelse($books as $index => $book)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $book->kode_buku }}</td>
                <td>{{ $book->judul }}</td>
                <td>{{ $book->pengarang }}</td>
                <td>{{ $book->penerbit }}</td>
                <td class="center">{{ $book->tahun }}</td>
                <td>{{ $book->category->nama_kategori ?? '-' }}</td>
                <td class="center">{{ $book->stok }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="center">Tidak ada data buku</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Total Buku: {{ $books->count() }} | Diekspor oleh: {{ Auth::user()->name ?? 'System' }}</p>
    </div>
</body>
</html>
