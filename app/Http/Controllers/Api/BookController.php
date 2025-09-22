<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Exports\BooksExport;
use App\Imports\BooksImport;
use App\Traits\DataTablesTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BookController extends Controller
{
    use DataTablesTrait;

    /**
     * Searchable columns for DataTables
     */
    private const SEARCHABLE_COLUMNS = [
        'judul',
        'pengarang',
        'penerbit',
        'kode_buku',
        'category.nama_kategori'
    ];

    /**
     * Filterable fields for DataTables
     */
    private const FILTERABLE_FIELDS = [
        'category_id' => 'category_filter',
        'judul' => 'search_title',
        'pengarang' => 'search_author'
    ];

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

    /**
     * UNIFIED DataTables method for both admin and member views
     * Supports query parameters: ?view=admin|member&category_filter=1&search_title=keyword
     */
    public function dataTables(Request $request)
    {
        $viewType = $this->getUserViewType($request);
        $books = Book::with('category')->select('books.*');

        return DataTables::of($books)
            ->addIndexColumn()
            ->addColumn('image', fn($book) => $this->getBookImageColumn($book))
            ->addColumn('title_year', fn($book) => $this->getBookTitleColumn($book))
            ->addColumn('author_publisher', fn($book) => $this->getAuthorPublisherColumn($book, $viewType))
            ->addColumn('category_name', fn($book) => $this->getCategoryBadgeColumn($book))
            ->addColumn('stock_status', fn($book) => $this->getStockStatusColumn($book))
            ->addColumn('action', fn($book) => $this->getBookActionButtons($book, $request->user(), $viewType))
            ->filter(function ($instance) use ($request) {
                // Apply search filter
                $this->applySearchFilter($instance, $request, self::SEARCHABLE_COLUMNS);

                // Apply additional filters
                $this->applyAdditionalFilters($instance, $request, self::FILTERABLE_FIELDS);
            })
            ->rawColumns(['image', 'title_year', 'author_publisher', 'category_name', 'stock_status', 'action'])
            ->make(true);
    }

    /**
     * Helper methods for DataTables columns
     */
    private function getBookImageColumn($book)
    {
        return $this->getImageColumn($book, 'path', 'judul', '50px');
    }

    private function getBookTitleColumn($book)
    {
        return '<strong>' . $book->judul . '</strong><br>' .
               '<small class="text-muted">Tahun: ' . $book->tahun . '</small>';
    }

    private function getAuthorPublisherColumn($book, $viewType)
    {
        if ($viewType === 'member') {
            return '<div>' . $book->pengarang . '<br>' .
                   '<small class="text-muted">' . $book->penerbit . '</small></div>';
        }

        return $book->pengarang . '<br><small class="text-muted">' . $book->penerbit . '</small>';
    }

    private function getCategoryBadgeColumn($book)
    {
        $categoryName = $book->category ? $book->category->nama_kategori : 'Tanpa Kategori';
        return $this->getBadgeColumn($categoryName, 'secondary');
    }

    private function getStockStatusColumn($book)
    {
        $statusClass = $book->stok > 0 ? 'success' : 'danger';
        $statusText = $book->stok > 0 ? $book->stok . ' tersedia' : 'Habis';
        return $this->getBadgeColumn($statusText, $statusClass);
    }

    private function getBookActionButtons($book, $user, $viewType)
    {
        $buttons = [
            [
                'class' => 'btn-outline-info',
                'onclick' => 'viewBook(' . $book->id . ')',
                'title' => 'Detail',
                'icon' => 'bi bi-eye',
                'id' => $book->id
            ]
        ];

        // Add admin-only buttons
        if ($user->hasRole('admin') && $viewType !== 'member') {
            $buttons[] = [
                'class' => 'btn-outline-warning',
                'onclick' => 'editBook(' . $book->id . ')',
                'title' => 'Edit',
                'icon' => 'bi bi-pencil',
                'id' => $book->id
            ];

            $buttons[] = [
                'class' => 'btn-outline-danger',
                'onclick' => 'deleteBook(' . $book->id . ', \'' . addslashes($book->judul) . '\')',
                'title' => 'Hapus',
                'icon' => 'bi bi-trash',
                'id' => $book->id
            ];
        }

        return $this->getActionButtons($buttons);
    }

    /**
     * Search books by title, author, publisher, or category
     * POST /api/book/search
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
                     ->where(function ($q) use ($query) {
                         $q->whereRaw('LOWER(judul) LIKE LOWER(?)', ['%' . $query . '%'])
                           ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ['%' . $query . '%'])
                           ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ['%' . $query . '%'])
                           ->orWhereRaw('LOWER(kode_buku) LIKE LOWER(?)', ['%' . $query . '%'])
                           ->orWhereHas('category', function ($catQuery) use ($query) {
                               $catQuery->whereRaw('LOWER(nama_kategori) LIKE LOWER(?)', ['%' . $query . '%']);
                           });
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
     * Store a new book
     * POST /api/book
     */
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

    /**
     * Display the specified book
     * GET /api/book/{id}
     */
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

    /**
     * Update the specified book
     * PUT /api/book/{id}
     */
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

        // image upload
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

    /**
     * Remove the specified book from storage
     * DELETE /api/book/{id}
     */
    public function destroy($id)
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        if ($book->path && Storage::disk('public')->exists($book->path)) {
            Storage::disk('public')->delete($book->path);
        }

        $book->delete();

        return response()->json([
            'success' => true,
            'message' => 'Buku berhasil dihapus.',
        ], 200);
    }

    /**
     * Export data buku ke Excel.
     * Endpoint: GET /api/book/export/excel
     */
    public function exportExcel()
    {
        try {
            $filename = 'data_buku_' . date('Y-m-d_His') . '.xlsx';

            return Excel::download(new BooksExport, $filename);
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
            $filename = 'data_buku_' . date('Y-m-d_His') . '.pdf';

            $pdf = Pdf::loadView('exports.books-pdf', compact('books'));

            return $pdf->download($filename);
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
        try {
            $templateData = collect([
                [
                    'kode_buku' => 'BK001',
                    'judul' => 'Contoh Judul Buku',
                    'pengarang' => 'Nama Pengarang',
                    'penerbit' => 'Nama Penerbit',
                    'tahun' => '2025',
                    'category_id' => '1',
                    'stok' => '5',
                    'path' => '',
                ],
                [
                    'kode_buku' => 'BK002',
                    'judul' => 'Contoh Judul Buku 2',
                    'pengarang' => 'Nama Pengarang 2',
                    'penerbit' => 'Nama Penerbit 2',
                    'tahun' => '2025',
                    'category_id' => '2',
                    'stok' => '3',
                    'path' => '',
                ]
            ]);

            $filename = 'template_import_buku.xlsx';

            return Excel::download(new \App\Exports\TemplateExport($templateData), $filename);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunduh template: ' . $e->getMessage(),
            ], 500);
        }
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
            $file = $request->file('file');
            $import = new BooksImport();

            Excel::import($import, $file);

            return response()->json([
                'success' => true,
                'message' => 'Import selesai',
                'summary' => [
                    'success_count' => $import->getSuccessCount(),
                    'failed_count' => $import->getFailedCount(),
                    'total_rows' => $import->getSuccessCount() + $import->getFailedCount(),
                ],
                'errors' => $import->getErrors()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengimpor data: ' . $e->getMessage(),
            ], 500);
        }
    }
}
