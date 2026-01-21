<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\user\GoalAssessment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class GoalAssessmentController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $goals = GoalAssessment::with('patient:id,patient_name')
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب تقييم الأهداف بنجاح',
            'data' => $goals
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'primaryGoal' => 'required|string',
                'targetWeight' => 'required|numeric',
                'timelineExpectation' => 'nullable|string',
                'goals' => 'nullable|array',
                'motivationFactors' => 'nullable|array',
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id;

            $goal = GoalAssessment::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إنشاء تقييم الهدف بنجاح',
                'data' => $goal
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }

    public function show($id)
    {
        $goal = GoalAssessment::with('patient:id,patient_name')->find($id);

        if (!$goal) {
            return response()->json([
                'status' => false,
                'message' => 'التقييم غير موجود'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $goal
        ]);
    }

    public function update(Request $request, $id)
    {
        $goal = GoalAssessment::findOrFail($id);

        $data = $request->validate([
            'primaryGoal' => 'sometimes|required|string',
            'targetWeight' => 'sometimes|required|numeric',
            'timelineExpectation' => 'nullable|string',
            'goals' => 'nullable|array',
            'motivationFactors' => 'nullable|array',
        ]);

        $goal->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث تقييم الهدف',
            'data' => $goal
        ]);
    }

    public function destroy($id)
    {
        $goal = GoalAssessment::find($id);

        if (!$goal) {
            return response()->json([
                'status' => false,
                'message' => 'التقييم غير موجود'
            ], 404);
        }

        $goal->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف تقييم الهدف بنجاح'
        ]);
    }
}