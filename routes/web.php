<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookController;

/*
|--------------------------------------------------------------------------
| Web Routes - Library Management System
|--------------------------------------------------------------------------
|
| Web routes untuk menampilkan views/pages frontend aplikasi perpustakaan.
| Sebagian besar menggunakan SPA (Single Page Application) dengan API calls.
|
*/

// ====================================================================
// HOMEPAGE & AUTHENTICATION PAGES
// ====================================================================
Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('/auth/login');
});

Route::get('/register', function () {
    return view('/auth/register');
});

// ====================================================================
// ADMIN DASHBOARD & MANAGEMENT PAGES
// ====================================================================
Route::get('/dashboard', function () {
    return view('/admin/dashboard_admin');
});

Route::get('/book', function () {
    return view('/admin/book');
});

Route::get('/category', function () {
    return view('/admin/category');
});

Route::get('/peminjaman', function () {
    return view('/admin/peminjaman');
});

Route::get('/member', function () {
    return view('/admin/member');
});

// ====================================================================
// MEMBER DASHBOARD & PAGES
// ====================================================================
Route::get('/member/dashboard', function () {
    return view('member/dashboard_member');
});

Route::get('/member/books', function () {
    return view('member/book_member');
});

Route::get('/member/peminjaman', function () {
    return view('member/peminjaman_member');
});

// ====================================================================
// EXPORT/DOWNLOAD ROUTES (Web Authentication)
// ====================================================================
// Routes untuk download file yang tidak bisa menggunakan Bearer token
Route::middleware(['web'])->group(function () {
    Route::get('/export/books/excel', [BookController::class, 'exportExcel'])->name('export.books.excel');
    Route::get('/export/books/pdf', [BookController::class, 'exportPdf'])->name('export.books.pdf');
    Route::get('/download/template', [BookController::class, 'downloadTemplate'])->name('download.template');
});
