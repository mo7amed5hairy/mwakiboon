<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\user\EmployeeController;
use App\Http\Controllers\user\EmployeeAttachmentController;
use App\Modules\Employees\Http\Controllers\EmployeePermissionController;
use App\Modules\Employees\Http\Controllers\EmployeeSalaryController;

Route::middleware(['auth:sanctum', 'user'])->group(function () {
    // الموظفين الأساسيين
    Route::apiResource('employees', EmployeeController::class)->except(['create']);

    // ملحقات الموظف
    Route::apiResource('employee-attachments', EmployeeAttachmentController::class);

    // الصلاحيات الرئيسية للموظفين (من موديول Employees)
    Route::post('employee-permissions/assign-main', [EmployeePermissionController::class, 'assignMainPermission']);
    Route::delete('employee-permissions/main/{permissionId}', [EmployeePermissionController::class, 'removeMainPermission']);
    Route::get('employee-permissions/main/{employeeId}', [EmployeePermissionController::class, 'getMainPermissions']);

    // رواتب الموظفين
    Route::get('employee-salaries/{employeeId}/info', [EmployeeSalaryController::class, 'getSalaryInfo']);
    Route::get('employee-salaries/{employeeId}/history', [EmployeeSalaryController::class, 'getSalaryHistory']);
    Route::get('employee-salaries/{employeeId}/daily-collection', [EmployeeSalaryController::class, 'getDailyCollection']);
});
