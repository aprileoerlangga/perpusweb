<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('/auth/login');
});

Route::get('/register', function () {
    return view('/auth/register');
});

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

Route::get('/admin/member', function () {
    return view('/admin/member');
});

Route::get('/member/dashboard', function () {
    return view('member/dashboard_member');
});

Route::get('/member/books', function () {
    return view('member/book_member');
});

Route::get('/member/peminjaman', function () {
    return view('member/peminjaman_member');
});
