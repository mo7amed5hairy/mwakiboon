<?php

use App\Modules\Employees\Http\Controllers\EmployeeController;
use App\Modules\Employees\Http\Controllers\EmployeeAttachmentController;
use App\Modules\Employees\Http\Controllers\EmployeePermissionController;
use App\Modules\Employees\Http\Controllers\EmployeeSalaryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'user'])->group(function () {

    // الموظفين
    Route::apiResource('employees', EmployeeController::class)->except(['create']);

    // ملحقات الموظف
    Route::apiResource('employee-attachments', EmployeeAttachmentController::class);

    // جلب الدكاترة برقم العيادة
    Route::get('employees/doctors-by-clinic/{clinicId}', [EmployeeController::class, 'getDoctorsByClinic']);

    // جلب الدكاترة برقم الدكتور
    Route::get('employees/doctor/{doctorId}', [EmployeeController::class, 'getDoctorById']);

    // جلب الموظفين اللى مش دكاترة
    Route::get('employees/non-doctors/list', [EmployeeController::class, 'getNonDoctors']);

    // صلاحيات الموظف الأساسية
    Route::post('employee-permissions/main', [EmployeePermissionController::class, 'assignMainPermission']);
    Route::delete('employee-permissions/main/{permissionId}', [EmployeePermissionController::class, 'removeMainPermission']);
    Route::get('employee-permissions/main/{employeeId}', [EmployeePermissionController::class, 'getMainPermissions']);

    // صلاحيات الموظف الفرعية
    Route::post('employee-permissions/sub', [EmployeePermissionController::class, 'assignSubPermission']);
    Route::delete('employee-permissions/sub/{permissionId}', [EmployeePermissionController::class, 'removeSubPermission']);
    Route::get('employee-permissions/sub/{employeeId}', [EmployeePermissionController::class, 'getSubPermissions']);

    // رواتب الموظف
    Route::get('employee-salary/{employeeId}', [EmployeeSalaryController::class, 'getSalaryInfo']);
    Route::get('employee-salary-history/{employeeId}', [EmployeeSalaryController::class, 'getSalaryHistory']);
    Route::get('employee-daily-collection/{employeeId}', [EmployeeSalaryController::class, 'getDailyCollection']);

});
