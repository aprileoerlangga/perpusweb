<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    /**
     * Display a listing of users
     * URL: GET /api/user/all
     */
    public function index()
    {
        $users = User::with('roles')
                     ->latest()
                     ->filter(request(['search']))
                     ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar data user',
            'data'    => $users,
        ], 200);
    }

    /**
     * DataTables untuk halaman admin manajemen member
     * URL: GET /api/user/datatables
     * Mengembalikan data dalam format yang dipahami DataTables
     */
    public function dataTables(Request $request)
    {
        $query = User::select('users.*');

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('created_at', function ($user) {
                return $user->created_at->format('d/m/Y H:i');
            })
            ->filter(function ($instance) {
                $request = request();

                // Global search dengan prioritas
                if ($request->has('search') && $request->search['value']) {
                    $searchValue = $request->search['value'];
                    $instance->where(function($query) use ($searchValue) {
                        $query->whereRaw('LOWER(name) LIKE LOWER(?)', ["%{$searchValue}%"])
                              ->orWhereRaw('LOWER(email) LIKE LOWER(?)', ["%{$searchValue}%"]);
                    })
                    // Prioritas: yang dimulai dengan huruf yang dicari muncul lebih dulu
                    ->orderByRaw("
                        CASE
                            WHEN LOWER(name) LIKE LOWER('{$searchValue}%') THEN 1
                            WHEN LOWER(email) LIKE LOWER('{$searchValue}%') THEN 2
                            WHEN LOWER(name) LIKE LOWER('%{$searchValue}%') THEN 3
                            WHEN LOWER(email) LIKE LOWER('%{$searchValue}%') THEN 4
                            ELSE 5
                        END
                    ")
                    ->orderBy('name', 'asc');
                }
            })
            ->make(true);
    }
}
