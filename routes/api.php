<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PeminjamanController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Library Management System
|--------------------------------------------------------------------------
|
| API endpoints untuk sistem perpustakaan digital dengan authentication
| menggunakan Laravel Sanctum. Semua endpoint memerlukan Bearer token
| kecuali login dan register.
|
*/

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::get('/unauthorized', function () {
    return response()->json([
        "status" => 401,
        "message" => "Unauthorized"
    ], 401);
});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Protected Routes (Authentication Required)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // ====================================================================
    // BOOK MANAGEMENT ROUTES
    // ====================================================================
    Route::prefix('book')->group(function () {

        Route::get('/', [BookController::class, 'index']);

        Route::get('/datatables', [BookController::class, 'dataTables']);

        Route::post('/search', [BookController::class, 'search']);
        Route::get('/{id}', [BookController::class, 'show']);

        // Admin-only book management
        Route::middleware('role:admin')->group(function () {
            // CRUD
            Route::post('/', [BookController::class, 'store']);
            Route::put('/{id}', [BookController::class, 'update']);
            Route::delete('/{id}', [BookController::class, 'destroy']);

            // Import/Export
            Route::get('/export/excel', [BookController::class, 'exportExcel']);
            Route::get('/export/pdf', [BookController::class, 'exportPdf']);
            Route::get('/download/template', [BookController::class, 'downloadTemplate']);
            Route::post('/import/excel', [BookController::class, 'importExcel']);
        });
    });    // ====================================================================
    // CATEGORY MANAGEMENT ROUTES
    // ====================================================================
    Route::prefix('category')->group(function () {
        // Public category viewing
        Route::get('/', [CategoryController::class, 'index']);
        Route::get('/datatables', [CategoryController::class, 'dataTables']);

        // Admin-only category management
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [CategoryController::class, 'store']);
            Route::put('/{id}', [CategoryController::class, 'update']);
            Route::delete('/{id}', [CategoryController::class, 'destroy']);
        });

        Route::get('/{id}', [CategoryController::class, 'show']);
    });

    // ====================================================================
    // USER MANAGEMENT ROUTES
    // ====================================================================
    Route::prefix('user')->middleware('role:admin')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('/datatables', [UserController::class, 'dataTables']);
    });

    // ====================================================================
    // PEMINJAMAN (BORROWING) MANAGEMENT ROUTES
    // ====================================================================
    Route::prefix('peminjaman')->group(function () {
        // Member borrowing operations
        Route::get('/', [PeminjamanController::class, 'myPeminjaman']);

        Route::get('/datatables', [PeminjamanController::class, 'dataTables']);

        Route::get('/show/{id}', [PeminjamanController::class, 'show']);
        Route::post('/book/{bukuId}', [PeminjamanController::class, 'pinjamBuku']);
        Route::post('/book/{id}/return', [PeminjamanController::class, 'kembalikan']);

        // Admin-only borrowing management
        Route::middleware('role:admin')->group(function () {
            Route::get('/all', [PeminjamanController::class, 'index']);
            Route::get('/admin/show/{id}', [PeminjamanController::class, 'showForAdmin']);
            Route::post('/book/{id}/accept', [PeminjamanController::class, 'acceptPeminjamanBuku']);
            Route::post('/book/{id}/reject', [PeminjamanController::class, 'rejectPeminjamanBuku']);
            Route::get('/dashboard/stats', [PeminjamanController::class, 'dashboardStats']);
            Route::get('/laporan', [PeminjamanController::class, 'laporanPeminjaman']);
        });
    });
});
