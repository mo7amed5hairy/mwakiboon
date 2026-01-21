<?php

namespace App\Http\Controllers\mobile;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

use App\Models\user\Patient;
use App\Models\user\PatientPrescription;
use App\Models\user\PatientPrescriptionItem;

use App\Http\Resources\PatientPrescriptionResource;

class patientAllPrescriptionsController extends Controller
{

    
public function getTotalPatientPrescriptions(Request $request)
{
    $patientCredential = auth('patient')->user();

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

    // استخدام first() للحصول على أول مريض من الـ Collection
    $patient = $patientCredential->patient()->first();

    if (!$patient) {
        return response()->json([
            'status' => false,
            'message' => 'لا يوجد مريض مرتبط بالمستخدم',
        ], 404);
    }

    $patientId = $patient->id;
    $clinicId  = $request->clinic_id;

    $prescriptionId = $request->input('prescription_id');

    $query = PatientPrescription::with([
        'clinic',
        'patient',
        'items.medicine',
        'items.dose',
        'patient.doctor',
        'doctor',
        'doctor.apiMainSpecilization'
    ])
    ->where('clinic_id', $clinicId)
    ->where('patient_id', $patientId)
    ->latest();

    if ($prescriptionId) {
        $query->where('id', $prescriptionId);
    }

    $prescriptions = $query->get();

    return response()->json([
        'status' => true,
        'p_id' => $patientId,
        'prescriptions' => PatientPrescriptionResource::collection($prescriptions),
    ]);
}







}
