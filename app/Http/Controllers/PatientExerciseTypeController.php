<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientExerciseType;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PatientExerciseTypeController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = PatientExerciseType::with(['patient:id,patient_name', 'exerciseType:id,name'])
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب بيانات التمارين بنجاح',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'exercise_type_id' => 'required|exists:exercise_types,id',
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id;

            $record = PatientExerciseType::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة التمرين للمريض بنجاح',
                'data' => $record
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $record = PatientExerciseType::where('clinic_id', $clinicId)->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على التمرين المطلوب'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $record
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = PatientExerciseType::findOrFail($id);

        $data = $request->validate([
            'exercise_type_id' => 'required|exists:exercise_types,id',
        ]);

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث نوع التمرين بنجاح',
            'data' => $record
        ]);
    }

    public function destroy($id)
    {
        $record = PatientExerciseType::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على السجل'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف نوع التمرين بنجاح'
        ]);
    }
}