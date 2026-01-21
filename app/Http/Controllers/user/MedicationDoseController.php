<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\user\MedicationDose;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class MedicationDoseController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = MedicationDose::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId) // ✅ فلترة حسب عيادة المستخدم
            ->get()
            ->map(function ($dose) {
                return [
                    'id' => $dose->id,
                    'clinic_id' => $dose->clinic_id,
                    'clinic_name' => optional($dose->clinic)->clinic_name,
                    'dose_name' => $dose->dose_name,
                    'created_at' => $dose->created_at,
                    'updated_at' => $dose->updated_at,
                ];
            });

        return response()->json([
            'message' => 'تم جلب بيانات الجرعات بنجاح',
            'status' => true,
            'data' => $data,
        ]);
    }


    public function store(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' من الفاليديشن لأنه مرتبط بالمستخدم فقط
                'dose_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('medication_doses')->where(function ($query) use ($clinic_id) {
                        return $query->where('clinic_id', $clinic_id);
                    }),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // نضيف clinic_id من المستخدم
        $data['clinic_id'] = $clinic_id;

        $dose = MedicationDose::create($data);
        $dose->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة الجرعة بنجاح',
            'status' => true,
            'data' => [
                'id' => $dose->id,
                'clinic_id' => $dose->clinic_id,
                'clinic_name' => optional($dose->clinic)->clinic_name,
                'dose_name' => $dose->dose_name,
                'created_at' => $dose->created_at,
                'updated_at' => $dose->updated_at,
            ],
        ], 201);
    }



    public function update(Request $request, $id)
    {
        $dose = MedicationDose::findOrFail($id);

        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                // نحذف 'clinic_id' من الفاليديشن
                'dose_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('medication_doses')->where(function ($query) use ($clinic_id) {
                        return $query->where('clinic_id', $clinic_id);
                    })->ignore($dose->id),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // نتأكد أن التحديث يبقى مرتبط بالعيادة الخاصة بالمستخدم فقط
        $data['clinic_id'] = $clinic_id;

        $dose->update($data);
        $dose->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث بيانات الجرعة بنجاح',
            'status' => true,
            'data' => [
                'id' => $dose->id,
                'clinic_id' => $dose->clinic_id,
                'clinic_name' => optional($dose->clinic)->clinic_name,
                'dose_name' => $dose->dose_name,
                'created_at' => $dose->created_at,
                'updated_at' => $dose->updated_at,
            ],
        ], 200);
    }


    /**
     * Display the specified medication dose.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     * If the medication dose is not found.
     */

    public function show($id)
    {
        $dose = MedicationDose::with('clinic:id,clinic_name')->find($id);

        if (!$dose) {
            throw new HttpResponseException(response()->json([
                'message' => 'الجرعة غير موجودة',
                'status' => false,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب بيانات الجرعة بنجاح',
            'status' => true,
            'data' => [
                'id' => $dose->id,
                'clinic_id' => $dose->clinic_id,
                'clinic_name' => optional($dose->clinic)->clinic_name,
                'dose_name' => $dose->dose_name,
                'created_at' => $dose->created_at,
                'updated_at' => $dose->updated_at,
            ],
        ]);
    }

    public function destroy($id)
    {
        $dose = MedicationDose::find($id);

        if (!$dose) {
            throw new HttpResponseException(response()->json([
                'message' => 'الجرعة غير موجودة',
                'status' => false,
            ], 404));
        }

        $dose->delete();

        return response()->json([
            'message' => 'تم حذف الجرعة بنجاح',
            'status' => true,
        ]);
    }
}
