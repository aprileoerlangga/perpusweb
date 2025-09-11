<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::with('category')
            ->latest()
            ->filter(request(['search']))
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar data buku',
            'data'    => $books,
        ], 200);
    }

    public function dataTables()
    {
        $books = Book::with('category')->select('books.*');

        return DataTables::of($books)
            ->addIndexColumn()
            ->addColumn('image', function ($book) {
                return '<img src="' . $book->image_url . '" alt="' . $book->judul . '" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.src=\'' . asset('images/no-image.svg') . '\'">';
            })
            ->addColumn('title_year', function ($book) {
                return '<strong>' . $book->judul . '</strong><br><small class="text-muted">Tahun: ' . $book->tahun . '</small>';
            })
            ->addColumn('author_publisher', function ($book) {
                return $book->pengarang . '<br><small class="text-muted">' . $book->penerbit . '</small>';
            })
            ->addColumn('category_name', function ($book) {
                $categoryName = $book->category ? $book->category->nama_kategori : 'Tanpa Kategori';
                return '<span class="badge bg-secondary">' . $categoryName . '</span>';
            })
            ->addColumn('stock_status', function ($book) {
                $statusClass = $book->stok > 0 ? 'success' : 'danger';
                $statusText = $book->stok > 0 ? $book->stok . ' tersedia' : 'Habis';
                return '<span class="badge bg-' . $statusClass . '">' . $statusText . '</span>';
            })
            ->addColumn('action', function ($book) {
                return '
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" onclick="viewBook(' . $book->id . ')" title="Detail">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-outline-warning" onclick="editBook(' . $book->id . ')" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="deleteBook(' . $book->id . ', \'' . addslashes($book->judul) . '\')" title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                ';
            })
            ->filter(function ($instance) {
                $request = request();

                if ($request->get('search')['value']) {
                    $searchValue = $request->get('search')['value'];
                    $instance->where(function ($query) use ($searchValue) {
                        $query->whereRaw('LOWER(judul) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(kode_buku) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereHas('category', function ($q) use ($searchValue) {
                                  $q->whereRaw('LOWER(nama_kategori) LIKE LOWER(?)', ["%{$searchValue}%"]);
                              });
                    })
                    ->orderByRaw("
                        CASE
                            WHEN LOWER(judul) LIKE LOWER('{$searchValue}%') THEN 1
                            WHEN LOWER(pengarang) LIKE LOWER('{$searchValue}%') THEN 2
                            WHEN LOWER(judul) LIKE LOWER('%{$searchValue}%') THEN 3
                            WHEN LOWER(pengarang) LIKE LOWER('%{$searchValue}%') THEN 4
                            ELSE 5
                        END
                    ")
                    ->orderBy('judul', 'asc');
                }

                if ($request->get('category_filter')) {
                    $instance->where('category_id', $request->get('category_filter'));
                }

                if ($request->get('search_title')) {
                    $instance->where('judul', 'like', "%" . $request->get('search_title') . "%");
                }
                if ($request->get('search_author')) {
                    $instance->where('pengarang', 'like', "%" . $request->get('search_author') . "%");
                }
            })
            ->rawColumns(['image', 'title_year', 'author_publisher', 'category_name', 'stock_status', 'action'])
            ->make(true);
    }

    /**
     * DataTables untuk halaman member (hanya detail)
     * URL: GET /api/book/datatables/member
     * Mengembalikan data dalam format yang dipahami DataTables
     */
    public function dataTablesForMember()
    {
        $books = Book::with('category')->select('books.*');

        return DataTables::of($books)
            ->addIndexColumn()
            ->addColumn('image', function ($book) {
                $imageUrl = $book->path ? '/storage/' . $book->path : '/images/no-image.svg';
                return '<img src="' . $imageUrl . '" alt="' . $book->judul . '" class="img-thumbnail" style="width: 50px; height: 60px; object-fit: cover;" onerror="this.src=\'/images/no-image.svg\'">';
            })
            ->addColumn('title_year', function ($book) {
                return '<div>
                    <strong>' . $book->judul . '</strong><br>
                    <small class="text-muted">Pengarang: ' . $book->pengarang . '</small><br>
                    <small class="text-muted">Penerbit: ' . $book->penerbit . ' (' . $book->tahun . ')</small>
                </div>';
            })
            ->addColumn('category_name', function ($book) {
                $categoryName = $book->category ? $book->category->nama_kategori : 'Tanpa Kategori';
                return '<span class="badge bg-secondary">' . $categoryName . '</span>';
            })
            ->addColumn('stock_status', function ($book) {
                $statusClass = $book->stok > 0 ? 'success' : 'danger';
                $statusText = $book->stok > 0 ? $book->stok . ' tersedia' : 'Habis';
                return '<span class="badge bg-' . $statusClass . '">' . $statusText . '</span>';
            })
            ->addColumn('action', function ($book) {
                return '
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" onclick="viewBook(' . $book->id . ')" title="Detail">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                ';
            })
            ->filter(function ($instance) {
                $request = request();

                if ($request->get('search')['value']) {
                    $searchValue = $request->get('search')['value'];
                    $instance->where(function ($query) use ($searchValue) {
                        $query->whereRaw('LOWER(judul) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(kode_buku) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereHas('category', function ($q) use ($searchValue) {
                                  $q->whereRaw('LOWER(nama_kategori) LIKE LOWER(?)', ["%{$searchValue}%"]);
                              });
                    })

                    ->orderByRaw("
                        CASE
                            WHEN LOWER(judul) LIKE LOWER('{$searchValue}%') THEN 1
                            WHEN LOWER(pengarang) LIKE LOWER('{$searchValue}%') THEN 2
                            WHEN LOWER(judul) LIKE LOWER('%{$searchValue}%') THEN 3
                            WHEN LOWER(pengarang) LIKE LOWER('%{$searchValue}%') THEN 4
                            ELSE 5
                        END
                    ")
                    ->orderBy('judul', 'asc');
                }

                // Category filter
                if ($request->get('category_filter')) {
                    $instance->where('category_id', $request->get('category_filter'));
                }

                if ($request->get('search_title')) {
                    $instance->where('judul', 'like', "%" . $request->get('search_title') . "%");
                }
                if ($request->get('search_author')) {
                    $instance->where('pengarang', 'like', "%" . $request->get('search_author') . "%");
                }
            })
            ->rawColumns(['image', 'title_year', 'category_name', 'stock_status', 'action'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'judul'       => 'required|string|max:255',
            'slug'        => 'required|string|unique:books',
            'penerbit'    => 'required|string',
            'pengarang'   => 'required|string',
            'tahun'       => 'required|string|max:4',
            'stok'        => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $lastBook = Book::orderBy('id', 'desc')->first();
        $nextNumber = $lastBook ? intval(substr($lastBook->kode_buku, 2)) + 1 : 1;
        $kodeBuku = 'BK' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);

        $bookData = $request->except('image');
        $bookData['kode_buku'] = $kodeBuku;

        // Handle image upload
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = time() . '_' . $kodeBuku . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('books', $imageName, 'public');
            $bookData['path'] = $imagePath;
        }

        $book = Book::create($bookData);

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil ditambahkan.',
            'data'    => $book,
        ], 201);
    }

    public function show($id)
    {
        $book = Book::with('category')->find($id);

        if ($book) {
            return response()->json([
                'success' => true,
                'message' => 'Detail Buku',
                'data'    => $book,
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Buku tidak ditemukan.',
        ], 404);
    }

    public function update(Request $request, $id)
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_id' => 'required|exists:categories,id',
            'judul'       => 'required|string|max:255',
            'slug'        => 'required|string|unique:books,slug,' . $book->id,
            'penerbit'    => 'required|string',
            'pengarang'   => 'required|string',
            'tahun'       => 'required|string|max:4',
            'stok'        => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $updateData = $request->except('image');

        // Handle image upload
        if ($request->hasFile('image')) {
            if ($book->path && Storage::disk('public')->exists($book->path)) {
                Storage::disk('public')->delete($book->path);
            }

            $image = $request->file('image');
            $imageName = time() . '_' . $book->kode_buku . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('books', $imageName, 'public');
            $updateData['path'] = $imagePath;
        }

        $book->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil diperbarui.',
            'data'    => $book,
        ], 200);
    }

    public function destroy($id)
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dihapus.',
        ], 200);
    }

    /**
     * Menampilkan buku berdasarkan kategori.
     * Endpoint: GET /api/books/category/{category}
     */
    public function byCategory($categoryId)
    {
        $books = Book::with('category')
                     ->where('category_id', $categoryId)
                     ->latest()
                     ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar buku berdasarkan kategori',
            'data' => $books,
        ], 200);
    }

    /**
     * Pencarian buku berdasarkan judul, pengarang, atau penerbit.
     * Endpoint: POST /api/book/search
     */
    public function search(Request $request)
    {
        $query = $request->input('query', '');


        if (empty(trim($query))) {
            return response()->json([
                'success' => false,
                'message' => 'Query pencarian tidak boleh kosong',
                'data' => [],
                'query' => $query,
            ], 400);
        }

        $books = Book::with(['category'])
                     ->whereRaw('LOWER(judul) LIKE LOWER(?)', ['%' . $query . '%'])
                     ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ['%' . $query . '%'])
                     ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ['%' . $query . '%'])
                     ->orWhereRaw('LOWER(kode_buku) LIKE LOWER(?)', ['%' . $query . '%'])
                     ->orWhereHas('category', function ($q) use ($query) {
                         $q->whereRaw('LOWER(nama_kategori) LIKE LOWER(?)', ['%' . $query . '%']);
                     })
                     ->orderBy('judul')
                     ->get();

        $books = $books->map(function ($book) {
            $book->image_url = $book->path ? asset('storage/' . $book->path) : asset('images/no-image.svg');
            return $book;
        });

        return response()->json([
            'success' => true,
            'message' => 'Hasil pencarian buku',
            'data' => $books,
            'query' => $query,
            'count' => $books->count(),
        ], 200);
    }

    /**
     * Export data buku ke Excel.
     * Endpoint: GET /api/book/export/excel
     */
    public function exportExcel()
    {
        try {
            $books = Book::with('category')->get();

            $exportData = $books->map(function ($book) {
                return [
                    'Kode Buku' => $book->kode_buku,
                    'Judul' => $book->judul,
                    'Pengarang' => $book->pengarang,
                    'Penerbit' => $book->penerbit,
                    'Tahun' => $book->tahun,
                    'Kategori' => $book->category->nama_kategori ?? '',
                    'Stok' => $book->stok,
                    'Path' => $book->path ?? '',
                    'Tanggal Dibuat' => $book->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Data buku berhasil diekspor',
                'data' => $exportData,
                'filename' => 'data_buku_' . date('Y-m-d_His') . '.xlsx',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengekspor data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Export data buku ke PDF.
     * Endpoint: GET /api/book/export/pdf
     */
    public function exportPdf()
    {
        try {
            $books = Book::with('category')->get();

            return response()->json([
                'success' => true,
                'message' => 'Data buku berhasil diekspor ke PDF',
                'data' => $books,
                'filename' => 'data_buku_' . date('Y-m-d_His') . '.pdf',
                'meta' => [
                    'total_buku' => $books->count(),
                    'tanggal_export' => date('Y-m-d H:i:s'),
                    'exported_by' => Auth::user()->name,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengekspor PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Download template Excel untuk import buku.
     * Endpoint: GET /api/book/download/template
     */
    public function downloadTemplate()
    {
        $template = [
            [
                'kode_buku' => 'BK001',
                'judul' => 'Contoh Judul Buku',
                'pengarang' => 'Nama Pengarang',
                'penerbit' => 'Nama Penerbit',
                'tahun' => '2025',
                'category_id' => '1',
                'stok' => '5',
                'path' => 'path/to/book1.pdf',
            ],
            [
                'kode_buku' => 'BK002',
                'judul' => 'Contoh Judul Buku 2',
                'pengarang' => 'Nama Pengarang 2',
                'penerbit' => 'Nama Penerbit 2',
                'tahun' => '2025',
                'category_id' => '2',
                'stok' => '3',
                'path' => 'path/to/book2.pdf',
            ]
        ];

        return response()->json([
            'success' => true,
            'message' => 'Template import buku',
            'template' => $template,
            'filename' => 'template_import_buku.xlsx',
            'instructions' => [
                'Isi data sesuai dengan kolom yang tersedia',
                'category_id harus sesuai dengan ID kategori yang ada',
                'kode_buku harus unik (tidak boleh sama)',
                'Pastikan format tahun berupa angka 4 digit',
                'Stok harus berupa angka positif',
                'Path bersifat opsional, bisa diisi dengan lokasi file buku digital'
            ]
        ], 200);
    }

    /**
     * Import data buku dari Excel.
     * Endpoint: POST /api/book/import/excel
     */
    public function importExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx,xls|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $importData = $request->input('data', []);

            $successCount = 0;
            $failedCount = 0;
            $errors = [];

            foreach ($importData as $index => $row) {
                try {
                    $rowValidator = Validator::make($row, [
                        'kode_buku' => 'required|string|unique:books',
                        'judul' => 'required|string|max:255',
                        'pengarang' => 'required|string',
                        'penerbit' => 'required|string',
                        'tahun' => 'required|string|max:4',
                        'category_id' => 'required|exists:categories,id',
                        'stok' => 'required|integer|min:0',
                        'path' => 'nullable|string',
                    ]);

                    if ($rowValidator->fails()) {
                        $failedCount++;
                        $errors[] = [
                            'row' => $index + 1,
                            'errors' => $rowValidator->errors()
                        ];
                        continue;
                    }

                    Book::create([
                        'kode_buku' => $row['kode_buku'],
                        'category_id' => $row['category_id'],
                        'judul' => $row['judul'],
                        'slug' => Str::slug($row['judul']),
                        'pengarang' => $row['pengarang'],
                        'penerbit' => $row['penerbit'],
                        'tahun' => $row['tahun'],
                        'stok' => $row['stok'],
                        'path' => $row['path'] ?? null,
                    ]);

                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = [
                        'row' => $index + 1,
                        'errors' => [$e->getMessage()]
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Import selesai',
                'summary' => [
                    'total_rows' => count($importData),
                    'success_count' => $successCount,
                    'failed_count' => $failedCount,
                ],
                'errors' => $errors
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor data: ' . $e->getMessage(),
            ], 500);
        }
    }
}
