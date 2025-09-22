<?php

namespace App\Imports;

use App\Models\Book;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class BooksImport implements ToCollection, WithHeadingRow
{
    private $successCount = 0;
    private $failedCount = 0;
    private $errors = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            try {
                $data = [
                    'kode_buku' => $row['kode_buku'] ?? '',
                    'judul' => $row['judul'] ?? '',
                    'pengarang' => $row['pengarang'] ?? '',
                    'penerbit' => $row['penerbit'] ?? '',
                    'tahun' => $row['tahun'] ?? '',
                    'category_id' => $row['category_id'] ?? '',
                    'stok' => $row['stok'] ?? 0,
                    'path' => $row['path'] ?? null,
                ];

                $validator = Validator::make($data, [
                    'kode_buku' => 'required|string|unique:books',
                    'judul' => 'required|string|max:255',
                    'pengarang' => 'required|string',
                    'penerbit' => 'required|string',
                    'tahun' => 'required|string|max:4',
                    'category_id' => 'required|exists:categories,id',
                    'stok' => 'required|integer|min:0',
                    'path' => 'nullable|string',
                ]);

                if ($validator->fails()) {
                    $this->failedCount++;
                    $this->errors[] = [
                        'row' => $index + 2, // +2 because index starts from 0 and we have header row
                        'errors' => $validator->errors()->all()
                    ];
                    continue;
                }

                Book::create([
                    'kode_buku' => $data['kode_buku'],
                    'category_id' => $data['category_id'],
                    'judul' => $data['judul'],
                    'slug' => Str::slug($data['judul']),
                    'pengarang' => $data['pengarang'],
                    'penerbit' => $data['penerbit'],
                    'tahun' => $data['tahun'],
                    'stok' => $data['stok'],
                    'path' => $data['path'],
                ]);

                $this->successCount++;
            } catch (\Exception $e) {
                $this->failedCount++;
                $this->errors[] = [
                    'row' => $index + 2,
                    'errors' => [$e->getMessage()]
                ];
            }
        }
    }

    public function getSuccessCount()
    {
        return $this->successCount;
    }

    public function getFailedCount()
    {
        return $this->failedCount;
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
