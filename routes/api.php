<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/sync', [SyncController::class, 'sync']);
    Route::post('/purge', [SyncController::class, 'purge']);
    Route::post('/reset-shift', [SyncController::class, 'resetShift']);
    Route::get('/check-shift-clean', [SyncController::class, 'checkShiftClean']);

    Route::get('/admin/users', [\App\Http\Controllers\Api\AdminUserController::class, 'index']);    
});

Route::get('/debug-db', function () {
    $path = config('database.connections.sqlite.database');
    return response()->json([
        'cwd' => getcwd(),
        'db_path' => $path,
        'db_exists' => file_exists($path),
        'db_writable' => is_writable($path),
        'db_dir_writable' => is_writable(dirname($path)),
        'open_basedir' => ini_get('open_basedir'),
        'env_db' => env('DB_DATABASE'),
    ]);
});