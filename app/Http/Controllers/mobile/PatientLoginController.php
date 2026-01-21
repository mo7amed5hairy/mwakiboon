<?php

namespace App\Http\Controllers\mobile;

use App\Models\PatientCredential;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class PatientLoginController
{
    // public function login(Request $request)
    // {
    //     $request->validate([
    //         'mobile' => 'required|string',
    //         'password' => 'required|string'
    //     ]);

    //     // العثور على credential
    //     $credential = PatientCredential::where('mobile', $request->mobile)->first();

    //     if (!$credential || !Hash::check($request->password, $credential->password)) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Invalid mobile or password'
    //         ], 401);
    //     }

    //     // إنشاء التوكن
    //     $token = $credential->createToken('patient_token')->plainTextToken;

    //     // Load relations
    //     $patient = $credential->patient;
    //     $clinic  = $credential->clinic;

    //     return response()->json([
    //         'message' => 'Login successful',
    //         'status'  => true,
    //         'data'    => [
    //             'id'                    => $patient->id,
    //             'patient_name'          => $patient->patient_name,
    //             'mobile'                => $patient->mobile,
    //             'clinic_id'             => $patient->clinic_id,
    //             'clinic_name'           => $clinic->clinic_name ?? null,
    //             'clinic_logo'           => $clinic->logo ?? null,
    //             'gender'                => $patient->gender,
    //             'dob'                   => $patient->dob,
    //             'whatsapp'              => $patient->whatsapp,
    //             'patient_age'           => $patient->patient_age,
    //             'doctor_id'             => $patient->doctor_id,
    //             'referred_from'         => $patient->referred_from,
    //             'payment_method'        => $patient->payment_method,
    //             'insurance_company_id'  => $patient->insurance_company_id,
    //             'coverage_category_id'  => $patient->coverage_category_id,
    //             'insurance_card_number' => $patient->insurance_card_number,
    //         ],
    //         'token' => $token
    //     ], 200);
    // }
    
    
    public function login(Request $request)
{
    $request->validate([
        'mobile'   => 'required|string',
        'password' => 'required|string'
    ]);

    $credential = PatientCredential::where('mobile', $request->mobile)
        ->with(['patient', 'clinics'])
        ->first();

    if (!$credential || !Hash::check($request->password, $credential->password)) {
        return response()->json([
            'status'  => false,
            'message' => 'Invalid mobile or password'
        ], 401);
    }

    // إنشاء التوكن
    $token = $credential->createToken('patient_token')->plainTextToken;

    $patient = $credential->patient->first();

    // ✅ تجهيز العيادات
    $clinics = $credential->clinics->map(function ($clinic) {
        return [
            'clinic_id'   => $clinic->id,
            'clinic_name' => $clinic->clinic_name,
            'clinic_logo' => $clinic->logo,
        ];
    });

    // ✅ أول عيادة (علشان الحقول القديمة تفضل شغالة)
    $firstClinic = $credential->clinics->first();

    return response()->json([
        'message' => 'Login successful',
        'status'  => true,
        'data'    => [
            'id'                    => $patient->id,
            'patient_name'          => $patient->patient_name,
            'mobile'                => $patient->mobile,

            // 🔹 الحقول القديمة زي ما هي
            'clinic_id'             => $firstClinic->id ?? null,
            'clinic_name'           => $firstClinic->clinic_name ?? null,
            'clinic_logo'           => $firstClinic->logo ?? null,

            // 🔹 الجديد (كل العيادات)
            'clinics'               => $clinics,

            'gender'                => $patient->gender,
            'dob'                   => $patient->dob,
            'whatsapp'              => $patient->whatsapp,
            'patient_age'           => $patient->patient_age,
            'doctor_id'             => $patient->doctor_id,
            'referred_from'         => $patient->referred_from,
            'payment_method'        => $patient->payment_method,
            'insurance_company_id'  => $patient->insurance_company_id,
            'coverage_category_id'  => $patient->coverage_category_id,
            'insurance_card_number' => $patient->insurance_card_number,
        ],
        'token' => $token
    ], 200);
}

}
