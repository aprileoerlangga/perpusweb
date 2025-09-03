<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Book extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi secara massal.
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
     * Scope untuk fitur pencarian multi-kolom.
     * Contoh: Book::latest()->filter(request(['search']))->get();
     */
    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['search'] ?? false, function ($query, $search) {
            return $query->where(function ($query) use ($search) {
                $query->where('judul', 'like', '%' . $search . '%')
                      ->orWhere('pengarang', 'like', '%' . $search . '%')
                      ->orWhere('penerbit', 'like', '%' . $search . '%');
            });
        });
    }

    /**
     * Relasi inverse one-to-many ke model Category.
     * Satu Buku adalah milik satu Kategori.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
