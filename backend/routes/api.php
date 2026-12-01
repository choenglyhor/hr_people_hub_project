<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\PortalController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('api.login');

Route::middleware(['auth:sanctum', 'active', \App\Http\Middleware\SetSqlServerSessionContext::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::post('/password', [AuthController::class, 'changePassword'])->name('api.password.change');

    Route::middleware('password.changed')->group(function () {
        Route::get('/dashboard', [PortalController::class, 'dashboard']);
        Route::get('/profile', [PortalController::class, 'profile']);
        Route::put('/profile', [PortalController::class, 'updateProfile']);
        Route::post('/profile/avatar', [PortalController::class, 'updateAvatar']);
        Route::get('/departments', [PortalController::class, 'departments'])->middleware('role:Admin,HR');
        Route::get('/leave-types', [LeaveController::class, 'types']);

        Route::get('/employees', [EmployeeController::class, 'index']);
        Route::get('/employees/{id}', [EmployeeController::class, 'show'])->whereNumber('id');
        Route::get('/employees/{id}/salary-history', [EmployeeController::class, 'salaryHistory'])->whereNumber('id');
        Route::middleware('role:Admin,HR')->group(function () {
            Route::post('/employees', [EmployeeController::class, 'store']);
            Route::put('/employees/{id}', [EmployeeController::class, 'update'])->whereNumber('id');
            Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])->whereNumber('id');
            Route::get('/audit-logs', [PortalController::class, 'auditLogs']);
        });

        Route::get('/team', [PortalController::class, 'team'])->middleware('role:Manager');

        Route::get('/attendance', [AttendanceController::class, 'index']);
        Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn']);
        Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut']);
        Route::post('/attendance/manual', [AttendanceController::class, 'storeManual'])->middleware('role:Admin,HR');

        Route::get('/leaves', [LeaveController::class, 'index']);
        Route::post('/leaves', [LeaveController::class, 'store']);
        Route::post('/leaves/{id}/approve', [LeaveController::class, 'approve'])->middleware('role:Admin,HR,Manager')->whereNumber('id');
        Route::post('/leaves/{id}/reject', [LeaveController::class, 'reject'])->middleware('role:Admin,HR,Manager')->whereNumber('id');
        Route::post('/leaves/{id}/cancel', [LeaveController::class, 'cancel'])->whereNumber('id');

        Route::get('/payroll/runs', [PayrollController::class, 'index']);
        Route::get('/payroll/runs/{id}', [PayrollController::class, 'runDetails'])->whereNumber('id');
        Route::get('/payroll/payslips/{id}', [PayrollController::class, 'payslip'])->whereNumber('id');
        Route::post('/payroll/generate', [PayrollController::class, 'generate'])->middleware('role:HR');
        Route::post('/payroll/{year}/{month}/lock', [PayrollController::class, 'lock'])->middleware('role:Admin')->whereNumber('year')->whereNumber('month');
        Route::post('/payroll/{year}/{month}/unlock', [PayrollController::class, 'unlock'])->middleware('role:Admin')->whereNumber('year')->whereNumber('month');

        Route::middleware('role:Admin')->prefix('users')->group(function () {
            Route::get('/', [PortalController::class, 'users']);
            Route::post('/', [PortalController::class, 'createUser']);
            Route::patch('/{id}', [PortalController::class, 'updateUser'])->whereNumber('id');
        });
    });
});
