<?php

namespace App\Http\Controllers\user;

use App\Models\user\Patient;
use Illuminate\Http\Request;
use App\Models\user\Appointment;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;


class PatientRecordsController extends Controller
{
public function index(Request $request)
{
    $patientId = $request->input('patient_id');

    if (!$patientId) {
        return response()->json([
            'status' => false,
            'message' => 'برجاء إدخال رقم المريض',
        ], 422);
    }

    $clinicId = Auth::user()->clinic_id;

    $patient = Patient::where('id', $patientId)
        ->where('clinic_id', $clinicId)
        ->first();

    if (!$patient) {
        return response()->json([
            'status' => false,
            'message' => 'رقم المريض غير صحيح أو لا ينتمي لنفس العيادة',
        ], 404);
    }

    $appointments = Appointment::with(['clinic', 'patient', 'procedure', 'doctor'])
        ->where('patient_id', $patientId)
        ->where('clinic_id', $clinicId)
        ->get();

    $data = $appointments->map(function ($a) {
        return [
            'id' => $a->id,
            'clinic' => $a->clinic?->clinic_name,
            'patient' => $a->patient?->patient_name,
            'doctor' => $a->doctor?->name,
            'procedure' => $a->procedure?->procedure_name,
            'duration' => $a->duration,
            'date' => $a->date,
            'start_time' => $a->start_time,
            'end_time' => $a->end_time,
            'status' => $a->status,
            'notes' => $a->notes,
            'created_at' => $a->created_at,
        ];
    });

    return response()->json([
        'status' => true,
        'data' => $data,
        'pagination' => [
            'current_page' => 1,
            'last_page' => 1,
            'per_page' => $appointments->count(),
            'total' => $appointments->count(),
        ],
    ]);
}




}