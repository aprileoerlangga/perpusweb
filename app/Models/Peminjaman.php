<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    use HasFactory;

    /**
     * Nama tabel di database.
     * Karena Laravel mengharapkan 'peminjamans' tapi kita pakai 'peminjamen'
     */
    protected $table = 'peminjamen';

    /**
     * Kolom yang bisa diisi secara massal (mass assignment)
     */
    protected $fillable = [
        'id_buku',
        'id_member',
        'tanggal_peminjaman',
        'tanggal_pengembalian',
        'tanggal_dikembalikan',
        'status',
    ];

    /**
     * Mengubah kolom tanggal menjadi Carbon instance otomatis
     * Jadi ketika diakses, langsung dalam format tanggal yang bisa dimanipulasi
     */
    protected $casts = [
        'tanggal_peminjaman' => 'date',
        'tanggal_pengembalian' => 'date',
        'tanggal_dikembalikan' => 'date',
    ];

    /**
     * Scope untuk filter data peminjaman
     * Penggunaan: Peminjaman::filter(['status' => 'DIPINJAM', 'member_id' => 1])->get()
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['status'] ?? false, fn($q, $status) => $q->where('status', $status))
                    ->when($filters['member_id'] ?? false, fn($q, $memberId) => $q->where('id_member', $memberId))
                    ->when($filters['book_id'] ?? false, fn($q, $bookId) => $q->where('id_buku', $bookId));
    }

    /**
     * Scope untuk peminjaman yang masih aktif (DIPINJAM atau PENDING)
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['DIPINJAM', 'PENDING']);
    }

    /**
     * Scope untuk peminjaman yang sedang dipinjam
     */
    public function scopeDipinjam($query)
    {
        return $query->where('status', 'DIPINJAM');
    }

    /**
     * Scope untuk peminjaman yang sudah dikembalikan
     */
    public function scopeDikembalikan($query)
    {
        return $query->where('status', 'DIKEMBALIKAN');
    }

    /**
     * Relasi ke tabel books
     * Satu peminjaman milik satu buku
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_buku');
    }

    /**
     * Relasi ke tabel users (member yang meminjam)
     * Satu peminjaman milik satu user
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_member');
    }
}
