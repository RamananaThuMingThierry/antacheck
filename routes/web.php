<?php

use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Web\AttendanceDeviceController;
use App\Http\Controllers\Web\AttendanceDeviceServiceController;
use App\Http\Controllers\Web\AttendancePolicyController;
use App\Http\Controllers\Web\AttendanceSessionController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BadgeController;
use App\Http\Controllers\Web\CopyEmployeeFromAdelyaController;
use App\Http\Controllers\Web\DepartmentController;
use App\Http\Controllers\Web\EmployeeController;
use App\Http\Controllers\Web\EmployeeWorkScheduleController;
use App\Http\Controllers\Web\HolidayController;
use App\Http\Controllers\Web\ModuleController;
use App\Http\Controllers\Web\OrganizationController;
use App\Http\Controllers\Web\PaymentMethodController;
use App\Http\Controllers\Web\PlanController;
use App\Http\Controllers\Web\PositionController;
use App\Http\Controllers\Web\ServiceController;
use App\Http\Controllers\Web\SiteController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Http\Controllers\Web\SuperAdminSettingsController;
use App\Http\Controllers\Web\WorkScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'create']);

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth:web')->name('logout');

$superAdminPage = fn (Request $request) => view('app', ['userName' => $request->user()->pseudo]);

Route::get('/super-admin', $superAdminPage)
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin');

Route::get('/admin', $superAdminPage)
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin');

Route::prefix('admin/sites')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.sites.')
    ->controller(SiteController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{siteId}', 'update')->whereNumber('siteId')->name('update');
        Route::delete('/{siteId}', 'destroy')->whereNumber('siteId')->name('destroy');
    });

Route::prefix('admin/departments')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.departments.')
    ->controller(DepartmentController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{departmentId}', 'update')->whereNumber('departmentId')->name('update');
        Route::delete('/{departmentId}', 'destroy')->whereNumber('departmentId')->name('destroy');
    });

Route::prefix('admin/positions')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.positions.')
    ->controller(PositionController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{positionId}', 'update')->whereNumber('positionId')->name('update');
        Route::delete('/{positionId}', 'destroy')->whereNumber('positionId')->name('destroy');
    });

Route::prefix('admin/employees')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.employees.')
    ->controller(EmployeeController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/copy-from-adelya', CopyEmployeeFromAdelyaController::class)
            ->middleware('throttle:adelya-copy')
            ->name('copy-from-adelya');
        Route::post('/', 'store')->name('store');
        Route::put('/{employeeId}', 'update')->whereNumber('employeeId')->name('update');
        Route::delete('/{employeeId}', 'destroy')->whereNumber('employeeId')->name('destroy');
    });

Route::prefix('admin/attendance-policies')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.attendance-policies.')
    ->controller(AttendancePolicyController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{policyId}', 'update')->whereNumber('policyId')->name('update');
        Route::delete('/{policyId}', 'destroy')->whereNumber('policyId')->name('destroy');
    });

Route::prefix('admin/work-schedules')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.work-schedules.')
    ->controller(WorkScheduleController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{scheduleId}', 'update')->whereNumber('scheduleId')->name('update');
        Route::delete('/{scheduleId}', 'destroy')->whereNumber('scheduleId')->name('destroy');
    });

Route::prefix('admin/schedule-assignments')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.schedule-assignments.')
    ->controller(EmployeeWorkScheduleController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{assignmentId}', 'update')->whereNumber('assignmentId')->name('update');
    });

Route::prefix('admin/holidays')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.holidays.')
    ->controller(HolidayController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/calendars', 'storeCalendar')->name('calendars.store');
        Route::put('/calendars/{calendarId}', 'updateCalendar')->whereNumber('calendarId')->name('calendars.update');
        Route::post('/calendars/{calendarId}/holidays', 'store')->whereNumber('calendarId')->name('store');
        Route::put('/{holidayId}', 'update')->whereNumber('holidayId')->name('update');
        Route::delete('/{holidayId}', 'destroy')->whereNumber('holidayId')->name('destroy');
    });

