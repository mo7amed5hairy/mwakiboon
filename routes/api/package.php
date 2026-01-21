 <?php

    use App\Http\Controllers\user\Package\PackageController;
    use App\Http\Controllers\user\Package\PatientPackageController;
    use Illuminate\Support\Facades\Route;

    Route::apiResource('packages', PackageController::class);
    //اضافة باكدج 
    Route::apiResource('patient-packages', PatientPackageController::class)->only(['index', 'store']);
    Route::get('get-sessions',[PatientPackageController::class,'get_sessions']);
    Route::get('session-management',[PatientPackageController::class,'session_management']);