<?php

namespace App\Exports;

use App\Models\Book;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class BooksExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public function collection()
    {
        return Book::with('category')->get();
    }

    public function headings(): array
    {
        return [
            'Kode Buku',
            'Judul',
            'Pengarang',
            'Penerbit',
            'Tahun',
            'Kategori',
            'Stok',
            'Path',
            'Tanggal Dibuat',
        ];
    }

    public function map($book): array
    {
        return [
            $book->kode_buku,
            $book->judul,
            $book->pengarang,
            $book->penerbit,
            $book->tahun,
            $book->category->nama_kategori ?? '',
            $book->stok,
            $book->path ?? '',
            $book->created_at->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
