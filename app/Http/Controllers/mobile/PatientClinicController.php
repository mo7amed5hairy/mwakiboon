<?php

namespace App\Http\Controllers\mobile;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\PatientCredential;
use App\Models\user\Patient;
use App\Models\user\MedicalCondition;
use App\Models\admin\Employee;
use App\Http\Resources\user\PatientResource;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;
use Carbon\Carbon;


class PatientClinicController extends Controller
{
    /**
     * 🔐 جلب العيادات الخاصة بالمريض
     * يعتمد على التوكن (Sanctum)
     */
    public function myClinics(Request $request)
    {
        /** @var PatientCredential $credential */
        $credential = $request->user();

        if (!$credential) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        $clinics = $credential->clinics->map(function ($clinic) {
            return [
                'clinic_id'   => $clinic->id,
                'clinic_name' => $clinic->clinic_name,
                'clinic_logo' => $clinic->logo,
                'is_active'   => $clinic->is_active,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Patient clinics retrieved successfully',
            'data'    => [
                'clinics' => $clinics
            ]
        ], 200);
    }
    

    public function getPatientProfile(Request $request)
    {
        $patientCredential = auth('patient')->user(); // الجارد الخاص بالمرضى
    
        if (!$patientCredential) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
            ], 401));
        }
    
        // جلب المريض المرتبط بالـ credential
        $clinicPatient = $patientCredential->clinicRelation;
    
        if (!$clinicPatient) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'لا توجد علاقة مع المريض.',
            ], 404));
        }
    
        $patient = Patient::with([
            'clinic' => fn($q) => $q->whereNull('deleted_at'),
            'doctor' => fn($q) => $q->whereNull('deleted_at'),
            'medicalConditions' => fn($q) => $q->whereNull('deleted_at'),
        ])
        ->whereNull('deleted_at')
        ->find($clinicPatient->patient_id);
    
        if (!$patient) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'المريض غير موجود.',
            ], 404));
        }
    
        // تحويل تاريخ الإنشاء لشكل: Tue Sep 30 2025
        $formattedCreationDate = Carbon::parse($patient->created_at)->format('D M d Y');
    
        // تجهيز بيانات البروفايل
        $profile = [
            'id'                => $patient->id,
            'name'              => $patient->patient_name,
            'gender'            => $patient->gender,
            'mobile'            => $patient->mobile,
            'whatsapp'          => $patient->whatsapp,
            'age'               => $patient->patient_age,
            'doctor_name'       => $patient->doctor?->name,
            'clinic_name'       => $patient->clinic?->clinic_name,
            'creation_date'     => $formattedCreationDate,
            'medical_conditions'=> $patient->medicalConditions->pluck('condition_name')->toArray(),
        ];
    
        return response()->json([
            'status'  => true,
            'message' => 'تم جلب بيانات المريض بنجاح',
            'data'    => $profile
        ]);
    }


}
