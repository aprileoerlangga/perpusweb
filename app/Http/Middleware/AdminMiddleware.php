<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Cek apakah user sudah login DAN memiliki role 'admin'
        if (Auth::check() && Auth::user()->hasRole('admin')) {
            // 2. Jika ya, lanjutkan request
            return $next($request);
        }

        // 3. Jika tidak, kirim response error 'Forbidden'
        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak. Anda bukan admin.',
        ], 403);
    }
}
