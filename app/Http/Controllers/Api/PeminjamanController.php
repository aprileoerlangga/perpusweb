<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PeminjamanController extends Controller
{
    public function index()
    {
        $peminjaman = Peminjaman::with('book', 'member')
                                ->latest()
                                ->filter(request(['status']))
                                ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar data peminjaman',
            'data'    => $peminjaman,
        ], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_buku' => 'required|exists:books,id',
        ]);
        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $memberId = Auth::id();
        $bookId = $request->id_buku;
        $book = Book::find($bookId);

        if ($book->stok <= 0) {
            return response()->json(['success' => false, 'message' => 'Stok buku habis.'], 400);
        }

        $existingPeminjaman = Peminjaman::where('id_buku', $bookId)
                                        ->where('id_member', $memberId)
                                        ->where('status', 'DIPINJAM')
                                        ->first();
        if ($existingPeminjaman) {
            return response()->json(['success' => false, 'message' => 'Anda sudah meminjam buku ini.'], 400);
        }

        try {
            DB::beginTransaction();
            $book->decrement('stok');
            $peminjaman = Peminjaman::create([
                'id_buku'               => $bookId,
                'id_member'             => $memberId,
                'tanggal_peminjaman'    => Carbon::now(),
                'tanggal_pengembalian'  => Carbon::now()->addDays(7),
                'status'                => 'DIPINJAM',
            ]);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dipinjam.',
                'data'    => $peminjaman,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal meminjam buku: ' . $e->getMessage()], 500);
        }
    }

    public function kembalikan(Peminjaman $peminjaman)
    {
        if ($peminjaman->id_member !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($peminjaman->status === 'DIKEMBALIKAN') {
            return response()->json(['success' => false, 'message' => 'Buku ini sudah dikembalikan.'], 400);
        }

        try {
            DB::beginTransaction();
            $peminjaman->update([
                'status'                => 'DIKEMBALIKAN',
                'tanggal_dikembalikan'  => Carbon::now(),
            ]);
            $peminjaman->book->increment('stok');
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dikembalikan.',
                'data'    => $peminjaman,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal mengembalikan buku: ' . $e->getMessage()], 500);
        }
    }
}
