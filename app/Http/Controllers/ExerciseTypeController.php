<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\user\ExerciseType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ExerciseTypeController extends Controller
{
    public function index(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;

        // التحقق من صحة patient_id
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'status' => 0,
                    'message' => 'رقم المريض غير صحيح أو غير موجود.',
                    'errors' => $e->errors(),
                ], 422)
            );
        }

        // استرجاع أنواع التمارين الخاصة بالعيادة
        $exerciseTypes = ExerciseType::where('clinic_id', $clinic_id)->get();

        return response()->json([
            'status' => 1,
            'data' => $exerciseTypes
        ]);
    }



    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $clinic_id = Auth::user()->clinic_id;

        $exerciseType = ExerciseType::create([
            'clinic_id' => $clinic_id,
            'name' => $request->name,
        ]);

        return response()->json(['status' => 1, 'message' => 'تمت الإضافة بنجاح', 'id' => $exerciseType->id]);
    }

    public function update(Request $request, $id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $exerciseType = ExerciseType::where('id', $id)
            ->where('clinic_id', $clinic_id)
            ->first();

        if (!$exerciseType) {
            return response()->json(['status' => 0, 'message' => 'لم يتم العثور على السجل']);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'message' => $validator->errors()->first()]);
        }

        $exerciseType->update(['name' => $request->name]);

        return response()->json(['status' => 1, 'message' => 'تم التحديث بنجاح']);
    }

    public function destroy($id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $exerciseType = ExerciseType::where('id', $id)
            ->where('clinic_id', $clinic_id)
            ->first();

        if (!$exerciseType) {
            return response()->json(['status' => 0, 'message' => 'لم يتم العثور على السجل']);
        }

        $exerciseType->delete();

        return response()->json(['status' => 1, 'message' => 'تم الحذف بنجاح']);
    }
}
