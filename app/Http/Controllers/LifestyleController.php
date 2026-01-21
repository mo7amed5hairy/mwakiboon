<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\user\Lifestyle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LifestyleController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $items = Lifestyle::where('clinic_id', $clinicId)->with('exerciseType')->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب بيانات نمط الحياة',
            'data' => $items
        ]);
    }

    public function store(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'activityLevel' => 'required|in:sedentary,light,moderate,active,very-active',
            'exerciseFrequency' => 'nullable|string',
            'exerciseTypes' => 'nullable|exists:exercise_types,id',
            'sleepHours' => 'nullable|numeric',
            'sleepQuality' => 'nullable|in:poor,fair,good,excellent',
            'stressLevel' => 'nullable|in:low,moderate,high,very-high',
            'smokingStatus' => 'nullable|in:never,former,current',
            'alcoholConsumption' => 'nullable|in:none,occasional,moderate,heavy',
            'waterIntake' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $data['clinic_id'] = $clinicId;

        $lifestyle = Lifestyle::create($data);

        return response()->json([
            'status' => true,
            'message' => 'تم حفظ البيانات بنجاح',
            'data' => $lifestyle
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $item = Lifestyle::with('exerciseType')->find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $item,
        ]);
    }

    public function update(Request $request, $id)
    {
        $lifestyle = Lifestyle::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'activityLevel' => 'sometimes|required|in:sedentary,light,moderate,active,very-active',
            'exerciseFrequency' => 'nullable|string',
            'exerciseTypes' => 'nullable|exists:exercise_types,id',
            'sleepHours' => 'nullable|numeric',
            'sleepQuality' => 'nullable|in:poor,fair,good,excellent',
            'stressLevel' => 'nullable|in:low,moderate,high,very-high',
            'smokingStatus' => 'nullable|in:never,former,current',
            'alcoholConsumption' => 'nullable|in:none,occasional,moderate,heavy',
            'waterIntake' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $lifestyle->update($validator->validated());

        return response()->json([
            'status' => true,
            'message' => 'تم التحديث بنجاح',
            'data' => $lifestyle
        ]);
    }

    public function destroy($id)
    {
        $lifestyle = Lifestyle::find($id);

        if (!$lifestyle) {
            return response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود'
            ], 404);
        }

        $lifestyle->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم الحذف بنجاح'
        ]);
    }
}
