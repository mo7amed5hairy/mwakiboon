<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\Medication;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;

class MedicationController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = Medication::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get()
            ->map(function ($med) {
                return [
                    'id' => $med->id,
                    'clinic_id' => $med->clinic_id,
                    'clinic_name' => optional($med->clinic)->clinic_name,
                    'medication_name' => $med->medication_name,
                    'created_at' => $med->created_at,
                    'updated_at' => $med->updated_at,
                ];
            });

        return response()->json([
            'message' => 'تم جلب بيانات الأدوية بنجاح',
            'status' => true,
            'data' => $data,
        ]);
    }


    public function store(Request $request)
    {
        try {
            // ناخد clinic_id من المستخدم وليس من الريكوست
            $clinic_id = Auth::user()->clinic_id;

            $data = $request->validate([
                // حذفنا 'clinic_id' من هنا لأنه محجوز للمستخدم فقط
                'medication_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('medications')->where(function ($query) use ($clinic_id) {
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

        $medication = Medication::create($data);
        $medication->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة الدواء بنجاح',
            'status' => true,
            'data' => [
                'id' => $medication->id,
                'clinic_id' => $medication->clinic_id,
                'clinic_name' => optional($medication->clinic)->clinic_name,
                'medication_name' => $medication->medication_name,
                'created_at' => $medication->created_at,
                'updated_at' => $medication->updated_at,
            ],
        ], 201);
    }






    public function update(Request $request, $id)
    {
        $medication = Medication::findOrFail($id);

        // ناخد clinic_id من المستخدم
        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                // حذفنا 'clinic_id' من هنا لأنه محجوز للمستخدم فقط
                'medication_name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('medications')->where(function ($query) use ($clinic_id) {
                        return $query->where('clinic_id', $clinic_id);
                    })->ignore($medication->id),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        // نضمن أن الـ clinic_id لن يتغير ويتم ضبطه من المستخدم فقط
        $data['clinic_id'] = $clinic_id;

        $medication->update($data);
        $medication->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تعديل بيانات الدواء بنجاح',
            'status' => true,
            'data' => [
                'id' => $medication->id,
                'clinic_id' => $medication->clinic_id,
                'clinic_name' => optional($medication->clinic)->clinic_name,
                'medication_name' => $medication->medication_name,
                'created_at' => $medication->created_at,
                'updated_at' => $medication->updated_at,
            ],
        ]);
    }




    public function show($id)
    {
        $medication = Medication::with('clinic:id,clinic_name')->find($id);

        if (!$medication || $medication->clinic_id != Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'الدواء غير موجود',
                'status' => false,
            ], 404));
        }

        return response()->json([
            'message' => 'تم جلب بيانات الدواء بنجاح',
            'status' => true,
            'data' => [
                'id' => $medication->id,
                'clinic_id' => $medication->clinic_id,
                'clinic_name' => optional($medication->clinic)->clinic_name,
                'medication_name' => $medication->medication_name,
                'created_at' => $medication->created_at,
                'updated_at' => $medication->updated_at,
            ],
        ]);
    }


    public function destroy($id)
    {
        $medication = Medication::find($id);

        if (!$medication) {
            throw new HttpResponseException(response()->json([
                'message' => 'الدواء غير موجود',
                'status' => false,
            ], 404));
        }

        $medication->delete();

        return response()->json([
            'message' => 'تم حذف الدواء بنجاح',
            'status' => true,
        ]);
    }
}
