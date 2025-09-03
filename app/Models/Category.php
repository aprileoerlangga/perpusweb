<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi secara massal (mass assignable).
     */
    protected $fillable = [
        'nama_kategori',
    ];

    /**
     * Scope untuk fitur pencarian.
     * Memungkinkan Anda memanggil ->filter() di controller.
     * Contoh: Category::latest()->filter(request(['search']))->get();
     */
    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['search'] ?? false, function ($query, $search) {
            return $query->where('nama_kategori', 'like', '%' . $search . '%');
        });
    }

    /**
     * Relasi one-to-many ke model Book.
     * Satu Kategori bisa memiliki banyak Buku.
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
