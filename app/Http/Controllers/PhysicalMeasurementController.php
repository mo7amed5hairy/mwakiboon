<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PhysicalMeasurement;
use Illuminate\Support\Facades\Validator;

class PhysicalMeasurementController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;
        $data = PhysicalMeasurement::where('clinic_id', $clinicId)->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب القياسات بنجاح',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'height' => 'required|numeric',
            'weight' => 'required|numeric',
            'bodyFatPercentage' => 'nullable|numeric',
            'muscleMass' => 'nullable|numeric',
            'waistCircumference' => 'nullable|numeric',
            'hipCircumference' => 'nullable|numeric',
            'bloodPressureSystolic' => 'nullable|integer',
            'bloodPressureDiastolic' => 'nullable|integer',
            'restingHeartRate' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $validator->validated();
        $data['clinic_id'] = $clinicId;

        $measurement = PhysicalMeasurement::create($data);

        return response()->json([
            'status' => true,
            'message' => 'تم حفظ القياسات بنجاح',
            'data' => $measurement
        ], Response::HTTP_CREATED);
    }

    public function show($id)
    {
        $item = PhysicalMeasurement::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على القياس',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $item,
        ]);
    }

    public function update(Request $request, $id)
    {
        $measurement = PhysicalMeasurement::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'height' => 'sometimes|required|numeric',
            'weight' => 'sometimes|required|numeric',
            'bodyFatPercentage' => 'nullable|numeric',
            'muscleMass' => 'nullable|numeric',
            'waistCircumference' => 'nullable|numeric',
            'hipCircumference' => 'nullable|numeric',
            'bloodPressureSystolic' => 'nullable|integer',
            'bloodPressureDiastolic' => 'nullable|integer',
            'restingHeartRate' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $validator->errors()
            ], 422);
        }

        $measurement->update($validator->validated());

        return response()->json([
            'status' => true,
            'message' => 'تم التحديث بنجاح',
            'data' => $measurement
        ]);
    }

    public function destroy($id)
    {
        $measurement = PhysicalMeasurement::find($id);

        if (!$measurement) {
            return response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود'
            ], 404);
        }

        $measurement->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم الحذف بنجاح'
        ]);
    }
}