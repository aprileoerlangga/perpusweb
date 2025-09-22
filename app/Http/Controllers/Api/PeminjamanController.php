<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Peminjaman;
use App\Models\User;
use App\Traits\DataTablesTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class PeminjamanController extends Controller
{
    use DataTablesTrait;

    /**
     * Searchable columns for DataTables
     */
    private const SEARCHABLE_COLUMNS = [
        'book.judul',
        'book.pengarang',
        'member.name',
        'member.email',
        'status'
    ];

    /**
     * Filterable fields for DataTables
     */
    private const FILTERABLE_FIELDS = [
        'status' => 'status',
        'id_member' => 'member_id',
        'id_buku' => 'book_id'
    ];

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

    /**
     * UNIFIED DataTables method for both admin and member views
     * Supports query parameters: ?view=admin|member&status=PENDING&filter=overdue
     */
    public function dataTables(Request $request)
    {
        $viewType = $this->getUserViewType($request);
        $statusFilter = $request->get('status');

        $query = Peminjaman::with(['book.category', 'member'])->select('peminjamen.*');

        // Apply view-based filtering
        if ($viewType === 'member') {
            $query->where('id_member', Auth::id());
        }

        // Apply basic status filtering (but not TERLAMBAT since it's calculated)
        if ($statusFilter && $statusFilter !== 'all' && $statusFilter !== '' && $statusFilter !== 'TERLAMBAT') {
            $query->where('status', strtoupper($statusFilter));
        }

        $dataTable = DataTables::eloquent($query)
            ->addColumn('book_cover', fn($peminjaman) => $this->getBookCoverColumn($peminjaman))
            ->addColumn('book_title', fn($peminjaman) => $this->getBookTitleColumn($peminjaman))
            ->addColumn('member_name', fn($peminjaman) => $this->getMemberNameColumn($peminjaman, $viewType))
            ->addColumn('status_badge', fn($peminjaman) => $this->getPeminjamanStatusBadge($peminjaman))
            ->addColumn('actual_status', fn($peminjaman) => $this->getActualStatus($peminjaman))
            ->addColumn('action', fn($peminjaman) => $this->getPeminjamanActionButtons($peminjaman, $request->user(), $viewType))
            ->editColumn('tanggal_peminjaman', fn($peminjaman) => Carbon::parse($peminjaman->tanggal_peminjaman)->format('d/m/Y'))
            ->editColumn('tanggal_pengembalian', fn($peminjaman) => Carbon::parse($peminjaman->tanggal_pengembalian)->format('d/m/Y'))
            ->filter(function ($instance) use ($request) {
                $this->applySearchFilter($instance, $request, self::SEARCHABLE_COLUMNS);
                $this->applyAdditionalFilters($instance, $request, self::FILTERABLE_FIELDS);
            })
            ->rawColumns(['book_cover', 'book_title', 'member_name', 'status_badge', 'action']);

        // Apply post-processing filter for TERLAMBAT status
        if ($statusFilter === 'TERLAMBAT') {
            $dataTable->filter(function($query) {
                $query->where('status', 'DIPINJAM')
                      ->where('tanggal_pengembalian', '<', Carbon::now()->format('Y-m-d'));
            });
        }

        return $dataTable->make(true);
    }

    /**
     * Helper methods for DataTables columns
     */
    private function getBookCoverColumn($peminjaman)
    {
        if ($peminjaman->book && $peminjaman->book->path) {
            $imagePath = asset('storage/' . $peminjaman->book->path);
        } else {
            $imagePath = asset('images/no-image.svg');
        }

        return $this->getImageColumn($peminjaman->book, 'path', 'judul', '50px');
    }

    private function getBookTitleColumn($peminjaman)
    {
        $title = $peminjaman->book?->judul ?? '-';
        $author = $peminjaman->book?->pengarang ?? '';
        $category = $peminjaman->book?->category?->nama_kategori ?? '';

        return "<div>
            <strong>{$title}</strong><br>
            <small class=\"text-muted\">
                <i class=\"fas fa-user\"></i> {$author}<br>
                <i class=\"fas fa-tag\"></i> {$category}
            </small>
        </div>";
    }

    private function getMemberNameColumn($peminjaman, $viewType)
    {
        if ($viewType === 'member') {
            return '';
        }

        $name = $peminjaman->member?->name ?? '-';
        $email = $peminjaman->member?->email ?? '';

        return "<div>
            <strong>{$name}</strong><br>
            <small class=\"text-muted\">
                <i class=\"fas fa-envelope\"></i> {$email}
            </small>
        </div>";
    }

    /**
     * Get actual status for filtering purposes
     */
    private function getActualStatus($peminjaman)
    {
        $actualStatus = $peminjaman->status;

        // Check if the loan is overdue
        if ($peminjaman->status === 'DIPINJAM') {
            $returnDate = Carbon::parse($peminjaman->tanggal_pengembalian);
            $today = Carbon::now();

            if ($returnDate->isBefore($today->startOfDay())) {
                $actualStatus = 'TERLAMBAT';
            }
        }

        return $actualStatus;
    }

    private function getPeminjamanStatusBadge($peminjaman)
    {
        $displayStatus = $peminjaman->status;

        // Check if the loan is overdue - override status display
        if ($peminjaman->status === 'DIPINJAM') {
            $returnDate = Carbon::parse($peminjaman->tanggal_pengembalian);
            $today = Carbon::now();

            if ($returnDate->isBefore($today->startOfDay())) {
                $displayStatus = 'TERLAMBAT';
            }
        }

        $statusClasses = [
            'DIPINJAM' => 'warning',
            'DIKEMBALIKAN' => 'success',
            'TERLAMBAT' => 'danger',
            'PENDING' => 'info',
            'DITOLAK' => 'danger',
        ];

        $statusLabels = [
            'DIPINJAM' => '📖 Dipinjam',
            'DIKEMBALIKAN' => '✅ Dikembalikan',
            'TERLAMBAT' => '🚨 Terlambat',
            'PENDING' => '🕐 Pending',
            'DITOLAK' => '❌ Ditolak',
        ];

        $badgeClass = $statusClasses[$displayStatus] ?? 'secondary';
        $badgeLabel = $statusLabels[$displayStatus] ?? $displayStatus;

        return '<span class="badge bg-' . $badgeClass . '">' . $badgeLabel . '</span>';
    }

    private function getPeminjamanActionButtons($peminjaman, $user, $viewType)
    {
        $buttons = [];

        // View detail button - available for all
        $buttons[] = [
            'class' => 'btn-outline-info',
            'onclick' => 'viewPeminjamanDetail(' . $peminjaman->id . ')',
            'title' => 'Detail',
            'icon' => 'bi bi-eye',
            'id' => $peminjaman->id
        ];

        // Admin-only actions
        if ($user->hasRole('admin') && $viewType !== 'member') {
            if ($peminjaman->status === 'PENDING') {
                $buttons[] = [
                    'class' => 'btn-outline-success',
                    'onclick' => 'approvePeminjaman(' . $peminjaman->id . ')',
                    'title' => 'Setujui',
                    'icon' => 'bi bi-check-lg',
                    'id' => $peminjaman->id
                ];

                $buttons[] = [
                    'class' => 'btn-outline-danger',
                    'onclick' => 'rejectPeminjaman(' . $peminjaman->id . ')',
                    'title' => 'Tolak',
                    'icon' => 'bi bi-x-lg',
                    'id' => $peminjaman->id
                ];
            }
        }

        return $this->getActionButtons($buttons);
    }

    /**
     * Get member's borrowing history
     * GET /api/peminjaman
     */
    public function myPeminjaman()
    {
        $peminjaman = Peminjaman::with('book', 'member')
                                ->where('id_member', Auth::id())
                                ->latest()
                                ->filter(request(['status']))
                                ->get();

        return response()->json([
            'success' => true,
            'message' => 'Riwayat peminjaman Anda',
            'data'    => $peminjaman,
        ], 200);
    }

    /**
     * Request borrowing a book (Member only)
     * POST /api/peminjaman/book/{bukuId}
     */
    public function pinjamBuku(Request $request, $bukuId)
    {
        $validator = Validator::make($request->all(), [
            'tanggal_peminjaman' => 'required|date|after_or_equal:today',
            'tanggal_pengembalian' => 'required|date|after:tanggal_peminjaman|before_or_equal:' . Carbon::now()->addDays(30)->format('Y-m-d'),
        ], [
            'tanggal_peminjaman.required' => 'Tanggal peminjaman harus diisi.',
            'tanggal_peminjaman.after_or_equal' => 'Tanggal peminjaman tidak boleh sebelum hari ini.',
            'tanggal_pengembalian.required' => 'Tanggal pengembalian harus diisi.',
            'tanggal_pengembalian.after' => 'Tanggal pengembalian harus setelah tanggal peminjaman.',
            'tanggal_pengembalian.before_or_equal' => 'Maksimal peminjaman 30 hari dari sekarang.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $book = Book::find($bukuId);

        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Buku tidak ditemukan.'], 404);
        }

        if (!$book->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak tersedia untuk dipinjam. Stok tersedia: ' . $book->getAvailableStock()
            ], 400);
        }

        $memberId = Auth::id();

        if ($book->isCurrentlyBorrowedBy($memberId)) {
            return response()->json(['success' => false, 'message' => 'Anda sudah meminjam buku ini.'], 400);
        }

        $tanggalPeminjaman = Carbon::parse($request->tanggal_peminjaman);
        $tanggalPengembalian = Carbon::parse($request->tanggal_pengembalian);
        $durasi = $tanggalPeminjaman->diffInDays($tanggalPengembalian);

        if ($durasi > 30) {
            return response()->json(['success' => false, 'message' => 'Durasi peminjaman maksimal 30 hari.'], 400);
        }

        try {
            DB::beginTransaction();

            $peminjaman = Peminjaman::create([
                'id_buku'               => $bukuId,
                'id_member'             => $memberId,
                'tanggal_peminjaman'    => $tanggalPeminjaman->format('Y-m-d'),
                'tanggal_pengembalian'  => $tanggalPengembalian->format('Y-m-d'),
                'status'                => 'PENDING',
            ]);


            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Permohonan peminjaman berhasil diajukan. Menunggu persetujuan admin.',
                'data'    => $peminjaman->load(['book', 'member']),
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal mengajukan peminjaman: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Menampilkan detail peminjaman berdasarkan ID.
     * Endpoint: GET /api/peminjaman/show/{id}
     */
    public function show($id)
    {
        $peminjaman = Peminjaman::with(['book.category', 'member'])->find($id);

        if (!$peminjaman) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan.',
            ], 404);
        }

        if (Auth::id() !== $peminjaman->id_member) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        if ($peminjaman->book) {
            $peminjaman->book->image_url = $peminjaman->book->path
                ? '/storage/' . $peminjaman->book->path
                : '/images/no-image.svg';
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail peminjaman',
            'data' => $peminjaman,
        ], 200);
    }

    /**
     * Menampilkan detail peminjaman untuk admin (tanpa pembatasan access).
     * Endpoint: GET /api/peminjaman/admin/show/{id}
     */
    public function showForAdmin($id)
    {
        $peminjaman = Peminjaman::with(['book.category', 'member'])->find($id);

        if (!$peminjaman) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail peminjaman',
            'data' => $peminjaman,
        ], 200);
    }

    /**
     * Accept peminjaman buku (Admin only).
     * Endpoint: POST /api/peminjaman/book/{id}/accept
     */
    public function acceptPeminjamanBuku($id)
    {
        $peminjaman = Peminjaman::with(['book', 'member'])->find($id);

        if (!$peminjaman) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan.',
            ], 404);
        }

        if ($peminjaman->status !== 'PENDING') {
            return response()->json([
                'success' => false,
                'message' => 'Peminjaman ini sudah diproses atau tidak dalam status pending.',
            ], 400);
        }

        if (!$peminjaman->book->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Buku tidak lagi tersedia. Stok tersedia: ' . $peminjaman->book->getAvailableStock(),
            ], 400);
        }

        try {
            DB::beginTransaction();

            $peminjaman->update(['status' => 'DIPINJAM']);
            $peminjaman->book->decrement('stok');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Peminjaman berhasil diterima.',
                'data' => $peminjaman->fresh(['book', 'member']),
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menerima peminjaman: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reject peminjaman buku (Admin only).
     * Endpoint: POST /api/peminjaman/book/{id}/reject
     */
    public function rejectPeminjamanBuku($id)
    {
        $peminjaman = Peminjaman::with(['book', 'member'])->find($id);

        if (!$peminjaman) {
            return response()->json([
                'success' => false,
                'message' => 'Data peminjaman tidak ditemukan.',
            ], 404);
        }

        if ($peminjaman->status !== 'PENDING') {
            return response()->json([
                'success' => false,
                'message' => 'Peminjaman ini sudah diproses atau tidak dalam status pending.',
            ], 400);
        }

        $peminjaman->update(['status' => 'DITOLAK']);

        return response()->json([
            'success' => true,
            'message' => 'Peminjaman berhasil ditolak.',
            'data' => $peminjaman,
        ], 200);
    }

    /**
     * Mengembalikan buku yang dipinjam
     * URL: PUT /api/peminjaman/{id}/return
     */
    public function kembalikan($id)
    {
        $peminjaman = Peminjaman::find($id);

        if (!$peminjaman) {
            return response()->json(['success' => false, 'message' => 'Data peminjaman tidak ditemukan.'], 404);
        }

        if ($peminjaman->id_member !== Auth::id()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($peminjaman->status === 'DIKEMBALIKAN') {
            return response()->json(['success' => false, 'message' => 'Buku ini sudah dikembalikan.'], 400);
        }

        try {
            DB::transaction(function () use ($peminjaman) {
                $peminjaman->update([
                    'status' => 'DIKEMBALIKAN',
                    'tanggal_dikembalikan' => Carbon::now(),
                ]);

                $peminjaman->book->increment('stok');
            });

            return response()->json([
                'success' => true,
                'message' => 'Buku berhasil dikembalikan.',
                'data' => $peminjaman,
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal mengembalikan buku: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Menampilkan statistik untuk dashboard admin.
     * Endpoint: GET /api/dashboard/stats
     */
    public function dashboardStats()
    {
        $totalBuku = Book::count();
        $totalMember = User::role('member')->count();
        $totalPeminjaman = Peminjaman::count();
        $bukuDipinjam = Peminjaman::where('status', 'DIPINJAM')->count();
        $bukuDikembalikan = Peminjaman::where('status', 'DIKEMBALIKAN')->count();
        $bukuPending = Peminjaman::where('status', 'PENDING')->count();
        $bukuDitolak = Peminjaman::where('status', 'DITOLAK')->count();
        $bukuTersedia = Book::sum('stok');

        // Buku terlambat: status DIPINJAM dan tanggal pengembalian sudah lewat
        $bukuTerlambat = Peminjaman::where('status', 'DIPINJAM')
                                  ->where('tanggal_pengembalian', '<', Carbon::now()->format('Y-m-d'))
                                  ->count();

        return response()->json([
            'success' => true,
            'message' => 'Statistik dashboard',
            'data' => [
                'total_buku' => $totalBuku,
                'total_member' => $totalMember,
                'total_peminjaman' => $totalPeminjaman,
                'buku_dipinjam' => $bukuDipinjam,
                'buku_dikembalikan' => $bukuDikembalikan,
                'buku_pending' => $bukuPending,
                'buku_ditolak' => $bukuDitolak,
                'buku_tersedia' => $bukuTersedia,
                'buku_terlambat' => $bukuTerlambat,
            ],
        ], 200);
    }

    /**
     * Menampilkan laporan peminjaman untuk admin.
     * Endpoint: GET /api/laporan/peminjaman
     */
    public function laporanPeminjaman(Request $request)
    {
        $query = Peminjaman::with(['book', 'member']);

        if ($request->has('tanggal_mulai') && $request->has('tanggal_selesai')) {
            $query->whereBetween('tanggal_peminjaman', [
                $request->tanggal_mulai,
                $request->tanggal_selesai
            ]);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $peminjaman = $query->latest()->get();

        return response()->json([
            'success' => true,
            'message' => 'Laporan peminjaman',
            'data' => $peminjaman,
            'total' => $peminjaman->count(),
        ], 200);
    }
}
