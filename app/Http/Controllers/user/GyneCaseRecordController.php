<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\GyneCaseRecord;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\GyneCaseRecordResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class GyneCaseRecordController extends Controller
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

        $records = GyneCaseRecord::where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => GyneCaseRecordResource::collection($records)
        ]);
    }


    public function store(Request $request)
    {
        $user = Auth::user();
        $clinicId = $user->clinic_id;


        $doctorId = Auth::user()->employee_id;
        $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();

        if (!$isDoctor) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized. Only doctors can perform this action.'
            ], 403);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'weight' => 'required',
                'height' => 'required',
                'bloodtype' => 'required|string',
                'previous_abortions' => 'required',
                'previous_pregnancies' => 'required',
                'last_menstrual_period' => 'required|string',
                'contraceptive_methods' => 'required|array',
                'contraceptive_methods.no_contraceptive' => 'required|boolean',
                'contraceptive_methods.pills' => 'required|boolean',
                'contraceptive_methods.iud' => 'required|boolean',
                'contraceptive_methods.injection' => 'required|boolean',
                'contraceptive_methods.other' => 'required|boolean',
                'contraceptive_methods.other_contraceptive' => 'nullable|string',

                'chronic_diseases' => 'required|array',
                'chronic_diseases.hypertension' => 'required|boolean',
                'chronic_diseases.diabetes' => 'required|boolean',
                'chronic_diseases.kidney_disease' => 'required|boolean',
                'chronic_diseases.heart_disease' => 'required|boolean',
                'chronic_diseases.other_diseasesCheck' => 'required|boolean',
                'chronic_diseases.other_diseases' => 'nullable|string',

                'previous_gynecologic_surgeries' => 'required|array',
                'previous_gynecologic_surgeries.uterus_removal' => 'required|boolean',
                'previous_gynecologic_surgeries.ovary_removal' => 'required|boolean',
                'previous_gynecologic_surgeries.other_gyne_surgeryCheck' => 'required|boolean',
                'previous_gynecologic_surgeries.other_gyne_surgery' => 'nullable|string',

                'drug_allergy' => 'required|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record = GyneCaseRecord::create([
            'clinic_id' => $clinicId,
            'patient_id' => $request->patient_id,
            'doctor_id' => $doctorId,
            'case_data' => $request->except('patient_id'),
        ]);

        return response()->json([
            'status' => true,
            'data' => new GyneCaseRecordResource($record)
        ]);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;
        $record = GyneCaseRecord::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new GyneCaseRecordResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = GyneCaseRecord::find($id);
        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'weight' => 'nullable',
                'height' => 'nullable',
                'bloodtype' => 'nullable|string',
                'previous_abortions' => 'nullable',
                'previous_pregnancies' => 'nullable',
                'last_menstrual_period' => 'nullable|string',
                'contraceptive_methods' => 'nullable|array',
                'chronic_diseases' => 'nullable|array',
                'previous_gynecologic_surgeries' => 'nullable|array',
                'drug_allergy' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $record->update([
            'case_data' => array_merge($record->case_data ?? [], $request->all())
        ]);

        return response()->json([
            'status' => true,
            'data' => new GyneCaseRecordResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = GyneCaseRecord::find($id);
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
