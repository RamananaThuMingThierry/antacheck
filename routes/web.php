<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Web\SuperAdminSettingsController;
use App\Http\Controllers\Web\PaymentMethodController;
use App\Http\Controllers\Web\ModuleController;
use App\Http\Controllers\Web\ServiceController;
use App\Http\Controllers\Web\PlanController;
use App\Http\Controllers\Web\SubscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'create']);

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
    ->group(function (): void {
        Route::controller(SuperAdminSettingsController::class)->group(function (): void {
            Route::get('/platform', 'platform')->name('platform');
            Route::get('/managements', 'managements')->name('managements');
            Route::get('/roles', 'roles')->name('roles.index');
            Route::get('/permissions', 'permissions')->name('permissions.index');
            Route::post('/permissions', 'storePermission')->name('permissions.store');
            Route::put('/permissions/{permissionId}', 'updatePermission')->name('permissions.update');
            Route::delete('/permissions/{permissionId}', 'destroyPermission')->name('permissions.destroy');
        });

        Route::controller(PaymentMethodController::class)->prefix('payment-methods')->name('payment-methods.')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{paymentMethodId}', 'update')->name('update');
            Route::delete('/{paymentMethodId}', 'destroy')->name('destroy');
        });
    });

Route::prefix('super-admin/modules')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.modules.')
    ->controller(ModuleController::class)
    ->group(function (): void {
        Route::get('/data', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{moduleId}', 'update')->name('update');
        Route::delete('/{moduleId}', 'destroy')->name('destroy');
    });

Route::prefix('super-admin/services')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.services.')
    ->controller(ServiceController::class)
    ->group(function (): void {
        Route::get('/data', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{serviceId}', 'update')->name('update');
        Route::delete('/{serviceId}', 'destroy')->name('destroy');
    });

Route::prefix('super-admin/plans')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.plans.')
    ->controller(PlanController::class)
    ->group(function (): void {
        Route::get('/data', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{planId}', 'update')->name('update');
        Route::delete('/{planId}', 'destroy')->name('destroy');
    });

Route::prefix('super-admin/subscriptions')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.subscriptions.')
    ->controller(SubscriptionController::class)
    ->group(function (): void {
        Route::get('/data', 'index')->name('index');
        Route::get('/plans/{planId}/prices', 'prices')->name('prices');
        Route::post('/', 'store')->name('store');
        Route::put('/{subscriptionId}', 'update')->name('update');
        Route::delete('/{subscriptionId}', 'destroy')->name('destroy');
    });

Route::fallback(fn () => response()->view('app', [], 404));
