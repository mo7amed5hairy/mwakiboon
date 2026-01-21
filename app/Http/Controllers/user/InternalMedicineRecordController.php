<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\InternalMedicineRecord;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Resources\user\InternalMedicineRecordResource;

class InternalMedicineRecordController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من أن patient_id موجود ومتاح في جدول المرضى
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        $records = InternalMedicineRecord::with('doctor')
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => InternalMedicineRecordResource::collection($records),
        ]);
    }



    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'mainIssue' => 'nullable|string',
                'Medicalhistory' => 'nullable|string',
                'familyHistory' => 'nullable|string',
                'surgicalHistory' => 'nullable|string',
                'currentMedications' => 'nullable|string',
                'socialHistory' => 'nullable|string',
                'clinicalExamination' => 'nullable|string',
                'generalAppearance' => 'nullable|string',
                'lymphNodes' => 'nullable|string',
                'temperature' => 'nullable|string',
                'heartbeat' => 'nullable|string',
                'BloodPressure' => 'nullable|string',
                'respiratorate' => 'nullable|string',
                'oxygenSaturation' => 'nullable|string',
                'weight' => 'nullable|string',
                'height' => 'nullable|string',
                'bmi' => 'nullable|string',
                'cardiovascularExam' => 'nullable|string',
                'respiratoryExam' => 'nullable|string',
                'gastrointestinalExam' => 'nullable|string',
                'neurologicalExam' => 'nullable|string',
                'musculoskeletalExam' => 'nullable|string',
                'genitourinaryExam' => 'nullable|string',
                'skinExam' => 'nullable|string',
                'diagnosis' => 'nullable|string',
                'differentialDiagnosis' => 'nullable|string',
                'Requiredtests' => 'nullable|string',
                'treatmentPlan' => 'nullable|string',
                'followUpPlan' => 'nullable|string',
                'prognosis' => 'nullable|string',
                'analysisResults' => 'nullable|array',
                'currentSymptoms' => 'nullable|array',
                'notes' => 'nullable|string',
                'riskFactors' => 'nullable|string',
                'complications' => 'nullable|string',
                'patientEducation' => 'nullable|string',
                'referrals' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $employee = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();
        if (!$employee) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized. User is not a doctor.'
            ], 403);
        }

        $record = InternalMedicineRecord::create([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $employee->id,
            'patient_id' => $request->patient_id,
            'record_data' => $request->except('patient_id'),
        ]);

        return response()->json([
            'status' => true,
            'data' => new InternalMedicineRecordResource($record)
        ]);
    }

    public function show($id)
    {
        $record = InternalMedicineRecord::with('doctor')->find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new InternalMedicineRecordResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = InternalMedicineRecord::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'mainIssue' => 'nullable|string',
                'Medicalhistory' => 'nullable|string',
                'familyHistory' => 'nullable|string',
                'surgicalHistory' => 'nullable|string',
                'currentMedications' => 'nullable|string',
                'socialHistory' => 'nullable|string',
                'clinicalExamination' => 'nullable|string',
                'generalAppearance' => 'nullable|string',
                'lymphNodes' => 'nullable|string',
                'temperature' => 'nullable|string',
                'heartbeat' => 'nullable|string',
                'BloodPressure' => 'nullable|string',
                'respiratorate' => 'nullable|string',
                'oxygenSaturation' => 'nullable|string',
                'weight' => 'nullable|string',
                'height' => 'nullable|string',
                'bmi' => 'nullable|string',
                'cardiovascularExam' => 'nullable|string',
                'respiratoryExam' => 'nullable|string',
                'gastrointestinalExam' => 'nullable|string',
                'neurologicalExam' => 'nullable|string',
                'musculoskeletalExam' => 'nullable|string',
                'genitourinaryExam' => 'nullable|string',
                'skinExam' => 'nullable|string',
                'diagnosis' => 'nullable|string',
                'differentialDiagnosis' => 'nullable|string',
                'Requiredtests' => 'nullable|string',
                'treatmentPlan' => 'nullable|string',
                'followUpPlan' => 'nullable|string',
                'prognosis' => 'nullable|string',
                'analysisResults' => 'nullable|array',
                'currentSymptoms' => 'nullable|array',
                'notes' => 'nullable|string',
                'riskFactors' => 'nullable|string',
                'complications' => 'nullable|string',
                'patientEducation' => 'nullable|string',
                'referrals' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => Auth::user()->employee_id,
            'patient_id' => $request->patient_id,
            'record_data' => $request->except('patient_id'),
        ]);

        return response()->json([
            'status' => true,
            'data' => new InternalMedicineRecordResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = InternalMedicineRecord::find($id);

        if (!$record || $record->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Record deleted successfully.'
        ]);
    }
}
