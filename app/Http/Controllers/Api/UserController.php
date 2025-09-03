<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $members = User::role('member')
                       ->latest()
                       ->filter(request(['search']))
                       ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar data member',
            'data'    => $members,
        ], 200);
    }

    public function show($id)
    {
        $member = User::find($id);

        if ($member && $member->hasRole('member')) {
            return response()->json([
                'success' => true,
                'message' => 'Detail Member',
                'data'    => $member,
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'Member tidak ditemukan.',
        ], 404);
    }
}
