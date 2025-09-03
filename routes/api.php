<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\PeminjamanController;
use App\Http\Controllers\Api\UserController;

/*
|--------------------------------------------------------------------------
| API Routes untuk Sistem Perpustakaan
|--------------------------------------------------------------------------
|
| Di sini kita mendefinisikan semua routes API untuk sistem perpustakaan.
| Routes ini akan menggunakan middleware 'api' secara default dan
| di-prefix dengan 'api/'.
|
*/

/**
 * ========================================
 * ROUTES UNTUK AUTENTIKASI (PUBLIC)
 * ========================================
 * Routes ini tidak memerlukan authentication
 */
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('api.auth.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.auth.login');
});

/**
 * ========================================
 * ROUTES YANG MEMERLUKAN AUTHENTICATION
 * ========================================
 * Semua routes di bawah ini memerlukan token Sanctum
 */
Route::middleware('auth:sanctum')->group(function () {

    /**
     * Routes untuk Autentikasi User yang Sudah Login
     */
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('api.auth.logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('api.auth.logout-all');
        Route::get('/me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::put('/profile', [AuthController::class, 'updateProfile'])->name('api.auth.update-profile');
    });

    /**
     * ========================================
     * ROUTES UNTUK SEMUA USER YANG LOGIN
     * ========================================
     * Routes yang bisa diakses oleh semua user yang sudah login
     */

    /**
     * Routes untuk Kategori (Read Only untuk Member)
     */
    Route::prefix('categories')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('api.categories.index');
        Route::get('/select', [CategoryController::class, 'getForSelect'])->name('api.categories.select');
        Route::get('/{id}', [CategoryController::class, 'show'])->name('api.categories.show');
    });

    /**
     * Routes untuk Buku (Read Only untuk Member)
     */
    Route::prefix('books')->group(function () {
        Route::get('/', [BookController::class, 'index'])->name('api.books.index');
        Route::get('/{id}', [BookController::class, 'show'])->name('api.books.show');
    });

    /**
     * Routes untuk Peminjaman (Member bisa buat dan lihat miliknya)
     */
    Route::prefix('peminjaman')->group(function () {
        Route::get('/', [PeminjamanController::class, 'index'])->name('api.peminjaman.index');
        Route::post('/', [PeminjamanController::class, 'store'])->name('api.peminjaman.store');
        Route::get('/statistics', [PeminjamanController::class, 'statistics'])->name('api.peminjaman.statistics');
        Route::get('/{id}', [PeminjamanController::class, 'show'])->name('api.peminjaman.show');

        // Routes khusus untuk member mengembalikan bukunya sendiri
        Route::post('/{id}/return', [PeminjamanController::class, 'returnBook'])
            ->middleware('can:return-book')
            ->name('api.peminjaman.return');
    });

    /**
     * ========================================
     * ROUTES KHUSUS UNTUK ADMIN
     * ========================================
     * Routes yang hanya bisa diakses oleh admin
     */
    Route::middleware(['role:admin'])->group(function () {

        /**
         * Routes Admin untuk Kategori (Full CRUD)
         */
        Route::prefix('admin/categories')->group(function () {
            Route::post('/', [CategoryController::class, 'store'])->name('api.admin.categories.store');
            Route::put('/{id}', [CategoryController::class, 'update'])->name('api.admin.categories.update');
            Route::delete('/{id}', [CategoryController::class, 'destroy'])->name('api.admin.categories.destroy');
        });

        /**
         * Routes Admin untuk Buku (Full CRUD)
         */
        Route::prefix('admin/books')->group(function () {
            Route::post('/', [BookController::class, 'store'])->name('api.admin.books.store');
            Route::put('/{id}', [BookController::class, 'update'])->name('api.admin.books.update');
            Route::delete('/{id}', [BookController::class, 'destroy'])->name('api.admin.books.destroy');
        });

        /**
         * Routes Admin untuk Peminjaman (Full Management)
         */
        Route::prefix('admin/peminjaman')->group(function () {
            Route::post('/{id}/extend', [PeminjamanController::class, 'extendLoan'])->name('api.admin.peminjaman.extend');
            Route::post('/{id}/return', [PeminjamanController::class, 'returnBook'])->name('api.admin.peminjaman.return');
        });

        /**
         * Routes Admin untuk User Management
         */
        Route::prefix('admin/users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('api.admin.users.index');
            Route::post('/', [UserController::class, 'store'])->name('api.admin.users.store');
            Route::get('/roles', [UserController::class, 'getRoles'])->name('api.admin.users.roles');
            Route::get('/{id}', [UserController::class, 'show'])->name('api.admin.users.show');
            Route::put('/{id}', [UserController::class, 'update'])->name('api.admin.users.update');
            Route::delete('/{id}', [UserController::class, 'destroy'])->name('api.admin.users.destroy');
        });
    });

    /**
     * ========================================
     * ROUTES KHUSUS UNTUK LIBRARIAN
     * ========================================
     * Routes yang bisa diakses oleh librarian (antara admin dan member)
     */
    Route::middleware(['role:librarian|admin'])->group(function () {

        /**
         * Routes Librarian untuk Kategori
         */
        Route::prefix('librarian/categories')->group(function () {
            Route::post('/', [CategoryController::class, 'store'])->name('api.librarian.categories.store');
            Route::put('/{id}', [CategoryController::class, 'update'])->name('api.librarian.categories.update');
        });

        /**
         * Routes Librarian untuk Buku
         */
        Route::prefix('librarian/books')->group(function () {
            Route::post('/', [BookController::class, 'store'])->name('api.librarian.books.store');
            Route::put('/{id}', [BookController::class, 'update'])->name('api.librarian.books.update');
        });

        /**
         * Routes Librarian untuk Peminjaman
         */
        Route::prefix('librarian/peminjaman')->group(function () {
            Route::post('/{id}/extend', [PeminjamanController::class, 'extendLoan'])->name('api.librarian.peminjaman.extend');
            Route::post('/{id}/return', [PeminjamanController::class, 'returnBook'])->name('api.librarian.peminjaman.return');
        });
    });
});

/**
 * ========================================
 * ROUTES UNTUK TESTING DAN DEVELOPMENT
 * ========================================
 * Routes ini untuk keperluan development dan testing
 */
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API Perpustakaan berjalan dengan baik!',
        'version' => '1.0.0',
        'timestamp' => now()->format('Y-m-d H:i:s')
    ]);
})->name('api.test');

/**
 * Route untuk mendapatkan user yang sedang login (untuk debugging)
 */
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    $user = $request->user();
    $userRole = $user->roles->first();

    return response()->json([
        'success' => true,
        'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $userRole ? $userRole->name : 'member',
            'permissions' => $user->getAllPermissions()->pluck('name')
        ]
    ]);
});
