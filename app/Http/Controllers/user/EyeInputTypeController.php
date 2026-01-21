<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\EyeInputType;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class EyeInputTypeController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $items = EyeInputType::with('clinic:id,clinic_name', 'eyeDiagnosis')
            ->where('clinic_id', $clinicId)
            ->get();

        $mappedItems = $items->map(function ($item) {
            return [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'type' => $item->type,
                'diagnosis' => $item->eyeDiagnosis->map(function ($diag) {
                    return [
                        'id' => $diag->id,
                        'diagnose' => $diag->diagnosis
                    ];
                }),
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return response()->json([
            'message' => 'تم جلب أنواع مدخلات العيون بنجاح',
            'status' => true,
            'data' => $mappedItems,
        ]);
    }




    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' لأنها بتُؤخذ من المستخدم المسجل
                'type' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        // التحقق من التكرار بنفس العيادة
        $exists = EyeInputType::where('clinic_id', $clinicId)
            ->where('type', $data['type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا النوع مضاف بالفعل لهذه العيادة',
                'status' => false,
            ], 409);
        }

        // ضف clinic_id للبيانات قبل الإنشاء
        $data['clinic_id'] = $clinicId;

        $item = EyeInputType::create($data);
        $item->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة نوع مدخل العيون بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'type' => $item->type,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ], 201);
    }




    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' لأنها تأتي من المستخدم
                'type' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        $item = EyeInputType::findOrFail($id);

        // تحقق من التكرار مع تجاهل السجل الحالي وباستخدام clinic_id من المستخدم
        $exists = EyeInputType::where('clinic_id', $clinicId)
            ->where('type', $data['type'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا النوع مضاف بالفعل لهذه العيادة',
                'status' => false,
            ], 409);
        }

        // نضيف clinic_id للبيانات
        $data['clinic_id'] = $clinicId;

        $item->update($data);
        $item->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث نوع مدخل العيون بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'type' => $item->type,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }




    public function show($id)
    {
        $item = EyeInputType::with('clinic:id,clinic_name', 'eyeDiagnosis')->find($id);

        if (!$item || $item->clinic_id != Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'نوع مدخل العين غير موجود',
                'status' => false,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب نوع مدخل العين بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'type' => $item->type,
                'diagnosis' => $item->eyeDiagnosis->map(function ($diagnosis) {
                    return [
                        'id' => $diagnosis->id,
                        'diagnosis' => $diagnosis->diagnosis,
                    ];
                }),
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }




    public function destroy($id)
    {
        $item = EyeInputType::find($id);

        if (!$item) {
            throw new HttpResponseException(response()->json([
                'message' => 'نوع مدخل العين غير موجود',
                'status' => false,
            ], 404));
        }

        $item->delete();

        return response()->json([
            'message' => 'تم حذف نوع مدخل العين بنجاح',
            'status' => true,
        ]);
    }
}
