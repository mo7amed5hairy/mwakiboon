<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\DietTypeController;
use App\Http\Controllers\auth\AuthController;
use App\Http\Controllers\LifestyleController;
use App\Http\Controllers\user\FoodController;
use App\Http\Controllers\user\RoomController;
use App\Http\Controllers\admin\UserController;
use App\Http\Controllers\user\ClauseController;
use App\Http\Controllers\ExerciseTypeController;
use App\Http\Controllers\user\GetDataController;
use App\Http\Controllers\user\PatientController;
use App\Http\Controllers\admin\ClinicsController;
use App\Http\Controllers\NutritionInfoController;
use App\Http\Controllers\user\CategoryController;
use App\Http\Controllers\user\EmployeeController;
use App\Http\Controllers\user\RoomTypeController;
use App\Http\Controllers\user\SubStoreController;
use App\Http\Controllers\user\SupplierController;
use App\Http\Controllers\GoalAssessmentController;
use App\Http\Controllers\MedicalHistoryController;
use App\Http\Controllers\PatientProgramController;
use App\Http\Controllers\user\ClinicLabController;
use App\Http\Controllers\user\ComplaintController;
use App\Http\Controllers\user\MainStoreController;
use App\Http\Controllers\user\ClinicTestController;
use App\Http\Controllers\user\FemaleTestController;
use App\Http\Controllers\user\MedicationController;
use App\Http\Controllers\user\UserClinicController;
use App\Http\Controllers\user\AppointmentController;
use App\Http\Controllers\user\BirthRecordController;
use App\Http\Controllers\user\ExpenseItemController;
use App\Http\Controllers\user\DailyClosingController;
use App\Http\Controllers\user\EyeDiagnosisController;
use App\Http\Controllers\user\EyeInputTypeController;
use App\Http\Controllers\user\ToothImplantController;
use App\Http\Controllers\user\ClinicPackageController;
use App\Http\Controllers\user\DentalImplantController;
use App\Http\Controllers\user\ExpenseReportController;
use App\Http\Controllers\user\PaymentMethodController;
use App\Http\Controllers\user\SubStoreStockController;
use App\Http\Controllers\admin\SubPermissionController;
use App\Http\Controllers\PatientExerciseTypeController;
use App\Http\Controllers\PhysicalMeasurementController;
use App\Http\Controllers\user\ClinicPharmacyController;
use App\Http\Controllers\user\ClinicScheduleController;
use App\Http\Controllers\user\EntExaminationController;
use App\Http\Controllers\user\GyneCaseRecordController;
use App\Http\Controllers\user\HrSalaryRecordController;
use App\Http\Controllers\user\InsuranceClaimController;
use App\Http\Controllers\user\InsurancePriceController;
use App\Http\Controllers\user\MedicationDoseController;
use App\Http\Controllers\user\PatientBookingController;
use App\Http\Controllers\user\PatientRecordsController;
use App\Http\Controllers\user\ToothProcedureController;
use App\Http\Controllers\admin\MainDepartmentController;
use App\Http\Controllers\admin\MainPermissionController;
use App\Http\Controllers\PatientDailyProgressController;
use App\Http\Controllers\user\ClinicProcedureController;
use App\Http\Controllers\user\DentalInputTypeController;
use App\Http\Controllers\user\DispensingIssueController;
use App\Http\Controllers\user\ExpirationCheckController;
use App\Http\Controllers\user\EyePrescriptionController;
use App\Http\Controllers\user\InsuranceIncomeController;
use App\Http\Controllers\user\PatientsInvoiceController;
use App\Http\Controllers\user\RootCanalReportController;
use App\Http\Controllers\user\SupplierInvoiceController;
use App\Http\Controllers\user\AccountingReportController;
use App\Http\Controllers\user\ChildExaminationController;
use App\Http\Controllers\user\ChildVaccinationController;
use App\Http\Controllers\user\ClinicAttachmentController;
use App\Http\Controllers\user\CoverageCategoryController;
use App\Http\Controllers\user\DoctorCommitionsController;
use App\Http\Controllers\user\GynecologyRecordController;
use App\Http\Controllers\user\InsuranceCompanyController;
use App\Http\Controllers\user\MedicalConditionController;
use App\Http\Controllers\user\ClinicsDepartmentController;
use App\Http\Controllers\user\ClinicVaccinationController;
use App\Http\Controllers\user\InsuranceResponseController;
use App\Http\Controllers\user\PatientAttachmentController;
use App\Http\Controllers\user\PregnancyFollowupController;
use App\Http\Controllers\admin\MainSpecilizationController;
use App\Http\Controllers\user\EmployeeAttachmentController;
use App\Http\Controllers\user\ExpiredMedicationsController;
use App\Http\Controllers\user\EyeVisionDiagnosisController;
use App\Http\Controllers\user\PatientExaminationController;
use App\Http\Controllers\user\GlassesPrescriptionController;
use App\Http\Controllers\user\NutritionAssessmentController;
use App\Http\Controllers\user\PatientInvoiceItemsController;
use App\Http\Controllers\user\PatientPrescriptionController;
use App\Http\Controllers\user\PhysicalTherapyPlanController;
use App\Http\Controllers\user\PhysicalTherapyEntryController;
use App\Http\Controllers\admin\ClinicsSpecilizationController;
use App\Http\Controllers\admin\EmployeeSubPermissionController;
use App\Http\Controllers\user\InternalMedicineRecordController;
use App\Http\Controllers\user\PhysicalTherapyBookingController;
use App\Http\Controllers\user\SupplierInvoicePaymentController;
use App\Http\Controllers\admin\EmployeeMainPermissionController;
use App\Http\Controllers\user\AddEmployeeSubPermissionController;
use App\Http\Controllers\user\PhysicalTherapyDiagnosisController;
use App\Http\Controllers\user\AddEmployeeMainPermissionController;
use App\Http\Controllers\user\InsuranceCompanyAttachmentController;
use App\Http\Controllers\user\LaserTreatmentPlanController;
use App\Http\Controllers\user\LaserDiagnosisController;
use App\Http\Controllers\user\LaserBookingController;
use App\Http\Controllers\user\LaserPlansController;
use App\Http\Controllers\user\LaserTypesController;
use App\Http\Controllers\auth\ResetPasswordController;
use App\Http\Controllers\auth\ForgotPasswordController;

