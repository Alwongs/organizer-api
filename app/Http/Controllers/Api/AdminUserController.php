<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->user()->is_admin) {
            return response()->json(['success' => false, 'error' => 'Forbidden'], 403);
        }

        $users = User::orderBy('id')->get(['id', 'name', 'email', 'is_admin', 'created_at']);

        return response()->json([
            'success' => true,
            'users' => $users,
        ]);
    }
}