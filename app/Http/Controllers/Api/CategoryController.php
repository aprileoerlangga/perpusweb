<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Traits\DataTablesTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class CategoryController extends Controller
{
    use DataTablesTrait;

    /**
     * Searchable columns for DataTables
     */
    private const SEARCHABLE_COLUMNS = [
        'nama_kategori'
    ];

    /**
     * Display a listing of all categories
     * GET /api/category
     */
    public function index()
    {
        $categories = Category::latest()->filter(request(['search']))->get();
        return response()->json([
            'success' => true,
            'message' => 'Daftar data kategori',
            'data'    => $categories
        ], 200);
    }

    /**
     * Store a newly created category
     * POST /api/category
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255|unique:categories,nama_kategori',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $category = Category::create(['nama_kategori' => $request->nama]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category
        ], 201);
    }

    /**
     * Display the specified category
     * GET /api/category/{id}
     */
    public function show($id)
    {
        // Validate that id is numeric
        if (!is_numeric($id)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid category ID format.',
            ], 400);
        }

        $category = Category::find($id);

        if ($category) {
            return response()->json([
                'success' => true,
                'message' => 'Detail Kategori',
                'data'    => $category
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Kategori tidak ditemukan.',
        ], 404);
    }

    /**
     * Update the specified category
     * PUT /api/category/{id}
     */
    public function update(Request $request, $id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama' => 'required|string|max:255|unique:categories,nama_kategori,' . $id,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $category->update(['nama_kategori' => $request->nama]);

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category
        ], 200);
    }

    /**
     * DataTables endpoint for categories
     * GET /api/category/datatables
     */
    public function dataTables(Request $request)
    {
        try {
            $query = Category::with(['books' => function($q) {
                $q->select('id', 'category_id');
            }]);

            // Apply search filter if provided
            if ($request->filled('search')) {
                $searchTerm = $request->search;
                $query->where('nama_kategori', 'LIKE', '%' . $searchTerm . '%');
            }

            $categories = $query->latest()->get();

            $data = $categories->map(function ($category, $index) {
                return [
                    'DT_RowId' => 'category_' . $category->id,
                    'no' => $index + 1,
                    'id' => $category->id,
                    'nama_kategori' => $category->nama_kategori,
                    'books_count' => $category->books->count(),
                    'actions' => $this->getCategoryActionButtons($category)
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'recordsTotal' => Category::count(),
                'recordsFiltered' => $categories->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Error in CategoryController@dataTables: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error loading categories data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate action buttons for category
     */
    private function getCategoryActionButtons($category)
    {
        return '
            <button class="btn btn-sm btn-outline-warning me-1" onclick="editCategory(' . $category->id . ', \'' . addslashes($category->nama_kategori) . '\')" title="Edit">
                <i class="bi bi-pencil"></i>
            </button>
            <button class="btn btn-sm btn-outline-danger" onclick="deleteCategory(' . $category->id . ', \'' . addslashes($category->nama_kategori) . '\')" title="Hapus">
                <i class="bi bi-trash"></i>
            </button>
        ';
    }

    /**
     * Remove the specified category from storage
     * DELETE /api/category/{id}
     */
    public function destroy($id)
    {
        $category = Category::find($id);

        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404);
        }

        if ($category->books()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih memiliki buku terkait.'
            ], 422);
        }

        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori berhasil dihapus.'
        ], 200);
    }
}
