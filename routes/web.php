<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Web\SuperAdminSettingsController;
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

Route::prefix('super-admin/settings')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.settings.')
    ->controller(SuperAdminSettingsController::class)
    ->group(function (): void {
        Route::get('/platform', 'platform')->name('platform');
        Route::get('/managements', 'managements')->name('managements');
        Route::get('/roles', 'roles')->name('roles.index');
        Route::get('/permissions', 'permissions')->name('permissions.index');
        Route::post('/permissions', 'storePermission')->name('permissions.store');
        Route::put('/permissions/{permissionId}', 'updatePermission')->name('permissions.update');
        Route::delete('/permissions/{permissionId}', 'destroyPermission')->name('permissions.destroy');
        Route::get('/payment-methods', 'paymentMethods')->name('payment-methods.index');
        Route::post('/payment-methods', 'storePaymentMethod')->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethodId}', 'updatePaymentMethod')->name('payment-methods.update');
        Route::delete('/payment-methods/{paymentMethodId}', 'destroyPaymentMethod')->name('payment-methods.destroy');
    });

Route::fallback(fn () => response()->view('app', [], 404));
