<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\user\DentalInputType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class DentalInputTypeController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $items = DentalInputType::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get();

        return response()->json([
            'message' => 'تم جلب بيانات أنواع مدخلات الأسنان بنجاح',
            'status' => true,
            'data' => $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'clinic_id' => $item->clinic_id,
                    'clinic_name' => optional($item->clinic)->clinic_name,
                    'name' => $item->name,
                    'type' => $item->type,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            }),
        ]);
    }


    public function store(Request $request)
    {
        try {
            $userClinicId = Auth::user()->clinic_id;
            if (!$userClinicId) {
                return response()->json([
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                    'status' => false,
                ], 403);
            }

            $data = $request->validate([
                'name' => 'required|string|max:255',
                'type' => 'required|string|max:255',
                // لا نتحقق من clinic_id لأننا نأخذها من المستخدم
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // إضافة clinic_id من المستخدم للبيانات
        $data['clinic_id'] = $userClinicId;

        // منع التكرار بنفس clinic_id و name و type
        $exists = DentalInputType::where('clinic_id', $data['clinic_id'])
            ->where('name', $data['name'])
            ->where('type', $data['type'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا النوع موجود بالفعل لنفس العيادة',
                'status' => false,
            ], 409);
        }

        $item = DentalInputType::create($data);
        $item->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة نوع مدخل الأسنان بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'name' => $item->name,
                'type' => $item->type,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ], 201);
    }


    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $item = DentalInputType::with('clinic:id,clinic_name')->find($id);

        if (!$item || $item->clinic_id != $clinicId) {
            throw new HttpResponseException(response()->json([
                'message' => 'نوع مدخل الأسنان غير موجود',
                'status' => false,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب بيانات نوع مدخل الأسنان بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'name' => $item->name,
                'type' => $item->type,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }


    public function update(Request $request, $id)
    {
        $item = DentalInputType::findOrFail($id);

        $userClinicId = Auth::user()->clinic_id;
        if (!$userClinicId) {
            return response()->json([
                'message' => 'المستخدم غير مرتبط بعيادة.',
                'status' => false,
            ], 403);
        }

        // تأكد أن العنصر الذي نحدثه يخص نفس العيادة
        if ($item->clinic_id != $userClinicId) {
            return response()->json([
                'message' => 'غير مسموح بتحديث هذا النوع لأنه لا ينتمي لعيادتك.',
                'status' => false,
            ], 403);
        }

        try {
            $data = $request->validate([
                // 'clinic_id' => 'required|exists:clinics,id', // نحذف هذا السطر
                'name' => 'required|string|max:255',
                'type' => 'required|string|max:255',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // نضيف clinic_id من المستخدم للبيانات
        $data['clinic_id'] = $userClinicId;

        // منع التكرار مع استثناء السجل الحالي
        $exists = DentalInputType::where('clinic_id', $data['clinic_id'])
            ->where('name', $data['name'])
            ->where('type', $data['type'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'هذا النوع موجود بالفعل لنفس العيادة',
                'status' => false,
            ], 409);
        }

        $item->update($data);
        $item->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث نوع مدخل الأسنان بنجاح',
            'status' => true,
            'data' => [
                'id' => $item->id,
                'clinic_id' => $item->clinic_id,
                'clinic_name' => optional($item->clinic)->clinic_name,
                'name' => $item->name,
                'type' => $item->type,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ],
        ]);
    }


    public function destroy($id)
    {
        $item = DentalInputType::findOrFail($id);
        $item->delete();

        return response()->json([
            'message' => 'تم حذف نوع مدخل الأسنان بنجاح',
            'status' => true,
        ]);
    }
}
