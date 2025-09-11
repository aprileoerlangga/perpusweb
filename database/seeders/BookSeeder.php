<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $books = [
            [
                'kode_buku' => 'PRG001',
                'judul' => 'Laravel: From Beginner to Advanced',
                'pengarang' => 'John Doe',
                'penerbit' => 'Tech Publisher',
                'tahun' => '2024',
                'stok' => 5,
                'category' => 'Programming'
            ],
            [
                'kode_buku' => 'PRG002',
                'judul' => 'JavaScript: The Complete Guide',
                'pengarang' => 'Jane Smith',
                'penerbit' => 'Code Books',
                'tahun' => '2024',
                'stok' => 3,
                'category' => 'Programming'
            ],
            [
                'kode_buku' => 'DB001',
                'judul' => 'MySQL Database Design',
                'pengarang' => 'Bob Wilson',
                'penerbit' => 'Data Press',
                'tahun' => '2023',
                'stok' => 4,
                'category' => 'Database'
            ],
            [
                'kode_buku' => 'WEB001',
                'judul' => 'Modern Web Development with Vue.js',
                'pengarang' => 'Alice Johnson',
                'penerbit' => 'Web Publisher',
                'tahun' => '2024',
                'stok' => 2,
                'category' => 'Web Development'
            ],
            [
                'kode_buku' => 'MOB001',
                'judul' => 'Flutter Mobile App Development',
                'pengarang' => 'Charlie Brown',
                'penerbit' => 'Mobile Press',
                'tahun' => '2024',
                'stok' => 6,
                'category' => 'Mobile Development'
            ]
        ];

        foreach ($books as $bookData) {
            $category = Category::where('nama_kategori', $bookData['category'])->first();

            if ($category) {
                Book::create([
                    'kode_buku' => $bookData['kode_buku'],
                    'category_id' => $category->id,
                    'judul' => $bookData['judul'],
                    'slug' => Str::slug($bookData['judul']),
                    'pengarang' => $bookData['pengarang'],
                    'penerbit' => $bookData['penerbit'],
                    'tahun' => $bookData['tahun'],
                    'stok' => $bookData['stok'],
                ]);
            }
        }
    }
}