// mobile controllers
use App\Http\Controllers\mobile\PatientLoginController;
use App\Http\Controllers\mobile\PatientForgotPasswordController;
use App\Http\Controllers\mobile\PatientAllInvoicesController;
use App\Http\Controllers\mobile\patientAllPrescriptionsController;
use App\Http\Controllers\mobile\PatientAllAppointmentsController;
use App\Http\Controllers\mobile\DoctorsController;
use App\Http\Controllers\mobile\PatientClinicController;
use App\Http\Controllers\mobile\PatientNotificationsController;



use App\Http\Controllers\mobile\MobileClinicController;




Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('api.login');    // Add the name to the login route
});

//فحص مدة صلاحية التوكن
Route::get('validate-token', [AuthController::class, 'validateToken']);
Route::get('getClosingBalance', [AuthController::class, 'getClosingBalance']);

// إعادة تعيين كلمة المرور
Route::post('reset-password', [ResetPasswordController::class, 'changePassword']);


   Route::post('sendOtp', [ForgotPasswordController::class, 'sendOtp']);
   Route::post('verifyOtp', [ForgotPasswordController::class, 'verifyOtp']);




Route::middleware(['auth:sanctum', 'admin'])->group(function () {

    //الأقسام الرئيسية  
    Route::get('main-departments/{id}', [MainDepartmentController::class, 'show']);
    Route::post('main-departments', [MainDepartmentController::class, 'store']);
    Route::put('main-departments/{id}', [MainDepartmentController::class, 'update']);
    Route::delete('main-departments/{id}', [MainDepartmentController::class, 'destroy']);


    //التخصصات العامة
    Route::get('main-specilizations/{id}', [MainSpecilizationController::class, 'show']);
    Route::post('main-specilizations', [MainSpecilizationController::class, 'store']);
    Route::put('main-specilizations/{id}', [MainSpecilizationController::class, 'update']);
    Route::delete('main-specilizations/{id}', [MainSpecilizationController::class, 'destroy']);

    // اضافة عيادة جديدة
    Route::apiResource('clinics', ClinicsController::class);
    Route::delete('clinics/{id}/soft-delete', [ClinicsController::class, 'softDelete']);

    // //الصلاحيات الرئيسية
    // Route::apiResource('main-permissions', MainPermissionController::class);

    // صلاحيات رئيسية - Main Permissions Routes
    Route::post('main-permissions', [MainPermissionController::class, 'store']);
    Route::get('main-permissions/{id}', [MainPermissionController::class, 'show']);
    Route::put('main-permissions/{id}', [MainPermissionController::class, 'update']);
    Route::delete('main-permissions/{id}', [MainPermissionController::class, 'destroy']);


    //الصلاحيات الفرعية
    // Route::apiResource('sub-permissions', SubPermissionController::class);

    // الصلاحيات الفرعية (sub-permissions)
    Route::get('sub-permissions/{id}', [SubPermissionController::class, 'show']);       // عرض عنصر واحد
    Route::post('sub-permissions', [SubPermissionController::class, 'store']);          // إضافة عنصر جديد
    Route::put('sub-permissions/{id}', [SubPermissionController::class, 'update']);     // تحديث العنصر
    Route::delete('sub-permissions/{id}', [SubPermissionController::class, 'destroy']); // حذف العنصر


    //الصلاحيات الأساسية للموظفين
    Route::apiResource('employee-main-permissions', EmployeeMainPermissionController::class)
        ->except(['store']);

    //الصلاحيات الفرعية للموظفين
    Route::apiResource('employee-sub-permissions', EmployeeSubPermissionController::class)
        ->except(['store']);

    //المستخدمين
    Route::apiResource('users', UserController::class)->except(['store', 'create']);


    // التخصصات الخاصة بالعيادة
    Route::apiResource('clinics-specilizations', ClinicsSpecilizationController::class);
});




