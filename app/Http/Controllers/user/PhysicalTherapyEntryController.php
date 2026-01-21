<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PhysicalTherapyEntry;
use Illuminate\Http\Exceptions\HttpResponseException;

class PhysicalTherapyEntryController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $entries = PhysicalTherapyEntry::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get()
            ->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'clinic_id' => $entry->clinic_id,
                    'clinic_name' => optional($entry->clinic)->clinic_name,
                    'type' => $entry->type,
                    'name' => $entry->name,
                    'created_at' => $entry->created_at,
                    'updated_at' => $entry->updated_at,
                ];
            });

        return response()->json([
            'message' => 'تم جلب مدخلات العلاج الطبيعي بنجاح',
            'status' => true,
            'data' => $entries,
        ]);
    }


    public function store(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                'type' => ['required', Rule::in(['plan', 'procedure', 'diagnosis'])],
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('physical_therapy_entries')->where(function ($query) use ($clinic_id, $request) {
                        return $query->where('clinic_id', $clinic_id)
                            ->where('type', $request->type);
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

        $data['clinic_id'] = $clinic_id;

        $entry = PhysicalTherapyEntry::create($data);
        $entry->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم إضافة مدخل العلاج الطبيعي بنجاح',
            'status' => true,
            'data' => [
                'id' => $entry->id,
                'clinic_id' => $entry->clinic_id,
                'clinic_name' => optional($entry->clinic)->clinic_name,
                'type' => $entry->type,
                'name' => $entry->name,
                'created_at' => $entry->created_at,
                'updated_at' => $entry->updated_at,
            ],
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $entry = PhysicalTherapyEntry::findOrFail($id);
        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                'type' => ['required', Rule::in(['plan', 'procedure', 'diagnosis'])],
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::unique('physical_therapy_entries')->where(function ($query) use ($clinic_id, $request) {
                        return $query->where('clinic_id', $clinic_id)
                            ->where('type', $request->type);
                    })->ignore($entry->id),
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        $data['clinic_id'] = $clinic_id;

        $entry->update($data);
        $entry->load('clinic:id,clinic_name');

        return response()->json([
            'message' => 'تم تحديث مدخل العلاج الطبيعي بنجاح',
            'status' => true,
            'data' => [
                'id' => $entry->id,
                'clinic_id' => $entry->clinic_id,
                'clinic_name' => optional($entry->clinic)->clinic_name,
                'type' => $entry->type,
                'name' => $entry->name,
                'created_at' => $entry->created_at,
                'updated_at' => $entry->updated_at,
            ],
        ]);
    }

    // public function show(Request $request)
    // {
    //     $user = Auth::user();
    //     $clinicId = $user->clinic_id;
    //     $type = $request->input('type');

    //     if (!$type) {
    //         return response()->json([
    //             'message' => 'برجاء تحديد نوع المدخلات',
    //             'status' => false,
    //         ], 422);
    //     }

    //     $entries = PhysicalTherapyEntry::with('clinic:id,clinic_name')
    //         ->where('type', $type)
    //         ->where('clinic_id', $clinicId)
    //         ->get()
    //         ->map(function ($entry) {
    //             return [
    //                 'id' => $entry->id,
    //                 'clinic_id' => $entry->clinic_id,
    //                 'clinic_name' => optional($entry->clinic)->clinic_name,
    //                 'type' => $entry->type,
    //                 'name' => $entry->name,
    //                 'created_at' => $entry->created_at,
    //                 'updated_at' => $entry->updated_at,
    //                 'user_id' => $clinicId
    //             ];
    //         });

    //     return response()->json([
    //         'message' => 'تم جلب المدخلات حسب النوع والعيادة بنجاح',
    //         'status' => true,
    //         'data' => $entries,
    //     ]);
    // }


    public function getPhysicalEntriesByTpe(Request $request)
    {
        $user = Auth::user();
        $clinicId = $user->clinic_id;
        $type = $request->input('type');

        if (!$type) {
            return response()->json([
                'message' => 'برجاء تحديد نوع المدخلات',
                'status' => false,
            ], 422);
        }

        $entries = PhysicalTherapyEntry::with('clinic:id,clinic_name')
            ->where('type', $type)
            ->where('clinic_id', $clinicId)
            ->get();

        $formatted = $entries->map(function ($entry) use ($clinicId) {
            return [
                'id' => $entry->id,
                // 'clinic_id' => $entry->clinic_id,
                // 'clinic_name' => optional($entry->clinic)->clinic_name,
                'type' => $entry->type,
                'name' => $entry->name,
                'created_at' => $entry->created_at,
                'updated_at' => $entry->updated_at,
            ];
        });

        return response()->json([
            'message' => 'تم جلب المدخلات حسب النوع والعيادة بنجاح',
            'status' => true,
            'user_clinic_id' => $clinicId, // وتمت الإضافة هنا كمان
            'data' => $formatted,
        ]);
    }





    public function destroy($id)
    {
        $entry = PhysicalTherapyEntry::find($id);

        if (!$entry) {
            throw new HttpResponseException(response()->json([
                'message' => 'مدخل العلاج الطبيعي غير موجود',
                'status' => false,
            ], 404));
        }

        $entry->delete();

        return response()->json([
            'message' => 'تم حذف مدخل العلاج الطبيعي بنجاح',
            'status' => true,
        ]);
    }
}
