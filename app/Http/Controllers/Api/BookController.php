<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::with('category')->latest()->filter(request(['search']))->get();
        return response()->json([
            'success' => true,
            'message' => 'Daftar data buku',
            'data'    => $books,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_buku'   => 'required|string|unique:books',
            'category_id' => 'required|exists:categories,id',
            'judul'       => 'required|string|max:255',
            'slug'        => 'required|string|unique:books',
            'pengarang'   => 'required|string',
            'tahun'       => 'required|string|max:4',
            'stok'        => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $book = Book::create($request->all());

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
            'kode_buku'   => 'required|string|unique:books,kode_buku,' . $book->id,
            'category_id' => 'required|exists:categories,id',
            'judul'       => 'required|string|max:255',
            'slug'        => 'required|string|unique:books,slug,' . $book->id,
            'pengarang'   => 'required|string',
            'tahun'       => 'required|string|max:4',
            'stok'        => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $book->update($request->all());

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
}