//user 
Route::middleware(['auth:sanctum', 'user'])->group(function () {
    require __DIR__ . '/api/package.php';


    // استرجاع كلمة المرور
    Route::post('resetPassword', [ForgotPasswordController::class, 'resetPassword']);
    
    // الموظفين
    Route::apiResource('employees', EmployeeController::class)->except(['create']);

    // اضافة عيادة جديدة
    Route::get('/clinic_info', [UserClinicController::class, 'show']);


    // تعديل بيانات العيادة
     Route::post('clinic_info_update', [UserClinicController::class, 'update']);

    //اضافة اقسام العيادة
    Route::apiResource('clinics-departments', ClinicsDepartmentController::class);


    //مواعيد العيادة
    Route::apiResource('clinic-schedules', ClinicScheduleController::class);

    //ملحقات العيادة
    Route::apiResource('clinic-attachments', ClinicAttachmentController::class);

    //  اضافة تطعيمات العيادة
    Route::apiResource('clinic-vaccinations', ClinicVaccinationController::class);

    //ملحقات الموظف
    Route::apiResource('employee-attachments', EmployeeAttachmentController::class);

    //اضافة الصلاحيات الأساسية للموظف
    Route::apiResource('assign-employee-main-permissions', AddEmployeeMainPermissionController::class);

    //اضافة الصلاحيات الفرعية للموظف
    Route::apiResource('assign-employee-sub-permissions', AddEmployeeSubPermissionController::class);

    //اضافة إجراءات عيادة
    Route::apiResource('clinic-procedures', ClinicProcedureController::class);

    //اضافة المختبرات للعيادة
    Route::apiResource('clinic-labs', ClinicLabController::class);
    //اضافة الفحوصات للعيادة
    Route::post('clinic-test/{clinic_lab_id}', [ClinicTestController::class, 'store']);
    Route::apiResource('clinic-tests', ClinicTestController::class)->except(['store']);

    //اضافة باقات للعيادة
    Route::apiResource('clinic-packages', ClinicPackageController::class);

    //اضافة صيدلية للعيادة
    Route::apiResource('clinic-pharmacies', ClinicPharmacyController::class);

    // اضافة جرعات الأدوية
    Route::apiResource('medication-doses', MedicationDoseController::class);

    // اضافة دواء
    Route::apiResource('medications', MedicationController::class);

    // اضافة مدخلات العلاج الطبيعي
    Route::apiResource('physical-therapy-entries', PhysicalTherapyEntryController::class);

    Route::get('get-PhysicalEntries-By-Type', [PhysicalTherapyEntryController::class, 'getPhysicalEntriesByTpe']);


    // اضافة أنواع مدخلات العيون
    Route::apiResource('eye-input-types', EyeInputTypeController::class);

    // اضافة مدخلات فحوصات النساء
    Route::apiResource('female-tests', FemaleTestController::class);


    // اضافة التشخيصات العيون
    Route::apiResource('eye-diagnoses', EyeDiagnosisController::class);


    // اضافة نواع مدخلات الاسنان
    Route::apiResource('dental-input-types', DentalInputTypeController::class);

    // اضافة الموردين
    Route::apiResource('suppliers', SupplierController::class);

    // اضافة الفئات
    Route::apiResource('categories', CategoryController::class);

    //   جلب المنتجات (الموجودة مسبقا) من جدول  المخازن   
    Route::post('/products-by-category-status', [CategoryController::class, 'getProductsByCategoryAndStatus']);


    // اضافة المخازن
    Route::apiResource('main-store', MainStoreController::class)->except(['create', 'store']);

    // اضافة فواتر الموردين
    Route::apiResource('supplier-invoices', SupplierInvoiceController::class);


    // سداد فواتير الموردين
    Route::apiResource('supplier-invoice-payments', SupplierInvoicePaymentController::class);

    // اضافة المخازن الفرعية
    Route::apiResource('sub-stores', SubStoreController::class);

    //  عمل صرف أدوية أو مستلزمات طبية
    Route::apiResource('dispenses-issues', SubStoreStockController::class);

    // اضافة شركات التامين
    Route::apiResource('insurance-companies', InsuranceCompanyController::class);

    // اضافة فئات التغطية
    Route::apiResource('coverage-categories', CoverageCategoryController::class);

    // اضافة لائحة الأسعار 
    Route::apiResource('insurance-prices', InsurancePriceController::class);

    // اضافة المرضى
    Route::apiResource('patients', PatientController::class);
    
    //البحث عن مريض
    Route::get('/search-patient', [PatientController::class, 'searchPatient']);


    //  اضافة ملحقات المرضى
    Route::apiResource('patient-attachments', PatientAttachmentController::class);

    // جلب الدكاترة برقم التخصص
    Route::post('/doctors-by-specialization', [PatientController::class, 'getDoctorsByMainSpecialization']);
    // جلب فئات التغطية برقم شركة التامين
    Route::get('/coverage-categories-by-company', [PatientController::class, 'getCoverageCategoriesByCompany']);


    // اضافة  المطالبات
    Route::apiResource('insurance-claims', InsuranceClaimController::class);

    // اضافة ردود المطالبات
    Route::apiResource('insurance-responses', InsuranceResponseController::class);

    // اضافة الوارد أو الإيردات 
    Route::apiResource('insurance-incomes', InsuranceIncomeController::class);

    // اضافة فواتير المرضى
    Route::apiResource('patients-invoices', PatientsInvoiceController::class);
    
    // استعراض تفاصيل فاتورة
    Route::get('/patients-invoices-by-no', [PatientsInvoiceController::class, 'getInvByNo']);

    Route::post('/storeAndClose', [PatientsInvoiceController::class, 'storeAndClose']);

    // سداد فواتير المرضى
    Route::post('/record-payment', [PatientsInvoiceController::class, 'recordPayment']);


    // Route::post('/delete-patient-invoice-items', [PatientInvoiceItemsController::class, 'removeItemsFromInvoice']);

    // اضافة مرفقات شركات التامين
    Route::apiResource('insurance-company-attachments', InsuranceCompanyAttachmentController::class);

    //  الأدوية منتهية الصلاحية
    Route::apiResource('expired-medications', ExpiredMedicationsController::class);

    // اضافة طرق الدفع
    Route::apiResource('payment-methods', PaymentMethodController::class);

    // اضافة بنود المصروفات
    Route::apiResource('expense-items', ExpenseItemController::class);

    // اضافة تقارير المصروفات
    Route::apiResource('expense-reports', ExpenseReportController::class);

    // اضافة أنواع الغرف
    Route::apiResource('room-types', RoomTypeController::class);

    // اضافة الغرف
    Route::apiResource('rooms', RoomController::class);

    //ارسال اشعارات بالمنتجات منتهية الصلاحية
    Route::get('/check-expired', [ExpirationCheckController::class, 'checkExpiredProducts']);

    // تحديث الإشعار كمقروء
    Route::post('/mark_as_read', [ExpirationCheckController::class, 'markAsRead']);

    // اضافة الحالات الصحية
    Route::apiResource('medical-conditions', MedicalConditionController::class);

    //  جلب الدكاترة برقم العيادة
    Route::get('get-doctors-by-clinic', [EmployeeController::class, 'doctorsByClinic']);

    //  جلب الدكاترة برقم الدكتور
    Route::get('get-doctors-by-id', [EmployeeController::class, 'doctorsByID']);

    // حجز مواعيد
    Route::apiResource('appointments', AppointmentController::class);

    //جلب المرضى اللى العيادة بتاعتهم مطابقة لعيادة المستخدم المسجل دخول
    Route::get('get-patients-for-same-user-clinic', [GetDataController::class, 'getPatientsFromSameClinic']);

    // جلب  الفواتير المغلقة  للمريض
    Route::get('get-ClosedInvoices-ByPatient', [GetDataController::class, 'getClosedInvoicesByPatient']);
   

    // جلب المبالغ المالية اللى تخص الدكتور (مرتب اساسى - علاوات - خصم - مكافأة - المبلغ المستحق)
    Route::get('get-Doctor-Salary-Summary', [GetDataController::class, 'getSalarySummary']);



    // جلب الأصناف طبقا لنوع طريقة الدفع الخاصة بالمريض
    Route::get('get-patient-items', [GetDataController::class, 'getPatientItems']);
    
       // جلب الأصناف طبقا للنوع
    Route::get('get-Items-By-Type', [GetDataController::class, 'getItemsByType']);
    
    
       // جلب الأصناف لما تستقبل (source_id,type,doctor_id)
    Route::get('get-Items-only', [GetDataController::class, 'getPatientItemsOnly']);
    
    
    
    
    
    // جلب اجراءات الدكتور
    Route::get('get-doctor-procedures', [GetDataController::class, 'getDoctorProcedures']);


    // جلب  الفواتير المفتوحة للمريض
    Route::get('get-OpenedInvoices-ByPatient', [GetDataController::class, 'getOpenedInvoicesByPatient']);


    Route::post('/get-Items-By-TypeID', [GetDataController::class, 'getItemsByTypeID']);

    //جلب المواعيد الفاضية المتاحة للحجز
    Route::get('/getAvailableSlots', [GetDataController::class, 'getAvailableSlots']);
    
        //خاص باليزر 
    Route::get('/getAvailableSlotsForLeaser', [GetDataController::class, 'getAvailableSlotsForLeaser']);
    
    // جلب المنتجات او الإجراءات او الفحوصات الغير مضافة فى جدول لائحة الأسعار للتأمين
    Route::get('/getAvailableItemsForInsurance', [GetDataController::class, 'getAvailableItemsForInsurance']);


    Route::post('/getAndStoreAvailableItemsForInsurance', [GetDataController::class, 'getAndStoreAvailableItemsForInsurance']);


    




    // حجوزات المرضى
    Route::apiResource('patient-bookings', PatientBookingController::class);
    //سجلا ت المرضى
    Route::get('patient-records', [PatientRecordsController::class, 'index']);
    // فواتير المرضى    
    Route::get('patient-invoices', [PatientsInvoiceController::class, 'getInvoicesByPatientId']);
    
        // فواتير المرضى كلها لنفس العيادة
    Route::get('All-patient-invoices', [PatientsInvoiceController::class, 'getAllPatientInvoicesForClinic']);
    
    // فواتير المرضى المغلقة لنفس العيادة
    Route::get('closed-invoices', [PatientsInvoiceController::class, 'getClosedInvoicesByClinic']);
    
    // فواتير المرضى المفتوحة لنفس العيادة
    Route::get('opened-invoices', [PatientsInvoiceController::class, 'getOpenedInvoicesByClinic']);

    // اضافة روشتة المرضى
    Route::apiResource('patient-prescriptions', PatientPrescriptionController::class);

    // اضافة شكاوى المرضى
    Route::apiResource('complaints', ComplaintController::class);


    // اضافة فحوصات الأطفال
    Route::apiResource('child-examinations', ChildExaminationController::class);
    // اضافة العيون فى ملف المريض
    Route::apiResource('eye-prescriptions', EyePrescriptionController::class);
    // اضافة فحوصات المرضى
    Route::apiResource('patient-examinations', PatientExaminationController::class);

    // اضافة وصفة النظارة
    Route::apiResource('glasses-prescriptions', GlassesPrescriptionController::class);
    // routes/api.php

    // (ملف المريض) اضافة التشخيصات العيون
    Route::apiResource('eye-vision-diagnoses', EyeVisionDiagnosisController::class);

    // (ملف المريض) اضافة إجراءات الاسنان
    Route::apiResource('tooth-procedures', ToothProcedureController::class);

    // (ملف المريض) جلب الإجراءات التى تتبع تخصص أسنان]
    Route::get('get-dental-various-procedures', [GetDataController::class, 'getDentalVariousProcedures']);

    // (ملف المريض) اضافة طب لب الاسنان
    Route::apiResource('root-canal-reports', RootCanalReportController::class);

    // (ملف المريض) اضافة  تعويضات سنية ثابتة
    Route::apiResource('dental-implants', DentalImplantController::class);

    // (ملف المريض) اضافة زراعة الأسنان 
    Route::apiResource('tooth-implants', ToothImplantController::class);
    // (ملف المريض) الباطنة
    Route::apiResource('internal-medicine-records', InternalMedicineRecordController::class);


    // (ملف المريض) اضافة تطعيمات الأطفال
    Route::apiResource('child-vaccinations', ChildVaccinationController::class);

    // (ملف المريض)  الأنف والأذن والحنجرة
    Route::apiResource('ent-examinations', EntExaminationController::class);

    // (ملف المريض)  النساء والتوليد(بيانات الحالة)
    Route::apiResource('gyne-case-records', GyneCaseRecordController::class);

    // (ملف المريض)  النساء والتوليد(النسائية)
    Route::apiResource('gynecology-records', GynecologyRecordController::class);

    // (ملف المريض)  النساء والتوليد(متابعة الحمل)
    Route::apiResource('pregnancy-followups', PregnancyFollowupController::class);

    // (ملف المريض)  النساء والتوليد(الولادة)
    Route::apiResource('birth-records', BirthRecordController::class);

    // (HR)  سجل الموارد البشرية
    Route::apiResource('hr-salary-records', HrSalaryRecordController::class);

    // (HR)  رواتب الموظف خلال كل الشهور 
    Route::get('get-employee-total-salary', [HrSalaryRecordController::class, 'getEmployeeTotalSalary']);

    

    //   // (ملف المريض)  موديول العلاج الطبيعى(التشخيص)
    Route::apiResource('physical-therapy-diagnoses', PhysicalTherapyDiagnosisController::class);


    //   // (ملف المريض)  موديول العلاج الطبيعى(الخطط العلاجية)
    Route::apiResource('therapy-plans', PhysicalTherapyPlanController::class);

    //   // (ملف المريض)  موديول العلاج الطبيعى(تحديد موعد)
    Route::post('therapy-schedule-session', [PhysicalTherapyBookingController::class, 'scheduleSession']);
    Route::put('therapy-schedule-session/{sessionId}', [PhysicalTherapyBookingController::class, 'updateScheduledSession']);
    Route::get('all-therapy-schedule-session', [PhysicalTherapyBookingController::class, 'index']);
    Route::delete('therapy-schedule-session/{sessionId}', [PhysicalTherapyBookingController::class, 'destroy']);

    //   // (ملف المريض)  موديول العلاج الطبيعى(حجز موعد)
    Route::apiResource('therapy-bookings', PhysicalTherapyBookingController::class);
    
    
    
        // (ملف المريض) ادخالات الليزر (أنواع العلاج)
    Route::apiResource('laser-treatment-plans', LaserTreatmentPlanController::class);

    // (ملف المريض) ادخالات الليزر (أنواع الليزر)
    Route::apiResource('laser-types', LaserTypesController::class);

    // (ملف المريض) ادخالات الليزر  (الخطط العلاجية)
    Route::apiResource('laser-plans', LaserPlansController::class);

    // (ملف المريض) ادخالات الليزر  ( التشخيص)
    Route::apiResource('laser-diagnoses', LaserDiagnosisController::class);


        // (ملف المريض) ادخالات الليزر (تحديد موعد)
    Route::post('laser-schedule-session', [LaserBookingController::class, 'laserscheduleSession']);
    Route::put('laser-schedule-session/{sessionId}', [LaserBookingController::class, 'laserupdateScheduledSession']);
    Route::get('all-laser-schedule-session', [LaserBookingController::class, 'index']);
    Route::delete('laser-schedule-session/{sessionId}', [LaserBookingController::class, 'destroy']);


    // *****************************     موديول التغذية   *******************************

    //    (ملف المريض)  موديول التغذية  ( مدخلات التغذية)
    Route::apiResource('exercise-types', ExerciseTypeController::class);
    //  موديول التغذية أنواع التخسيس ( ملف المريض) 
    Route::apiResource('diet-types', DietTypeController::class);
    //   (ملف المريض)  موديول التغذية  (القياسات الجسدية)
    Route::apiResource('physical-measurements', PhysicalMeasurementController::class);

    //   (ملف المريض)  موديول التغذية  ( اللايف استايل)
    Route::apiResource('lifestyles', LifestyleController::class);
    //   (ملف المريض)  موديول التغذية  ( أنواع تمارين المريض)
    Route::apiResource('patient-exercise-types', PatientExerciseTypeController::class);

    // (ملف المريض)  موديول التغذية  (  التاريخ الطبى)
    Route::apiResource('medical-history', MedicalHistoryController::class);

    // (ملف المريض)  موديول التغذية  ( معلومات التغذية)
    Route::apiResource('nutrition-info', NutritionInfoController::class);

    // (ملف المريض)  موديول التغذية  ( تقييم الهدف)
    Route::apiResource('goal-assessments', GoalAssessmentController::class);

    // (ملف المريض)  موديول التغذية  ( البرامج الطبية)
    Route::apiResource('patient-programs', PatientProgramController::class);

    // (ملف المريض)  موديول التغذية  ( المتابعة اليومية)
    Route::apiResource('patient-daily-progresses', PatientDailyProgressController::class);

    // (ملف المريض)  موديول التغذية  ( المواد الغذائية)
    Route::get('/foods', [FoodController::class, 'index']);
    Route::get('/food_categories', [FoodController::class, 'food_categories']);

    // (ملف المريض)  موديول التغذية  ( التشخيص)
    Route::apiResource('/nutrition-assessment', NutritionAssessmentController::class);


    // *****************************     التقارير الحسابية   ***************************************


    // تقارير شئون الموظفين
    Route::get('reports/employee-transactions', [AccountingReportController::class, 'employeeTransactionsReport']);

    // تقارير المشتريات
    Route::get('reports/supplierInvoicesReport', [AccountingReportController::class, 'supplierInvoicesReport']);

    // تقارير مدفوعات مسددة
    Route::get('reports/patientPaymentsReport', [AccountingReportController::class, 'patientPaymentsReport']);

    // تقارير مدفوعات غير مسددة
    Route::get('reports/unpaidInvoices', [AccountingReportController::class, 'unpaidInvoices']);

    // تقارير الأرباح والخسائر
    Route::get('reports/monthlyProfitLoss', [AccountingReportController::class, 'monthlyProfitLoss']);

    // تقارير الاحصائيات
    Route::get('reports/Dashboardstatistics', [AccountingReportController::class, 'Dashboardstatistics']);


     // احصائيات العيادة الشهرية والسنوية 
    Route::get('reports/clinicProfitStats', [AccountingReportController::class, 'clinicProfitStats']);
    
    
    //جدول البنود
    Route::apiResource('clauses', ClauseController::class);
    
    //جدول المصروفات
    Route::apiResource('expenses', ExpenseController::class);
    
    // جلب اجمالى ايردات الموظف خلال تاريخ معين او خلال اليوم
    Route::get('employee-daily-collection', [DailyClosingController::class, 'getEmployeeDailyCollection']);

    // حفظ تقفيل اليومية للموظف
    Route::apiResource('employee-daily-closing', DailyClosingController::class);
  
    // جدول عمولات الدكتور (شاشة التقارير)
    Route::get('doctor-commissions', [DoctorCommitionsController::class, 'doctorRevenue']);

    // اجمالى ايرادات العيادة 
    Route::get('clinic-revenue-items', [DoctorCommitionsController::class, 'getClinicRevenueItems']);

   // جلب الموظفين اللى مش  دكاترة
      Route::get('get-employees-not-doctors', [GetDataController::class, 'getemployeesnotdoctors']);
      

    
});






