<?php

namespace App\Http\Controllers\mobile;

use Carbon\Carbon;
use App\Helpers\PriceHelper;
use App\Models\StoreItemLog;
use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Events\WalletUpdated;
use App\Events\ProductExpired;
use App\Models\admin\Employee;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use Illuminate\Support\Facades\DB;
use App\Helpers\NotificationHelper;
use App\Models\user\InsurancePrice;
use App\Models\user\InsuranceClaim;
use App\Models\user\PatientInvoice;
use App\Models\user\PatientPayment;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\user\PatientInvoiceItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\PatientInvoiceResource;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\user\SubStoreStock;
use App\Models\user\CoverageCategory;
use App\Models\user\ClinicPackage;




class PatientAllInvoicesController extends Controller
{



public function getPatientTotalInvoices(Request $request)
{
    $patientCredential = auth('patient')->user(); // الجارد الخاص بالمرضى

    if (!$patientCredential) {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
        ], 401);
    }

    $clinicPatient = $patientCredential->clinicRelation;

    if (!$clinicPatient) {
        return response()->json([
            'status' => false,
            'message' => 'لا توجد علاقة مع المريض.',
        ], 404);
    }

    $patientId = $clinicPatient->patient_id;
    // $clinicId  = $clinicPatient->clinic_id;
    $clinicId  = $request->clinic_id;
    $invoiceNo = $request->input('invoice_no');

    $query = PatientInvoice::with([
        'items',
        'clinic:id,clinic_name',
        'patient:id,patient_name',
    ])
    ->where('clinic_id', $clinicId)
    ->where('patient_id', $patientId);

    if ($invoiceNo) {
        $query->where('invoice_no', $invoiceNo);
    }

    $invoices = $query->get();

    return response()->json([
        'status' => true,
        'p_id' => $patientId,
        'invoices' => PatientInvoiceResource::collection($invoices)
    ]);
}


    
    
// public function getPatientTotalDueWithRemaining(Request $request)
// {
//     $patientCredential = auth('patient')->user(); // الجارد الخاص بالمرضى

//     if (!$patientCredential) {
//         return response()->json([
//             'status' => false,
//             'message' => 'غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
//         ], 401);
//     }

//     $clinicPatient = $patientCredential->clinicRelation;

//     if (!$clinicPatient) {
//         return response()->json([
//             'status' => false,
//             'message' => 'لا توجد علاقة مع المريض.',
//         ], 404);
//     }

//     $patientId = $clinicPatient->patient_id;
//     $clinicId  = $request->clinic_id;

//     if (!$clinicId) {
//         return response()->json([
//             'status' => false,
//             'message' => 'رقم العيادة مطلوب.',
//         ], 422);
//     }

//     // جلب كل الفواتير للمريض في هذه العيادة
//     $invoices = PatientInvoice::where('clinic_id', $clinicId)
//         ->where('patient_id', $patientId)
//         ->get();

//     if ($invoices->isEmpty()) {
//         return response()->json([
//             'status' => true,
//             'patient_id' => $patientId,
//             'clinic_id' => $clinicId,
//             'total_invoices_amount' => 0,
//             'total_due' => 0,
//         ]);
//     }

//     $totalInvoices = $invoices->sum('after_discount'); // إجمالي الفواتير بعد الخصم
//     $totalPaid = $invoices->sum('paid_amount');       // إجمالي ما دفعه المريض
//     $totalDue = max(0, $totalInvoices - $totalPaid); // المبلغ المستحق

//     return response()->json([
//         'status' => true,
//         'patient_id' => $patientId,
//         'clinic_id' => $clinicId,
//         'total_invoices_amount' => $totalInvoices,
//         'total_paid' => $totalPaid,
//         'total_due' => $totalDue
//     ]);
// }





// public function getPatientTotalDueWithRemaining(Request $request)
// {
//     // 🔹 التحقق من التوكن واليوزر
//     $patientCredential = auth('patient')->user();
//     if (!$patientCredential) {
//         throw new HttpResponseException(response()->json([
//             'status' => false,
//             'message' => 'التوكن غير صحيح أو المريض غير مسجل دخول غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
//             'error_code' => 'not_authenticated',
//         ], 401));
//     }

