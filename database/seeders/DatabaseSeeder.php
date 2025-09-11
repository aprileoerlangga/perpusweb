<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Jalankan seeder secara berurutan
        $this->call([
            RolePermissionSeeder::class,  // Harus pertama karena dibutuhkan untuk user
            UserSeeder::class,           // Kedua, setelah role dan permission ada
            CategorySeeder::class,       // Ketiga, buat kategori buku
            BookSeeder::class,           // Keempat, buat data buku dengan kategori
        ]);
    }
}