// routes for both admin and user
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('main-departments', [MainDepartmentController::class, 'index']);
    Route::get('main-specilizations', [MainSpecilizationController::class, 'index']);
    Route::get('main-permissions', [MainPermissionController::class, 'index']);
    Route::get('sub-permissions', [SubPermissionController::class, 'index']);
    Route::get('clinics-specilizations', [ClinicsSpecilizationController::class, 'index']);
    Route::get('medication-doses', [MedicationDoseController::class, 'index']);
    Route::get('medications', [MedicationController::class, 'index']);
    Route::get('complaints', [ComplaintController::class, 'index']);
    



});


Route::get('mobile-main-specilizations', [MainSpecilizationController::class, 'specilizations_for_mobile']);


Route::get('/test-curl', [PatientsInvoiceController::class, 'testCurl']);



    // api to create clinic from mobile without need to auth
    Route::post('/create-mobile-clinic', [MobileClinicController::class, 'store']);


        // حذف عيادة موبايل
Route::delete('delete-account', [MobileClinicController::class, 'MobileDeleteClinic'])
    ->middleware(['auth:sanctum', 'user']);

    // تسجيل دخول المريض
    Route::post('patient/login', [PatientLoginController::class, 'login']);


    
    // إعادة تعيين كلمة المرور للمريض
   Route::post('patient-sendOtp', [PatientForgotPasswordController::class, 'PatientSendOtp']);
   Route::post('patient-resendOtp', [PatientForgotPasswordController::class, 'PatientResendOtp']);
   Route::post('patient-verifyOtp', [PatientForgotPasswordController::class, 'PatientVerifyOtp']);
   Route::post('patient-changepassword', [PatientForgotPasswordController::class, 'PatientChangePassword']);
   Route::post('patient-resetpassword', [PatientForgotPasswordController::class, 'PatientResetPassword']);
   
   




