<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\DataTablesTrait;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    use DataTablesTrait;

    /**
     * Searchable columns for DataTables
     */
    private const SEARCHABLE_COLUMNS = [
        'name',
        'email'
    ];

    /**
     * Display a listing of users (members only)
     * GET /api/user
     */
    public function index()
    {
        $users = User::with('roles')
                     ->whereHas('roles', function($q) {
                         $q->where('name', 'member');
                     })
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
     * DataTables for admin member management
     * GET /api/user/datatables
     */
    public function dataTables(Request $request)
    {
        $query = User::select('users.*')
                     ->whereHas('roles', function($q) {
                         $q->where('name', 'member');
                     });

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->editColumn('created_at', fn($user) => $user->created_at->format('d/m/Y'))
            ->filter(function ($instance) use ($request) {
                // Apply search filter using trait
                $this->applySearchFilter($instance, $request, self::SEARCHABLE_COLUMNS);
            })
            ->make(true);
    }
}