//     // 🔹 التحقق من وجود علاقة المريض مع العيادة
//     $clinicPatient = $patientCredential->clinicRelation;
//     if (!$clinicPatient) {
//         throw new HttpResponseException(response()->json([
//             'status' => false,
//             'message' => 'لا توجد علاقة مع المريض.',
//             'error_code' => 'no_clinic_relation',
//         ], 404));
//     }

//     // 🔹 التحقق من إرسال رقم العيادة
//     $clinicId = $request->clinic_id;
//     if (!$clinicId) {
//         throw ValidationException::withMessages([
//             'clinic_id' => ['رقم العيادة مطلوب.'],
//         ]);
//     }

//     $patientId = $clinicPatient->patient_id;

//     // 🔹 جلب كل الفواتير للمريض في هذه العيادة
//     $invoices = PatientInvoice::where('clinic_id', $clinicId)
//         ->where('patient_id', $patientId)
//         ->get();

//     // 🔹 حالة عدم وجود أي فواتير
//     if ($invoices->isEmpty()) {
//         return response()->json([
//             'status' => true,
//             'patient_id' => $patientId,
//             'clinic_id' => $clinicId,
//             'total_invoices_amount' => 0,
//             'total_paid' => 0,
//             'total_due' => 0,
//             'message' => 'لا توجد فواتير للمريض في هذه العيادة.',
//         ]);
//     }

//     // 🔹 حساب المبالغ
//     $totalInvoices = $invoices->sum('after_discount');
//     $totalPaid     = $invoices->sum('paid_amount');
//     $totalDue      = max(0, $totalInvoices - $totalPaid);

//     return response()->json([
//         'status' => true,
//         'patient_id' => $patientId,
//         'clinic_id' => $clinicId,
//         'total_invoices_amount' => $totalInvoices,
//         'total_paid' => $totalPaid,
//         'total_due' => $totalDue,
//         'message' => 'تم جلب بيانات الفواتير بنجاح.',
//     ]);
// }




public function getPatientTotalDueWithRemaining(Request $request)
{
    $patientCredential = auth('patient')->user();
    if (!$patientCredential) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'التوكن غير صحيح أو المريض غير مسجل دخول غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
            'error_code' => 'not_authenticated',
        ], 401));
    }

    $clinicPatient = $patientCredential->clinicRelation;
    if (!$clinicPatient) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'لا توجد علاقة مع المريض.',
            'error_code' => 'no_clinic_relation',
        ], 404));
    }

    $clinicId = $request->clinic_id;
    if (!$clinicId) {
        throw ValidationException::withMessages([
            'clinic_id' => ['رقم العيادة مطلوب.'],
        ]);
    }

    $patientId = $clinicPatient->patient_id;

    $invoices = PatientInvoice::where('clinic_id', $clinicId)
        ->where('patient_id', $patientId)
        ->get();

    if ($invoices->isEmpty()) {
        return response()->json([
            'status' => true,
            'patient_id' => $patientId,
            'clinic_id' => $clinicId,
            'total_invoices_amount' => 0,
            'total_paid' => 0,
            'total_due' => 0,
            'message' => 'لا توجد فواتير للمريض في هذه العيادة.',
        ]);
    }

    $totalInvoices = $invoices->sum(fn($invoice) => $invoice->total_price ?? 0);
    $totalPaid     = $invoices->sum(fn($invoice) => $invoice->paid_amount ?? 0);
    $totalDue      = $invoices->sum(fn($invoice) => $invoice->remaining_amount ?? max(0, $invoice->total_price - $invoice->paid_amount));

    return response()->json([
        'status' => true,
        'patient_id' => $patientId,
        'clinic_id' => $clinicId,
        'total_invoices_amount' => $totalInvoices,
        'total_paid' => $totalPaid,
        'total_due' => $totalDue,
        'message' => 'تم جلب بيانات الفواتير بنجاح.',
    ]);
}





}
