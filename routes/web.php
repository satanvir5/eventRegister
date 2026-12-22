<?php
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DeskController;
use App\Http\Middleware\AdminOnly;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout']);

Route::middleware('auth')->group(function () {
    Route::get('/', [DeskController::class, 'index']);
    Route::get('/api/search', [DeskController::class, 'search']);
    Route::get('/api/stats', [DeskController::class, 'stats']);
    Route::post('/api/guest', [DeskController::class, 'store']);
    Route::post('/api/guest/{id}/{action}', [DeskController::class, 'action'])->whereNumber('id');

    Route::middleware(AdminOnly::class)->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/upload', [AdminController::class, 'upload']);
        Route::post('/password', [AdminController::class, 'password']);
        Route::get('/export.csv', [AdminController::class, 'exportCsv']);
        Route::get('/backup', [AdminController::class, 'backup']);
    });
});
