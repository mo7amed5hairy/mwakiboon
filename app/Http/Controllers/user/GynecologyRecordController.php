<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\GynecologyRecord;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\GynecologyRecordResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class GynecologyRecordController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من صحة رقم المريض
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'رقم المريض غير صحيح أو غير موجود.',
                'errors' => $e->errors(),
            ], 422));
        }

        $records = GynecologyRecord::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->with('doctor')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => GynecologyRecordResource::collection($records)
        ]);
    }


    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'MedicalRecommendation' => 'required|string',
                'ReasonGynecologyVisits' => 'required|array',
                'ReasonGynecologyVisits.MenstrualDisorders' => 'required|boolean',
                'ReasonGynecologyVisits.PelvicPain' => 'required|boolean',
                'ReasonGynecologyVisits.other_symptoms' => 'nullable|string',
                'ReasonGynecologyVisits.DelayedPregnancy' => 'required|boolean',
                'ReasonGynecologyVisits.AbnormalSecretions' => 'required|boolean',
                'ReasonGynecologyVisits.PainDuringIntercourse' => 'required|boolean',
                'ReasonGynecologyVisits.HormonalDisorders' => 'required|boolean',
                'ReasonGynecologyVisits.RoutineCheckUp' => 'required|boolean',
                'ReasonGynecologyVisits.visit_reason' => 'required|string',
                'ReasonGynecologyVisits.OnsetOfSymptoms' => 'nullable',
                'ReasonGynecologyVisits.SymptomsStatus' => 'required|string',
                'ReasonGynecologyVisits.PainSymptoms' => 'required|string',
                'ReasonGynecologyVisits.Dizziness' => 'required|boolean',
                'ReasonGynecologyVisits.HighTemperature' => 'required|boolean',
                'ReasonGynecologyVisits.vomiting' => 'required|boolean',
                'ReasonGynecologyVisits.PainWhenUrinating' => 'required|boolean',
                'ReasonGynecologyVisits.GeneralWeakness' => 'required|boolean',
                'ReasonGynecologyVisits.symptoms_notes' => 'required|string',

                'vitals' => 'required|array',
                'vitals.blood_pressure' => 'required|string',
                'vitals.pulse' => 'nullable|numeric',
                'vitals.temperature' => 'nullable|numeric',
                'vitals.respiration_rate' => 'nullable|numeric',
                'vitals.ABD_TND' => 'required|boolean',
                'vitals.AB_BLT' => 'required|boolean',
                'vitals.PALP_MASS' => 'required|boolean',
                'vitals.AB_VAG_DIS' => 'required|boolean',
                'vitals.VAG_BLD' => 'required|boolean',
                'vitals.BRST_SWL_DIS' => 'required|boolean',
                'vitals.OTHER_LAB_TESTS' => 'nullable|string',
                'vitals.ENDOMETRIUM' => 'required|string',
                'vitals.FIBROIDS_PRESENT' => 'required|boolean',
                'vitals.UTERUS_POS' => 'required|string',

                'PatientFemaleTests' => 'required|array',
                'PatientFemaleTests.*' => 'integer',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();
        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'Only doctors can submit gynecology records.'
            ], 403);
        }

        $record = GynecologyRecord::create([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'case_data' => [
                'MedicalRecommendation' => $request->MedicalRecommendation,
                'ReasonGynecologyVisits' => $request->ReasonGynecologyVisits,
                'vitals' => $request->vitals,
                'PatientFemaleTests' => $request->PatientFemaleTests ?? []
            ]
        ]);

        return response()->json([
            'status' => true,
            'data' => new GynecologyRecordResource($record->load('doctor'))
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = GynecologyRecord::with('doctor')
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new GynecologyRecordResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = GynecologyRecord::find($id);

        if (!$record || $record->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found or unauthorized.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'sometimes|exists:patients,id',
                'MedicalRecommendation' => 'sometimes|string',
                'ReasonGynecologyVisits' => 'sometimes|array',
                'vitals' => 'sometimes|array',
                'PatientFemaleTests' => 'nullable|array',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'patient_id' => $request->patient_id ?? $record->patient_id,
            'case_data' => array_merge($record->case_data, [
                'MedicalRecommendation' => $request->MedicalRecommendation ?? $record->case_data['MedicalRecommendation'],
                'ReasonGynecologyVisits' => $request->ReasonGynecologyVisits ?? $record->case_data['ReasonGynecologyVisits'],
                'vitals' => $request->vitals ?? $record->case_data['vitals'],
                'PatientFemaleTests' => $request->PatientFemaleTests ?? $record->case_data['PatientFemaleTests'],
            ])
        ]);

        return response()->json([
            'status' => true,
            'data' => new GynecologyRecordResource($record->fresh('doctor'))
        ]);
    }

    public function destroy($id)
    {
        $record = GynecologyRecord::where('clinic_id', Auth::user()->clinic_id)->find($id);

        if (!$record) {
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