// بعد تسجيل الدخول
Route::middleware('auth:patient')->group(function () {

    Route::get('/patient/profile', function () {
        return auth('patient')->user();
    });
    




// كل الزيارت الطبية للمريض
Route::get('patient_total_appointments', [PatientAllAppointmentsController::class, 'getPatientTotalAppointments']);


// جلب التخصصات
Route::get('All_specilizations', [DoctorsController::class, 'getClinicSpecilizations']);

// اظهار اسم الدكاترة وتخصصاتهم عند ارسال التخصص   
Route::get('doctor_specilizations', [DoctorsController::class, 'doctorSpecilizations']);

// المواعيد المتاحة للحجز
Route::get('doctor_available_slots', [DoctorsController::class, 'getDoctorAvailableSlots']);

// جلب نوع الخدمة أو الإجراء
Route::get('get_patient_procedures', [DoctorsController::class, 'getPatientItemsFromToken']);

// حجز موعد لمريض
Route::post('take_appointment', [DoctorsController::class, 'takeAppointment']);

// حجز موعد لمريض
Route::get('patient_clinics', [PatientClinicController::class, 'myClinics']);

// اشعارات المريض كمقروءة
Route::post('/patient_notifications/{id}/read', [PatientNotificationsController::class, 'markNotificationAsRead']);


});

// اشعارات بمواعيد للمريض
Route::get('patient_appointments_notifications', [PatientAllAppointmentsController::class, 'getUpcomingAppointments']);

//  بروفايل لمريض
Route::get('patient_profile', [PatientClinicController::class, 'getPatientProfile']);
   
   // المبلغ المستحق على المريض
Route::get('patient_total_due', [PatientAllInvoicesController::class, 'getPatientTotalDueWithRemaining']);

        // حذف مريض موبايل 
Route::delete('delete-patient-account', [MobileClinicController::class, 'MobileDeletePatient']);


// كل الروشتات الطبية للمريض
Route::get('patient_total_prescriptions', [patientAllPrescriptionsController::class, 'getTotalPatientPrescriptions']);

// كل فواتير المريض
Route::get('patient_total_invoices', [PatientAllInvoicesController::class, 'getPatientTotalInvoices']);