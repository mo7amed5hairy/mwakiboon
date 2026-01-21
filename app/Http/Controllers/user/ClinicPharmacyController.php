<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\user\ClinicPharmacy;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicPharmacyController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = ClinicPharmacy::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId) // ✅ فلترة حسب عيادة المستخدم
            ->get()
            ->map(function ($pharmacy) {
                return [
                    'id' => $pharmacy->id,
                    'clinic_id' => $pharmacy->clinic_id,
                    'clinic_name' => optional($pharmacy->clinic)->clinic_name,
                    'pharmacy_name' => $pharmacy->pharmacy_name,
                    'phone' => $pharmacy->phone,
                    'created_at' => $pharmacy->created_at,
                    'updated_at' => $pharmacy->updated_at,
                ];
            });

        return response()->json([
            'message' => 'تم جلب بيانات الصيدليات بنجاح',
            'status' => true,
            'data' => $data,
        ]);
    }



    public function store(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id; // ناخد العيادة من المستخدم

            $data = $request->validate([
                // نحذف clinic_id من هنا لأنه يحدد من المستخدم
                'pharmacy_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('clinic_pharmacies')->where(function ($query) use ($clinicId) {
                        return $query->where('clinic_id', $clinicId);
                    }),
                ],
                'phone' => 'required|string|max:20',
            ]);

            // نضيف clinic_id يدويًا
            $data['clinic_id'] = $clinicId;
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $pharmacy = ClinicPharmacy::create($data);
        $pharmacy->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة الصيدلية بنجاح',
            'status' => true,
            'data' => [
                'id' => $pharmacy->id,
                'clinic_id' => $pharmacy->clinic_id,
                'clinic_name' => optional($pharmacy->clinic)->clinic_name,
                'pharmacy_name' => $pharmacy->pharmacy_name,
                'phone' => $pharmacy->phone,
                'created_at' => $pharmacy->created_at,
                'updated_at' => $pharmacy->updated_at,
            ],
        ], 201);
    }





    public function update(Request $request, $id)
    {
        $pharmacy = ClinicPharmacy::findOrFail($id);

        try {
            $clinicId = Auth::user()->clinic_id; // ناخد العيادة من المستخدم

            $data = $request->validate([
                // نشيل التحقق من clinic_id لأنه ثابت من المستخدم
                'pharmacy_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('clinic_pharmacies')
                        ->ignore($pharmacy->id)
                        ->where(function ($query) use ($clinicId) {
                            return $query->where('clinic_id', $clinicId);
                        }),
                ],
                'phone' => 'required|string|max:20',
            ]);

            $data['clinic_id'] = $clinicId;
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $pharmacy->update($data);
        $pharmacy->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث بيانات الصيدلية بنجاح',
            'status' => true,
            'data' => [
                'id' => $pharmacy->id,
                'clinic_id' => $pharmacy->clinic_id,
                'clinic_name' => optional($pharmacy->clinic)->clinic_name,
                'pharmacy_name' => $pharmacy->pharmacy_name,
                'phone' => $pharmacy->phone,
                'created_at' => $pharmacy->created_at,
                'updated_at' => $pharmacy->updated_at,
            ],
        ], 200);
    }


    public function show($id)
    {
        $pharmacy = ClinicPharmacy::with('clinic:id,clinic_name')->find($id);

        if (!$pharmacy || $pharmacy->clinic_id != Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'الصيدلية غير موجودة',
                'status' => false
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب بيانات الصيدلية بنجاح',
            'status' => true,
            'data' => [
                'id' => $pharmacy->id,
                'clinic_id' => $pharmacy->clinic_id,
                'clinic_name' => optional($pharmacy->clinic)->clinic_name,
                'pharmacy_name' => $pharmacy->pharmacy_name,
                'phone' => $pharmacy->phone,
                'created_at' => $pharmacy->created_at,
                'updated_at' => $pharmacy->updated_at,
            ],
        ]);
    }


    public function destroy($id)
    {
        $pharmacy = ClinicPharmacy::find($id);

        if (!$pharmacy) {
            throw new HttpResponseException(response()->json([
                'message' => 'الصيدلية غير موجودة',
                'status' => false
            ], 404));
        }

        $pharmacy->delete();

        return response()->json([
            'message' => 'تم حذف الصيدلية بنجاح',
            'status' => true
        ]);
    }
}
