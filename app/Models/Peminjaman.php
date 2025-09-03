<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    use HasFactory;

    /**
     * Menentukan nama tabel secara eksplisit karena nama 'peminjamen'
     * tidak sesuai konvensi plural Laravel ('peminjamans').
     */
    protected $table = 'peminjamen';

    /**
     * Kolom yang boleh diisi secara massal.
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
     * Mengubah kolom tanggal menjadi objek Carbon secara otomatis.
     */
    protected $casts = [
        'tanggal_peminjaman' => 'date',
        'tanggal_pengembalian' => 'date',
        'tanggal_dikembalikan' => 'date',
    ];

    /**
     * Scope untuk memfilter peminjaman berdasarkan status.
     * Contoh: Peminjaman::latest()->filter(request(['status' => 'DIPINJAM']))->get();
     */
    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['status'] ?? false, function ($query, $status) {
            return $query->where('status', $status);
        });
    }

    /**
     * Relasi ke model Book.
     * Kita tentukan foreign key 'id_buku' secara manual karena tidak standar.
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_buku');
    }

    /**
     * Relasi ke model User (Member).
     * Kita tentukan foreign key 'id_member' secara manual karena tidak standar.
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_member');
    }
}
