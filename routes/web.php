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
    Route::get('/api/guest/{id}/walkin-next', [DeskController::class, 'walkinNext'])->whereNumber('id');
    Route::post('/api/walkin', [DeskController::class, 'walkin']);                 // admin + booth7 only
    Route::get('/api/envelopes/free', [DeskController::class, 'freeEnvelopes']);
    Route::post('/api/guest/{id}/assign-envelope', [DeskController::class, 'assignEnvelope'])->whereNumber('id');
    Route::post('/api/guest/{id}/move-envelope', [DeskController::class, 'moveEnvelope'])->whereNumber('id');
    Route::post('/api/envelope/{id}/fill', [DeskController::class, 'fillEnvelope'])->whereNumber('id');
    Route::post('/api/guest/{id}/{action}', [DeskController::class, 'action'])->whereNumber('id');

    Route::middleware(AdminOnly::class)->prefix('admin')->group(function () {
        Route::get('/', [AdminController::class, 'index']);
        Route::post('/upload', [AdminController::class, 'upload']);
        Route::post('/user', [AdminController::class, 'user']);
        Route::get('/guests', [AdminController::class, 'guests']);
        Route::get('/guests/create', [AdminController::class, 'guestForm']);
        Route::post('/guests', [AdminController::class, 'guestSave']);
        Route::get('/guests/{id}/edit', [AdminController::class, 'guestForm'])->whereNumber('id');
        Route::post('/guests/{id}', [AdminController::class, 'guestSave'])->whereNumber('id');
        Route::get('/report', [AdminController::class, 'report']);
        Route::get('/export.csv', [AdminController::class, 'exportCsv']);
        Route::get('/backup', [AdminController::class, 'backup']);
    });
});
