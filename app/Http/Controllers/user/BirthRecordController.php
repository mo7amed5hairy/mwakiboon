<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\BirthRecord;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\BirthRecordResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class BirthRecordController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من صحة patient_id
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

        // جلب السجلات الخاصة بالمريض والعيادة
        $records = BirthRecord::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->with('doctor')
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => BirthRecordResource::collection($records),
        ]);
    }

    public function store(Request $request)
    {
        $doctor = Employee::where('id', Auth::user()->employee_id)->where('is_dr', '1')->first();

        if (!$doctor) {
            return response()->json(['status' => false, 'message' => 'Only doctors can add records.'], 403);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'MedicalRecommendation' => 'required|string',
                'birth_data' => 'required|array',
                'birth_data.birth_datetime' => 'required|date',
                'birth_data.birth_type' => 'required|string|in:Normal,Cesarean',
                'birth_data.labor_duration' => 'required|string',
                'birth_data.fetus_count' => 'required|integer',
                'birth_data.SevereBleeding' => 'required|boolean',
                'birth_data.VaginalTearing' => 'required|boolean',
                'birth_data.PrematureBirth' => 'required|boolean',
                'birth_data.WeakFetalHeartbeat' => 'required|boolean',
                'birth_data.NoComplications' => 'required|boolean',
                'birth_data.other_complications' => 'required|string',
                'birth_data.anesthesia_type' => 'required|string',
                'birth_data.bleeding_amount' => 'required|numeric',
                'birth_data.mother_icu_status' => 'required|string',
                'birth_data.mother_icu_details' => 'required|string',
                'birth_data.newborn_count' => 'required|integer',
                'birth_data.newborn_gender' => 'required|string',
                'birth_data.newborn_weight' => 'required|numeric',
                'birth_data.newborn_height' => 'required|numeric',
                'birth_data.head_circumference' => 'required|numeric',
                'birth_data.skin_color' => 'required|string',
                'birth_data.crying_normal' => 'required|boolean',
                'birth_data.breathing_difficulty' => 'required|boolean',
                'birth_data.NeedsResuscitation' => 'required|boolean',
                'birth_data.normalPulse' => 'required|boolean',
                'birth_data.weakHeartbeat' => 'required|boolean',
                'birth_data.apgar_score_1_min' => 'required|numeric',
                'birth_data.apgar_score_5_min' => 'required|numeric',
                'birth_data.initial_feeding' => 'required|string',
                'birth_data.NICU' => 'required|boolean',
                'birth_data.NICU_reason' => 'required|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $data['clinic_id'] = Auth::user()->clinic_id;
        $data['doctor_id'] = $doctor->id;

        $record = BirthRecord::create($data);

        return response()->json([
            'status' => true,
            'message' => 'Record created successfully',
            'data' => new BirthRecordResource($record),
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $record = BirthRecord::where('clinic_id', $clinicId)->with('doctor')->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => new BirthRecordResource($record),
        ]);
    }

    public function update(Request $request, $id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = BirthRecord::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json(['status' => false, 'message' => 'Record not found.'], 404);
        }

        $data = $request->validate([
            'MedicalRecommendation' => 'sometimes|string',
            'birth_data' => 'sometimes|array',
        ]);

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'Record updated successfully',
            'data' => new BirthRecordResource($record),
        ]);
    }

    public function destroy($id)
    {
        $record = BirthRecord::where('clinic_id', Auth::user()->clinic_id)->find($id);

        if (!$record) {
            return response()->json(['status' => false, 'message' => 'Record not found.'], 404);
        }

        $record->delete();

        return response()->json(['status' => true, 'message' => 'Record deleted.']);
    }
}
