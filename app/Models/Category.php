<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    /**
     * Kolom yang bisa diisi secara massal (mass assignment)
     */
    protected $fillable = [
        'nama_kategori',
    ];

    /**
     * Scope untuk pencarian kategori
     */
    public function scopeFilter($query, array $filters)
    {
        return $query->when($filters['search'] ?? false, function ($query, $search) {
            return $query->where('nama_kategori', 'like', "%{$search}%");
        });
    }

    /**
     * Relasi ke tabel books
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'category_id');
    }
}
