<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Api\AuditLogController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:web')->name('logout');

Route::get('/super-admin', fn (Request $request) => view('app', ['userName' => $request->user()->pseudo]))
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin');

Route::get('/super-admin/audit-logs/data', [AuditLogController::class, 'index'])
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.audit-logs.index');

Route::fallback(fn () => response()->view('app', [], 404));
