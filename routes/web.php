<?php

use App\Http\Controllers\Web\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'create']);

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:web')->name('logout');

Route::get('/super-admin', fn (Request $request) => view('app', ['userName' => $request->user()->pseudo]))
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin');

Route::fallback(fn () => response()->view('app', [], 404));
