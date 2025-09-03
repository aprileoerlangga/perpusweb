<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return view('login');
});

Route::get('/register', function () {
    return view('register');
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
