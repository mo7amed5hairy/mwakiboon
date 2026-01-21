<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PregnancyFollowup;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Resources\user\PregnancyFollowupResource;

class PregnancyFollowupController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من صحة رقم المريض
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => 'رقم المريض غير صحيح أو غير موجود.',
                    'errors' => $e->errors(),
                ], 422)
            );
        }

        $records = PregnancyFollowup::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->with('doctor')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => PregnancyFollowupResource::collection($records),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'case_data.MedicalRecommendation' => 'required|string',

                'case_data.pregnancy_followups.pregnancy_weeks' => 'required|string',
                'case_data.pregnancy_followups.expected_delivery' => 'required|string',
                'case_data.pregnancy_followups.mother_weight' => 'required|numeric',
                'case_data.pregnancy_followups.blood_pressure' => 'required|string',
                'case_data.pregnancy_followups.number_of_fetuses' => 'required|integer',
                'case_data.pregnancy_followups.fetal_heartbeat' => 'required|string',
                'case_data.pregnancy_followups.fetal_position' => 'required|string',
                'case_data.pregnancy_followups.amniotic_fluid' => 'required|string',
                'case_data.pregnancy_followups.fetal_length' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_weight' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_head_circumference' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_health_status' => 'required|string',
                'case_data.pregnancy_followups.organ_development' => 'required|string',
                'case_data.pregnancy_followups.gestational_hypertension' => 'required|boolean',
                'case_data.pregnancy_followups.gestational_diabetes' => 'required|boolean',
                'case_data.pregnancy_followups.placental_problems' => 'required|boolean',
                'case_data.pregnancy_followups.high_risk_pregnancy' => 'required|boolean',
                'case_data.pregnancy_followups.other_pregnancy_complications' => 'nullable|string',

                'case_data.ectopic_pregnancy_exams.pregnancy_location' => 'required|string',
                'case_data.ectopic_pregnancy_exams.pregnancy_size' => 'required|string',
                'case_data.ectopic_pregnancy_exams.has_vaginal_bleeding' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.has_dizziness_or_fainting' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.diagnosed_in_fallopian' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.has_internal_bleeding' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.hemoglobin_level' => 'required|numeric',
                'case_data.ectopic_pregnancy_exams.platelet_count' => 'required|numeric',
                'case_data.ectopic_pregnancy_exams.hcg_beta_level' => 'required|numeric',

                'case_data.pregnancy_required_tests' => 'nullable|array',
                'case_data.pregnancy_required_tests.*' => 'integer',

            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();
        if (!$doctor) {
            return response()->json(['status' => false, 'message' => 'Only doctors can add records'], 403);
        }

        $record = PregnancyFollowup::create([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $doctor->id,
            'patient_id' => $request->patient_id,
            'case_data' => $request->case_data,
        ]);

        return response()->json([
            'status' => true,
            'data' => new PregnancyFollowupResource($record->load('doctor')),
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = PregnancyFollowup::where('clinic_id', $clinicId)->with('doctor')->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new PregnancyFollowupResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = PregnancyFollowup::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'case_data.MedicalRecommendation' => 'required|string',

                'case_data.pregnancy_followups.pregnancy_weeks' => 'required|string',
                'case_data.pregnancy_followups.expected_delivery' => 'required|string',
                'case_data.pregnancy_followups.mother_weight' => 'required|numeric',
                'case_data.pregnancy_followups.blood_pressure' => 'required|string',
                'case_data.pregnancy_followups.number_of_fetuses' => 'required|integer',
                'case_data.pregnancy_followups.fetal_heartbeat' => 'required|string',
                'case_data.pregnancy_followups.fetal_position' => 'required|string',
                'case_data.pregnancy_followups.amniotic_fluid' => 'required|string',
                'case_data.pregnancy_followups.fetal_length' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_weight' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_head_circumference' => 'required|numeric',
                'case_data.pregnancy_followups.fetal_health_status' => 'required|string',
                'case_data.pregnancy_followups.organ_development' => 'required|string',
                'case_data.pregnancy_followups.gestational_hypertension' => 'required|boolean',
                'case_data.pregnancy_followups.gestational_diabetes' => 'required|boolean',
                'case_data.pregnancy_followups.placental_problems' => 'required|boolean',
                'case_data.pregnancy_followups.high_risk_pregnancy' => 'required|boolean',
                'case_data.pregnancy_followups.other_pregnancy_complications' => 'nullable|string',

                'case_data.ectopic_pregnancy_exams.pregnancy_location' => 'required|string',
                'case_data.ectopic_pregnancy_exams.pregnancy_size' => 'required|string',
                'case_data.ectopic_pregnancy_exams.has_vaginal_bleeding' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.has_dizziness_or_fainting' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.diagnosed_in_fallopian' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.has_internal_bleeding' => 'required|boolean',
                'case_data.ectopic_pregnancy_exams.hemoglobin_level' => 'required|numeric',
                'case_data.ectopic_pregnancy_exams.platelet_count' => 'required|numeric',
                'case_data.ectopic_pregnancy_exams.hcg_beta_level' => 'required|numeric',

                'case_data.pregnancy_required_tests' => 'nullable|array',
                'case_data.pregnancy_required_tests.*' => 'string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'clinic_id' => Auth::user()->clinic_id,
            'doctor_id' => $record->doctor_id,
            'patient_id' => $request->patient_id,
            'case_data' => $request->case_data,
        ]);

        return response()->json([
            'status' => true,
            'data' => new PregnancyFollowupResource($record->load('doctor')),
        ]);
    }

    public function destroy($id)
    {
        $record = PregnancyFollowup::find($id);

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
