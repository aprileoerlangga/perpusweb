<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Peminjaman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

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

    public function dataTables(Request $request)
    {
        $query = Peminjaman::with(['book', 'member'])->select('peminjamen.*');

        return DataTables::eloquent($query)
            ->addColumn('book_cover', function ($peminjaman) {
                if ($peminjaman->book && $peminjaman->book->path) {
                    $imagePath = asset('storage/' . $peminjaman->book->path);
                } else {
                    $imagePath = asset('images/no-image.svg');
                }
                return "<img src=\"{$imagePath}\" alt=\"Cover\" class=\"img-thumbnail\" style=\"width: 50px; height: 60px; object-fit: cover;\" onerror=\"this.src='" . asset('images/no-image.svg') . "'\">";
            })
            ->addColumn('book_title', function ($peminjaman) {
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
            })
            ->addColumn('member_name', function ($peminjaman) {
                $name = $peminjaman->member?->name ?? '-';
                $email = $peminjaman->member?->email ?? '';

                return "<div>
                    <strong>{$name}</strong><br>
                    <small class=\"text-muted\">
                        <i class=\"fas fa-envelope\"></i> {$email}
                    </small>
                </div>";
            })
            ->addColumn('status_badge', function ($peminjaman) {
                $class = match($peminjaman->status) {
                    'DIPINJAM' => 'warning',
                    'DIKEMBALIKAN' => 'success',
                    'TERLAMBAT' => 'danger',
                    'PENDING' => 'info',
                    'DITOLAK' => 'danger',
                    default => 'secondary'
                };
                return "<span class=\"badge bg-{$class}\">{$peminjaman->status}</span>";
            })
            ->addColumn('action', function ($peminjaman) {
                $actions = '<div class="btn-group btn-group-sm">';

                // Detail button - always available
                $actions .= '<button class="btn btn-outline-info" onclick="viewPeminjamanDetail(' . $peminjaman->id . ')" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>';

                // Status-specific actions
                if ($peminjaman->status === 'PENDING') {
                    $actions .= '<button class="btn btn-outline-success" onclick="approvePeminjaman(' . $peminjaman->id . ')" title="Setujui">
                                    <i class="bi bi-check-lg"></i>
                                </button>';
                    $actions .= '<button class="btn btn-outline-danger" onclick="rejectPeminjaman(' . $peminjaman->id . ')" title="Tolak">
                                    <i class="bi bi-x-lg"></i>
                                </button>';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->editColumn('tanggal_peminjaman', function ($peminjaman) {
                return Carbon::parse($peminjaman->tanggal_peminjaman)->format('d/m/Y');
            })
            ->editColumn('tanggal_pengembalian', function ($peminjaman) {
                return Carbon::parse($peminjaman->tanggal_pengembalian)->format('d/m/Y');
            })
            ->filter(function ($instance) {
                $request = request();

                if ($request->get('search')['value']) {
                    $searchValue = $request->get('search')['value'];

                    $instance->where(function ($q) use ($searchValue) {
                        $q->whereHas('book', function ($bookQuery) use ($searchValue) {
                            $bookQuery->where(function ($bq) use ($searchValue) {
                                $bq->whereRaw('LOWER(judul) LIKE LOWER(?)', ["%{$searchValue}%"])
                                  ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ["%{$searchValue}%"]);
                            });
                        })
                        ->orWhereHas('member', function ($memberQuery) use ($searchValue) {
                            $memberQuery->where(function ($mq) use ($searchValue) {
                                $mq->whereRaw('LOWER(name) LIKE LOWER(?)', ["%{$searchValue}%"])
                                  ->orWhereRaw('LOWER(email) LIKE LOWER(?)', ["%{$searchValue}%"]);
                            });
                        })
                        ->orWhereRaw('LOWER(status) LIKE LOWER(?)', ["%{$searchValue}%"]);
                    });

                    $instance->join('books', 'peminjamen.id_buku', '=', 'books.id')
                            ->leftJoin('users', 'peminjamen.id_member', '=', 'users.id')
                            ->orderByRaw("
                                CASE
                                    WHEN LOWER(books.judul) LIKE LOWER('{$searchValue}%') THEN 1
                                    WHEN LOWER(books.pengarang) LIKE LOWER('{$searchValue}%') THEN 2
                                    WHEN LOWER(users.name) LIKE LOWER('{$searchValue}%') THEN 3
                                    WHEN LOWER(users.email) LIKE LOWER('{$searchValue}%') THEN 4
                                    WHEN LOWER(peminjamen.status) LIKE LOWER('{$searchValue}%') THEN 5
                                    ELSE 6
                                END
                            ")
                            ->orderBy('books.judul', 'asc');
                }
            })
            ->filterColumn('book_title', function ($query, $keyword) {
                $query->whereHas('book', function ($q) use ($keyword) {
                    $q->where('judul', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('member_name', function ($query, $keyword) {
                $query->whereHas('member', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['book_cover', 'book_title', 'member_name', 'status_badge', 'action'])
            ->make(true);
    }

    public function dataTablesWithFilter(Request $request, $status = null)
    {
        $query = Peminjaman::with(['book', 'member'])->select('peminjamen.*');

        if ($status && $status !== 'all') {
            if ($status === 'TERLAMBAT') {
                $query->where('status', 'DIPINJAM')
                      ->where('tanggal_pengembalian', '<', Carbon::now()->format('Y-m-d'));
            } else {
                $query->where('status', $status);
            }
        }

        return DataTables::eloquent($query)
            ->addColumn('book_cover', function ($peminjaman) {
                if ($peminjaman->book && $peminjaman->book->path) {
                    $imagePath = asset('storage/' . $peminjaman->book->path);
                } else {
                    $imagePath = asset('images/no-image.svg');
                }
                return "<img src=\"{$imagePath}\" alt=\"Cover\" class=\"img-thumbnail\" style=\"width: 50px; height: 60px; object-fit: cover;\" onerror=\"this.src='" . asset('images/no-image.svg') . "'\">";
            })
            ->addColumn('book_title', function ($peminjaman) {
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
            })
            ->addColumn('member_name', function ($peminjaman) {
                $name = $peminjaman->member?->name ?? '-';
                $email = $peminjaman->member?->email ?? '';

                return "<div>
                    <strong>{$name}</strong><br>
                    <small class=\"text-muted\">
                        <i class=\"fas fa-envelope\"></i> {$email}
                    </small>
                </div>";
            })
            ->addColumn('status_badge', function ($peminjaman) {
                $class = match($peminjaman->status) {
                    'DIPINJAM' => 'warning',
                    'DIKEMBALIKAN' => 'success',
                    'TERLAMBAT' => 'danger',
                    'PENDING' => 'info',
                    'DITOLAK' => 'danger',
                    default => 'secondary'
                };
                return "<span class=\"badge bg-{$class}\">{$peminjaman->status}</span>";
            })
            ->addColumn('action', function ($peminjaman) {
                $actions = '<div class="btn-group btn-group-sm">';

                $actions .= '<button class="btn btn-outline-info" onclick="viewPeminjamanDetail(' . $peminjaman->id . ')" title="Detail">
                                <i class="bi bi-eye"></i>
                            </button>';

                if ($peminjaman->status === 'PENDING') {
                    $actions .= '<button class="btn btn-outline-success" onclick="approvePeminjaman(' . $peminjaman->id . ')" title="Setujui">
                                    <i class="bi bi-check-lg"></i>
                                </button>';
                    $actions .= '<button class="btn btn-outline-danger" onclick="rejectPeminjaman(' . $peminjaman->id . ')" title="Tolak">
                                    <i class="bi bi-x-lg"></i>
                                </button>';
                }

                $actions .= '</div>';

                return $actions;
            })
            ->editColumn('tanggal_peminjaman', function ($peminjaman) {
                return Carbon::parse($peminjaman->tanggal_peminjaman)->format('d/m/Y');
            })
            ->editColumn('tanggal_pengembalian', function ($peminjaman) {
                return Carbon::parse($peminjaman->tanggal_pengembalian)->format('d/m/Y');
            })
            ->filterColumn('book_title', function ($query, $keyword) {
                $query->whereHas('book', function ($q) use ($keyword) {
                    $q->where('judul', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('member_name', function ($query, $keyword) {
                $query->whereHas('member', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['book_cover', 'book_title', 'member_name', 'status_badge', 'action'])
            ->make(true);
    }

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

    public function dataTablesForMember(Request $request)
    {
        $query = Peminjaman::with(['book.category', 'member'])
                          ->where('id_member', Auth::id())
                          ->select('peminjamen.*');

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('book', function ($peminjaman) {
                if ($peminjaman->book) {
                    $imageUrl = $peminjaman->book->path ? '/storage/' . $peminjaman->book->path : '/images/no-image.svg';
                    return [
                        'id' => $peminjaman->book->id,
                        'judul' => $peminjaman->book->judul,
                        'pengarang' => $peminjaman->book->pengarang,
                        'penerbit' => $peminjaman->book->penerbit,
                        'tahun' => $peminjaman->book->tahun,
                        'image_url' => $imageUrl,
                        'category' => $peminjaman->book->category
                    ];
                }
                return null;
            })
            ->addColumn('action', function ($peminjaman) {
                return '
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" onclick="viewDetail(' . $peminjaman->id . ')" title="Detail">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                ';
            })
            ->filter(function ($instance) {
                $request = request();

                if ($request->get('search')['value']) {
                    $searchValue = $request->get('search')['value'];
                    $instance->whereHas('book', function ($query) use ($searchValue) {
                        $query->where(function ($q) use ($searchValue) {
                            $q->whereRaw('LOWER(judul) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ["%{$searchValue}%"]);
                        });
                    });

                    $instance->join('books', 'peminjamen.id_buku', '=', 'books.id')
                            ->orderByRaw("
                                CASE
                                    WHEN LOWER(books.judul) LIKE LOWER('{$searchValue}%') THEN 1
                                    WHEN LOWER(books.pengarang) LIKE LOWER('{$searchValue}%') THEN 2
                                    WHEN LOWER(books.judul) LIKE LOWER('%{$searchValue}%') THEN 3
                                    WHEN LOWER(books.pengarang) LIKE LOWER('%{$searchValue}%') THEN 4
                                    ELSE 5
                                END
                            ")
                            ->orderBy('books.judul', 'asc');
                }
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function dataTablesForMemberWithFilter(Request $request, $status = null)
    {
        $query = Peminjaman::with(['book.category', 'member'])
                          ->where('id_member', Auth::id())
                          ->select('peminjamen.*');

        if ($status && $status !== 'all') {
            $query->where('status', strtoupper($status));
        }

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('book', function ($peminjaman) {
                if ($peminjaman->book) {
                    $imageUrl = $peminjaman->book->path ? '/storage/' . $peminjaman->book->path : '/images/no-image.svg';
                    return [
                        'id' => $peminjaman->book->id,
                        'judul' => $peminjaman->book->judul,
                        'pengarang' => $peminjaman->book->pengarang,
                        'penerbit' => $peminjaman->book->penerbit,
                        'tahun' => $peminjaman->book->tahun,
                        'image_url' => $imageUrl,
                        'category' => $peminjaman->book->category
                    ];
                }
                return null;
            })
            ->addColumn('action', function ($peminjaman) {
                return '
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info" onclick="viewDetail(' . $peminjaman->id . ')" title="Detail">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                ';
            })
            ->filter(function ($instance) use ($status) {
                $request = request();

                if ($request->get('search')['value']) {
                    $searchValue = $request->get('search')['value'];
                    $instance->whereHas('book', function ($query) use ($searchValue) {
                        $query->where(function ($q) use ($searchValue) {
                            $q->whereRaw('LOWER(judul) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(pengarang) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(penerbit) LIKE LOWER(?)', ["%{$searchValue}%"]);
                        });
                    });

                    $instance->join('books', 'peminjamen.id_buku', '=', 'books.id')
                            ->orderByRaw("
                                CASE
                                    WHEN LOWER(books.judul) LIKE LOWER('{$searchValue}%') THEN 1
                                    WHEN LOWER(books.pengarang) LIKE LOWER('{$searchValue}%') THEN 2
                                    WHEN LOWER(books.judul) LIKE LOWER('%{$searchValue}%') THEN 3
                                    WHEN LOWER(books.pengarang) LIKE LOWER('%{$searchValue}%') THEN 4
                                    ELSE 5
                                END
                            ")
                            ->orderBy('books.judul', 'asc');
                }
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    /**
     * Pinjam buku untuk member (member dapat mengisi tanggal sendiri).
     * Endpoint: POST /api/peminjaman/book/{bukuId}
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
                'status'                => 'PENDING', // Status pending untuk persetujuan admin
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
     * Filter peminjaman berdasarkan status.
     * Endpoint: GET /api/peminjaman/filter/status/{status}
     */
    public function filterByStatus($status)
    {
        $validStatus = ['PENDING', 'DIPINJAM', 'DIKEMBALIKAN', 'DITOLAK', 'TERLAMBAT'];

        if (!in_array($status, $validStatus)) {
            return response()->json([
                'success' => false,
                'message' => 'Status tidak valid. Gunakan: PENDING, DIPINJAM, DIKEMBALIKAN, DITOLAK, atau TERLAMBAT',
            ], 400);
        }

        $query = Peminjaman::with(['book', 'member']);

        if ($status === 'TERLAMBAT') {
            $query->where('status', 'DIPINJAM')
                  ->where('tanggal_pengembalian', '<', Carbon::now()->format('Y-m-d'));
        } else {
            $query->where('status', $status);
        }

        $peminjaman = $query->latest()->get();

        return response()->json([
            'success' => true,
            'message' => "Daftar peminjaman dengan status: {$status}",
            'data' => $peminjaman,
            'total' => $peminjaman->count(),
            'status_filter' => $status,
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
