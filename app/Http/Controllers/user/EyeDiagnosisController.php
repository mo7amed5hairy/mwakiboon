<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\EyeDiagnosis;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class EyeDiagnosisController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $items = EyeDiagnosis::with(['clinic:id,clinic_name', 'eyeInputType:id,type'])
            ->where('clinic_id', $clinicId)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'clinic_id' => $item->clinic_id,
                    'clinic_name' => optional($item->clinic)->clinic_name,
                    'eye_input_type_id' => $item->eye_input_type_id,
                    'eye_input_type' => optional($item->eyeInputType)->type,
                    'diagnosis' => $item->diagnosis,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

        return response()->json([
            'message' => 'تم جلب التشخيصات بنجاح',
            'status' => true,
            'data' => $items,
        ]);
    }




    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' لأنه هيتحدد من المستخدم
                'eye_input_type_id' => 'required|exists:eye_input_types,id',
                'diagnosis' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // خذ clinic_id من المستخدم المسجل
        $clinicId = Auth::user()->clinic_id;

        // تحقق من وجود diagnosis مكرر في نفس العيادة بغض النظر عن نوع المدخل
        $exists = EyeDiagnosis::where('diagnosis', $data['diagnosis'])
            ->where('clinic_id', $clinicId)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا التشخيص موجود بالفعل لنفس العيادة',
                'status' => false,
            ], 409);
        }

        // دمج clinic_id مع البيانات قبل الإنشاء
        $data['clinic_id'] = $clinicId;

        $item = EyeDiagnosis::create($data);
        $item->load(['clinic:id,clinic_name', 'eyeInputType:id,type']);

        return response()->json([
            'message' => 'تم إضافة التشخيص بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'eye_input_type_id' => $item->eye_input_type_id,
                'eye_input_type' => optional($item->eyeInputType)->type,
                'diagnosis' => $item->diagnosis,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ], 201);
    }



    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' لأنه هيتحدد من المستخدم
                'eye_input_type_id' => 'required|exists:eye_input_types,id',
                'diagnosis' => 'required|string|max:255',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        $item = EyeDiagnosis::findOrFail($id);

        // تحقق من وجود diagnosis مكرر في نفس العيادة مع استثناء السجل الحالي
        $exists = EyeDiagnosis::where('diagnosis', $data['diagnosis'])
            ->where('clinic_id', $clinicId)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا التشخيص موجود بالفعل لنفس العيادة',
                'status' => false,
            ], 409);
        }

        // ضف clinic_id للبيانات قبل التحديث
        $data['clinic_id'] = $clinicId;

        $item->update($data);
        $item->load(['clinic:id,clinic_name', 'eyeInputType:id,type']);

        return response()->json([
            'message' => 'تم تحديث التشخيص بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'eye_input_type_id' => $item->eye_input_type_id,
                'eye_input_type' => optional($item->eyeInputType)->type,
                'diagnosis' => $item->diagnosis,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }




    public function show($id)
    {
        $item = EyeDiagnosis::with(['clinic:id,clinic_name', 'eyeInputType:id,type'])->find($id);

        if (!$item || $item->clinic_id != Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'التشخيص غير موجود',
                'status' => false,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب التشخيص بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'eye_input_type_id' => $item->eye_input_type_id,
                'eye_input_type' => optional($item->eyeInputType)->type,
                'diagnosis' => $item->diagnosis,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }


    public function destroy($id)
    {
        $item = EyeDiagnosis::find($id);

        if (!$item) {
            throw new HttpResponseException(response()->json([
                'message' => 'التشخيص غير موجود',
                'status' => false,
            ], 404));
        }

        $item->delete();

        return response()->json([
            'message' => 'تم حذف التشخيص بنجاح',
            'status' => true,
        ]);
    }
}