Route::prefix('admin/badges')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.badges.')
    ->controller(BadgeController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{badgeId}', 'update')->whereNumber('badgeId')->name('update');
        Route::delete('/{badgeId}', 'destroy')->whereNumber('badgeId')->name('destroy');
        Route::post('/{badgeId}/assign', 'assign')->whereNumber('badgeId')->name('assign');
    });

Route::prefix('admin/attendance-devices')
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.attendance-devices.')
    ->controller(AttendanceDeviceController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{deviceId}', 'update')->whereNumber('deviceId')->name('update');
        Route::delete('/{deviceId}', 'destroy')->whereNumber('deviceId')->name('destroy');
    });

Route::get('/admin/attendance-devices/{deviceId}/services', [AttendanceDeviceServiceController::class, 'index'])
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->whereNumber('deviceId')
    ->name('organization-admin.attendance-devices.services.index');

Route::put('/admin/attendance-devices/{deviceId}/services', [AttendanceDeviceServiceController::class, 'update'])
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->whereNumber('deviceId')
    ->name('organization-admin.attendance-devices.services.update');

Route::get('/admin/attendance-sessions', [AttendanceSessionController::class, 'index'])
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->name('organization-admin.attendance-sessions.index');

Route::post('/admin/badge-assignments/{assignmentId}/revoke', [BadgeController::class, 'revoke'])
    ->middleware(['auth:web', 'can:access-organization-admin'])
    ->whereNumber('assignmentId')
    ->name('organization-admin.badge-assignments.revoke');

Route::get('/super-admin/audit-logs/data', [AuditLogController::class, 'index'])
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.audit-logs.index');

Route::prefix('super-admin/organizations')
    ->middleware(['auth:web', 'can:access-super-admin'])
    ->name('super-admin.organizations.')
    ->controller(OrganizationController::class)
    ->group(function () use ($superAdminPage): void {
        Route::get('/', $superAdminPage)->name('page');
        Route::get('/data', 'index')->name('index');
        Route::get('/create', 'form')->name('create');
        Route::get('/{organizationToken}/manage', 'manage')->name('manage');
        Route::get('/{organizationToken}/administrators', 'administrators')->name('administrators.index');
        Route::post('/{organizationToken}/administrators', 'storeAdministrator')->name('administrators.store');
        Route::get('/{organizationToken}/subscription-history', 'subscriptionHistory')->name('subscriptions.history');
        Route::get('/{organizationToken}/invoices', 'invoices')->name('invoices.index');
        Route::post('/{organizationToken}/invoices/{invoiceId}/payments', 'storeInvoicePayment')->whereNumber('invoiceId')->name('invoices.payments.store');
        Route::patch('/{organizationToken}/invoices/{invoiceId}/payments/{paymentId}/verify', 'verifyInvoicePayment')->whereNumber(['invoiceId', 'paymentId'])->name('invoices.payments.verify');
        Route::patch('/{organizationToken}/invoices/{invoiceId}/payments/{paymentId}/reject', 'rejectInvoicePayment')->whereNumber(['invoiceId', 'paymentId'])->name('invoices.payments.reject');
        Route::get('/{organizationToken}/invoices/{invoiceId}/payments/{paymentId}/proof', 'downloadInvoicePaymentProof')->whereNumber(['invoiceId', 'paymentId'])->name('invoices.payments.proof');
        Route::post('/{organizationToken}/subscriptions/{subscriptionId}/invoice', 'generateInvoice')->whereNumber('subscriptionId')->name('invoices.generate');
        Route::get('/{organizationToken}/offer', 'offer')->name('offer');
        Route::put('/{organizationToken}/offer', 'updateOffer')->name('offer.update');
        Route::get('/{organization}/edit', 'form')->whereNumber('organization')->name('edit');
        Route::post('/', 'store')->name('store');
        Route::patch('/{organization}', 'update')->whereNumber('organization')->name('update');
        Route::delete('/{organization}', 'destroy')->whereNumber('organization')->withTrashed()->name('destroy');
        Route::patch('/{organization}/restore', 'restore')->whereNumber('organization')->withTrashed()->name('restore');
        Route::delete('/{organization}/force-delete', 'forceDelete')->whereNumber('organization')->withTrashed()->name('force-delete');
    });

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
