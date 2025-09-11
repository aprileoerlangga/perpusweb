<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['nama_kategori' => 'Programming'],
            ['nama_kategori' => 'Database'],
            ['nama_kategori' => 'Web Development'],
            ['nama_kategori' => 'Mobile Development'],
            ['nama_kategori' => 'Data Science'],
            ['nama_kategori' => 'Cybersecurity'],
            ['nama_kategori' => 'UI/UX Design'],
            ['nama_kategori' => 'Project Management'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
