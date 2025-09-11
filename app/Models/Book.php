<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;

    /**
     * Kolom yang bisa diisi secara massal (sesuai database)
     */
    protected $fillable = [
        'kode_buku',
        'category_id',
        'judul',
        'slug',
        'penerbit',
        'pengarang',
        'tahun',
        'stok',
        'path',
    ];

    /**
     * Mengubah tipe data kolom otomatis
     * Laravel akan otomatis convert string ke integer untuk kolom ini
     */
    protected $casts = [
        'tahun' => 'integer',
        'stok' => 'integer',
        'category_id' => 'integer',
    ];

    /**
     * Scope untuk pencarian buku
     * Penggunaan: Book::filter(['search' => 'harry potter', 'category_id' => 1])->get()
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? false, function ($query, $search) {
                return $query->where(fn($q) => $q->where('judul', 'like', "%{$search}%")
                                                ->orWhere('pengarang', 'like', "%{$search}%")
                                                ->orWhere('penerbit', 'like', "%{$search}%")
                                                ->orWhere('kode_buku', 'like', "%{$search}%"));
            })
            ->when($filters['category_id'] ?? false, fn($q, $categoryId) => $q->where('category_id', $categoryId));
    }

    /**
     * Relasi ke tabel categories
     * Satu buku milik satu kategori
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Relasi ke tabel peminjamen
     * Satu buku bisa dipinjam berkali-kali (history peminjaman)
     */
    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'id_buku');
    }

    /**
     * Mendapatkan URL gambar buku
     * Jika ada path, return URL storage, jika tidak return placeholder
     */
    public function getImageUrlAttribute()
    {
        return $this->path ? asset('storage/' . $this->path) : asset('images/no-image.svg');
    }

    /**
     * Cek apakah buku memiliki gambar
     */
    public function hasImage()
    {
        return !empty($this->path);
    }

    /**
     * Cek apakah buku tersedia untuk dipinjam
     */
    public function isAvailable()
    {
        return $this->getAvailableStock() > 0;
    }

    /**
     * Mendapatkan stok buku yang tersedia untuk dipinjam
     */
    public function getAvailableStock()
    {
        $currentlyBorrowed = $this->peminjaman()
            ->where('status', 'DIPINJAM')
            ->count();

        return max(0, $this->stok - $currentlyBorrowed);
    }

    /**
     * Cek apakah user sudah meminjam buku ini
     */
    public function isCurrentlyBorrowedBy($userId)
    {
        return $this->peminjaman()
            ->where('id_member', $userId)
            ->where('status', 'DIPINJAM')
            ->exists();
    }
}
