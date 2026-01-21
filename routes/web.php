


<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\auth\AuthController;
use App\Http\Controllers\admin\UserController;
use App\Http\Controllers\admin\ClinicsController;
use App\Http\Controllers\admin\DashboardController;
use App\Http\Controllers\admin\SubPermissionController;
use App\Http\Controllers\admin\MainDepartmentController;
use App\Http\Controllers\admin\MainPermissionController;
use App\Http\Controllers\admin\MainSpecilizationController;
use App\Http\Controllers\admin\EmployeeMainPermissionController;
use App\Http\Controllers\admin\ClinicSubscriptionController;




// routes/web.php




Route::get('/admin/login', [AuthController::class, 'showAdminLoginForm'])->name('login')->middleware('guest');
Route::post('/admin/login', [AuthController::class, 'adminLogin'])->name('admin.login.submit');
Route::post('/admin/logout', [AuthController::class, 'adminLogout'])->name('admin.logout');


Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard')->middleware('auth');
    // صفحة الداش بورد عند الأدمن

    // راوتات ويب لإدارة العيادات
    Route::resource('clinics', ClinicsController::class)->except(['show']);
    Route::get('clinics/{id}', [ClinicsController::class, 'show'])->name('clinics.show');

    // Soft Delete Route
    Route::delete('clinics/{id}/soft-delete', [ClinicsController::class, 'softDelete'])
        ->name('clinics.softDelete');
        
    Route::post('clinics/{id}/restore', [ClinicsController::class, 'restore'])
    ->name('clinics.restore');


    // Hard Delete Route
    Route::delete('clinics/{id}', [ClinicsController::class, 'destroy'])
        ->name('clinics.delete');

    Route::get('all-Clinics', [ClinicsController::class, 'fetchClinics'])->name('clinics.fetch');
    Route::get('users_of_clinic', [ClinicsController::class, 'users_of_clinic'])->name('clinics.users_of_clinic');
    // عرض المستخدمين حسب العيادة
   Route::get('clinics/users/{clinic}', [UserController::class, 'usersByClinic'])
    ->name('clinics.users');

    Route::put('clinics/{id}', [ClinicsController::class, 'update'])->name('clinics.update');

    // صفحة إدارة الأقسام الرئيسية

    Route::get('main-departments', [MainDepartmentController::class, 'create'])->name('main-departments.index');
    Route::get('all-departments', [MainDepartmentController::class, 'fetchAllDepartments'])->name('departments.fetch');
    Route::get('main-departments/{id}', [MainDepartmentController::class, 'show'])->name('main-departments.show');
    Route::post('main-departments', [MainDepartmentController::class, 'store'])->name('main-departments.store');
    Route::put('main-departments/{id}', [MainDepartmentController::class, 'update'])->name('main-departments.update');
    Route::delete('main-departments/{id}', [MainDepartmentController::class, 'destroy'])->name('main-departments.destroy');


    //التخصصات العامة
    Route::get('main-specilizations', [MainSpecilizationController::class, 'create'])->name('main-specilizations.index');
    Route::get('all-specilizations', [MainSpecilizationController::class, 'fetchAllSpecilizations'])->name('specilizations.fetch');
    Route::get('main-specilizations/{id}', [MainSpecilizationController::class, 'show'])->name('main-specilizations.show');
    Route::post('main-specilizations', [MainSpecilizationController::class, 'store'])->name('main-specilizations.store');
    Route::put('main-specilizations/{id}', [MainSpecilizationController::class, 'update'])->name('main-specilizations.update');
    Route::delete('main-specilizations/{id}', [MainSpecilizationController::class, 'destroy'])->name('main-specilizations.destroy');

    // صلاحيات رئيسية 
    Route::get('main-permissions', [MainPermissionController::class, 'create'])->name('main-permissions.index');
    Route::get('all-permissions', [MainPermissionController::class, 'fetchAllPermissions'])->name('main-permissions.fetch');
    Route::post('main-permissions', [MainPermissionController::class, 'store'])->name('main-permissions.store');
    Route::get('main-permissions/{id}', [MainPermissionController::class, 'show'])->name('main-permissions.show');
    Route::put('main-permissions/{id}', [MainPermissionController::class, 'update'])->name('main-permissions.update');
    Route::delete('main-permissions/{id}', [MainPermissionController::class, 'destroy'])->name('main-permissions.destroy');


    // الصلاحيات الفرعية (sub-permissions)
    Route::get('sub-permissions', [SubPermissionController::class, 'create'])->name('sub-permissions.index');
    Route::get('all-sub-permissions', [SubPermissionController::class, 'fetchAllSubPermissions'])->name('sub-permissions.fetch');
    Route::get('sub-permissions/{id}', [SubPermissionController::class, 'show'])->name('sub-permissions.show');
    Route::post('sub-permissions', [SubPermissionController::class, 'store'])->name('sub-permissions.store');
    Route::put('sub-permissions/{id}', [SubPermissionController::class, 'update'])->name('sub-permissions.update');
    Route::delete('sub-permissions/{id}', [SubPermissionController::class, 'destroy'])->name('sub-permissions.destroy');


    // عرض كل المستخدمين
    Route::get('users', [UserController::class, 'create'])->name('users.create');
    Route::get('fetch-users', [UserController::class, 'fetchAllUsers'])->name('users.index');
    // عرض مستخدم واحد
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    // تعديل مستخدم (عرض فورم التعديل)
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    // تحديث بيانات المستخدم
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    // حذف المستخدم
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');


    /****************  اضافة صلاحيات رئيسية لموظفين  ***************/
    //  الصلاحيات الرئيسية
    Route::get('employee-main-permissions', [EmployeeMainPermissionController::class, 'fetchAllEmployeeMainPermissions'])
        ->name('employee-main-permissions.fetch');
    // عرض صلاحية رئيسية معينة
    Route::get(
        'employee-main-permissions-show/{employeeId}',
        [EmployeeMainPermissionController::class, 'showSpecificEmployeeMainPermissions']
    )->name('emp.showEditPermissions');

    // إنشاء صفحة صلاحيات 
    Route::get('employee-main-permissions/create', [EmployeeMainPermissionController::class, 'create'])
        ->name('employee-main-permissions.create');
    // تعديل صلاحية رئيسية معينة
    Route::get('employee-main-permissions/{employee_main_permission}/edit', [EmployeeMainPermissionController::class, 'edit'])
        ->name('employee-main-permissions.edit');

    // تحديث صلاحية رئيسية معينة
    Route::put('employee-main-permissions/{employeeId}', [EmployeeMainPermissionController::class, 'update'])
        ->name('employee-main-permissions.update');

    // حذف صلاحية رئيسية معينة
    Route::delete('employee-main-permissions/{employee_main_permission}', [EmployeeMainPermissionController::class, 'destroy'])
        ->name('employee-main-permissions.destroy');



    /************   ادارة عيادات***********/
    
    
    
        // عرض كل الاشتراكات
        Route::get('/clinic-subscriptions', [ClinicSubscriptionController::class, 'index'])
            ->name('clinic_subscriptions.index');
        
        
        // تخزين الاشتراك الجديد
        Route::post('/clinic-subscriptions', [ClinicSubscriptionController::class, 'store'])
            ->name('clinic_subscriptions.store');
        
        // عرض تفاصيل اشتراك واحد
        Route::get('/clinic-subscriptions/{id}', [ClinicSubscriptionController::class, 'show'])
            ->name('clinic_subscriptions.show');
        
        // فورم تعديل اشتراك
        Route::get('/clinic-subscriptions/{id}/edit', [ClinicSubscriptionController::class, 'edit'])
            ->name('clinic_subscriptions.edit');
        
        // تحديث الاشتراك
        Route::post('/clinic-subscriptions/{id}', [ClinicSubscriptionController::class, 'update'])
            ->name('clinic_subscriptions.update');
        
        // حذف اشتراك
        Route::delete('/clinic-subscriptions/{id}', [ClinicSubscriptionController::class, 'destroy'])
            ->name('clinic_subscriptions.destroy');


});
