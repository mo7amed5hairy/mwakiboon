<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\user\NutritionInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class NutritionInfoController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $records = NutritionInfo::with(['patient:id,patient_name', 'dietType:id,name'])
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب بيانات التغذية بنجاح',
            'data' => $records
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',
                'currentDietType' => 'nullable|exists:diet_types,id',
                'foodPreferences' => 'nullable|array',
                'foodDislikes' => 'nullable|array',
                'mealTiming' => 'nullable|string',
                'eatingOutFrequency' => 'nullable|string',
                'cookingSkills' => 'nullable|string',
                'supplements' => 'nullable|array',
                'previousDiets' => 'nullable|array',
            ]);

            $data['clinic_id'] = Auth::user()->clinic_id;

            $record = NutritionInfo::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم حفظ بيانات التغذية بنجاح',
                'data' => $record
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }

    public function show($id)
    {
        $record = NutritionInfo::with(['patient:id,patient_name', 'dietType:id,name'])->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على السجل',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $record,
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = NutritionInfo::findOrFail($id);

        $data = $request->validate([
            'currentDietType' => 'nullable|exists:diet_types,id',
            'foodPreferences' => 'nullable|array',
            'foodDislikes' => 'nullable|array',
            'mealTiming' => 'nullable|string',
            'eatingOutFrequency' => 'nullable|string',
            'cookingSkills' => 'nullable|string',
            'supplements' => 'nullable|array',
            'previousDiets' => 'nullable|array',
        ]);

        $record->update($data);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات التغذية بنجاح',
            'data' => $record
        ]);
    }

    public function destroy($id)
    {
        $record = NutritionInfo::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على السجل'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف بيانات التغذية بنجاح'
        ]);
    }
}
