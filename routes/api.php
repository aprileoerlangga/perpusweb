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
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::get('/unauthorized', function () {
    return response()->json([
        "status" => 401,
        "message" => "Unauthorized"
    ], 401);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Book Routes
    Route::prefix('book')->group(function () {
        Route::get('/', [BookController::class, 'index']); // /api/book
        Route::get('/all', [BookController::class, 'index']); // backward compatibility
        Route::get('/datatables', [BookController::class, 'dataTables']); // Yajra DataTables untuk admin
        Route::get('/datatables/member', [BookController::class, 'dataTablesForMember']); // Yajra DataTables untuk member
        Route::post('/search', [BookController::class, 'search']);
        Route::get('/{id}', [BookController::class, 'show']);

        // CRUD (Admin only)
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [BookController::class, 'store']); // /api/book
            Route::post('/create', [BookController::class, 'store']); // backward compatibility
            Route::put('/{id}', [BookController::class, 'update']); // /api/book/{id}
            Route::put('/{id}/update', [BookController::class, 'update']); // backward compatibility
            Route::delete('/{id}', [BookController::class, 'destroy']); // /api/book/{id}
            Route::delete('/{id}/delete', [BookController::class, 'destroy']); // backward compatibility

            // Import Export features
            Route::get('/export/excel', [BookController::class, 'exportExcel']);
            Route::get('/export/pdf', [BookController::class, 'exportPdf']);
            Route::get('/download/template', [BookController::class, 'downloadTemplate']);
            Route::post('/import', [BookController::class, 'importExcel']); // /api/book/import
            Route::post('/import/excel', [BookController::class, 'importExcel']); // backward compatibility
        });
    });

    // Category Routes
    Route::prefix('category')->group(function () {
        Route::get('/', [CategoryController::class, 'index']); // /api/category
        Route::get('/all', [CategoryController::class, 'index']); // backward compatibility
        Route::get('/{category}/book/all', [BookController::class, 'byCategory']);
        Route::get('/{id}', [CategoryController::class, 'show']);

        // CRUD (Admin only)
        Route::middleware('role:admin')->group(function () {
            Route::post('/create', [CategoryController::class, 'store']);
            Route::put('/{id}/update', [CategoryController::class, 'update']);
            Route::delete('/{id}/delete', [CategoryController::class, 'destroy']);
        });
    });

    // User Routes (Read-only for admin)
    Route::prefix('user')->group(function () {
        Route::middleware('role:admin')->group(function () {
            Route::get('/all', [UserController::class, 'index']);
            Route::get('/datatables', [UserController::class, 'dataTables']); // Yajra DataTables
        });
    });

    // Peminjaman Routes
    Route::prefix('peminjaman')->group(function () {
        Route::get('/', [PeminjamanController::class, 'myPeminjaman']);
        Route::get('/datatables/member', [PeminjamanController::class, 'dataTablesForMember']); // DataTables untuk member
        Route::get('/datatables/member/filter/{status}', [PeminjamanController::class, 'dataTablesForMemberWithFilter']); // DataTables member dengan filter
        Route::get('/show/{id}', [PeminjamanController::class, 'show']);
        Route::post('/book/{bukuId}', [PeminjamanController::class, 'pinjamBuku']);
        Route::post('/book/{id}/return', [PeminjamanController::class, 'kembalikan']);
        Route::get('/filter/status/{status}', [PeminjamanController::class, 'filterByStatus']);

        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::get('/all', [PeminjamanController::class, 'index']);
            Route::get('/datatables', [PeminjamanController::class, 'dataTables']); // Yajra DataTables
            Route::get('/datatables/filter/{status}', [PeminjamanController::class, 'dataTablesWithFilter']); // DataTables dengan filter
            Route::get('/admin/show/{id}', [PeminjamanController::class, 'showForAdmin']); // Detail untuk admin
            Route::post('/book/{id}/accept', [PeminjamanController::class, 'acceptPeminjamanBuku']);
            Route::post('/book/{id}/reject', [PeminjamanController::class, 'rejectPeminjamanBuku']);
            Route::get('/dashboard/stats', [PeminjamanController::class, 'dashboardStats']);
            Route::get('/laporan', [PeminjamanController::class, 'laporanPeminjaman']);
        });
    });
});
