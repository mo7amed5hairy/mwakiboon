<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\ClinicLab;
use App\Models\user\ClinicTest;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicTestController extends Controller
{
    public function index()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $tests = ClinicTest::with(['clinic:id,clinic_name', 'clinicLab:id,lab_name'])
                ->where('clinic_id', $clinicId)
                ->get();

            $formattedTests = $tests->map(function ($test) {
                return [
                    'id' => $test->id,
                    'clinic_id' => $test->clinic_id,
                    'clinic_name' => optional($test->clinic)->clinic_name,
                    'clinic_lab_id' => $test->clinic_lab_id,
                    'lab_name' => optional($test->clinicLab)->lab_name,
                    'test_name' => $test->test_name,
                    'cost' => $test->cost,
                    'created_at' => $test->created_at,
                    'updated_at' => $test->updated_at,
                ];
            });

            return response()->json([
                'message' => 'تم جلب الفحوصات بنجاح',
                'status' => true,
                'data' => $formattedTests,
            ], 200);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء جلب الفحوصات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }



    public function store(Request $request, $clinic_lab_id)
    {
        try {
            $validated = $request->validate([
                'test_name' => 'required|string|max:255',
                'cost' => 'required|numeric|min:0',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        try {
            // تحقق من وجود المختبر
            $clinicLab = ClinicLab::findOrFail($clinic_lab_id);
            $clinic_id = $clinicLab->clinic_id;

            // منع التكرار
            $exists = ClinicTest::where('clinic_lab_id', $clinic_lab_id)
                ->where('test_name', $validated['test_name'])
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'هذا الفحص موجود بالفعل لهذا المختبر',
                    'status' => false,
                ], 409);
            }

            // إنشاء الفحص مع clinic_lab_id و clinic_id
            $test = ClinicTest::create([
                'clinic_id' => $clinic_id,
                'clinic_lab_id' => $clinic_lab_id,
                'test_name' => $validated['test_name'],
                'cost' => $validated['cost'],
            ]);

            // جلب البيانات مع أسماء العيادة والمختبر
            $test->load(['clinic:id,clinic_name', 'clinicLab:id,lab_name']);

            return response()->json([
                'message' => 'تم إضافة الفحص بنجاح',
                'data' => [
                    'id' => $test->id,
                    'clinic_id' => $test->clinic_id,
                    'clinic_name' => $test->clinic->clinic_name,
                    'clinic_lab_id' => $test->clinic_lab_id,
                    'clinic_lab_name' => $test->clinicLab->lab_name,
                    'test_name' => $test->test_name,
                    'cost' => $test->cost,
                    'created_at' => $test->created_at,
                    'updated_at' => $test->updated_at,
                ],
            ], 201);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء إضافة الفحص',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }



    public function show($id)
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $test = ClinicTest::with(['clinic:id,clinic_name', 'clinicLab:id,lab_name'])
                ->where('clinic_id', $clinicId)
                ->findOrFail($id);

            $formattedTest = [
                'id' => $test->id,
                'clinic_id' => $test->clinic_id,
                'clinic_name' => optional($test->clinic)->clinic_name,
                'clinic_lab_id' => $test->clinic_lab_id,
                'lab_name' => optional($test->clinicLab)->lab_name,
                'test_name' => $test->test_name,
                'cost' => $test->cost,
                'created_at' => $test->created_at,
                'updated_at' => $test->updated_at,
            ];

            return response()->json([
                'message' => 'تم جلب الفحص بنجاح',
                'status' => true,
                'data' => $formattedTest,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'الفحص غير موجود',
                'status' => false
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'حدث خطأ أثناء جلب الفحص',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'test_name' => 'required|string|max:255',
                'cost' => 'required|numeric|min:0',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        try {
            $test = ClinicTest::findOrFail($id);

            // تحقق من وجود نفس test_name لنفس clinic_lab_id مع استبعاد السجل الحالي
            $exists = ClinicTest::where('clinic_lab_id', $test->clinic_lab_id)
                ->where('test_name', $validated['test_name'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'هذا الفحص موجود بالفعل لهذا المختبر',
                    'status' => false,
                ], 409);
            }

            // تحديث الحقول المطلوبة فقط
            $test->update([
                'test_name' => $validated['test_name'],
                'cost' => $validated['cost'],
            ]);

            // return response()->json([
            //     'message' => 'تم تحديث بيانات الفحص بنجاح',
            //     'data' => $test,
            // ], 200);


            return response()->json([
                'message' => 'تم تحديث  بيانات الفحص بنجاح',
                'data' => [
                    'id' => $test->id,
                    'clinic_id' => $test->clinic_id,
                    'clinic_name' => $test->clinic->clinic_name,
                    'clinic_lab_id' => $test->clinic_lab_id,
                    'clinic_lab_name' => $test->clinicLab->lab_name,
                    'test_name' => $test->test_name,
                    'cost' => $test->cost,
                    'created_at' => $test->created_at,
                    'updated_at' => $test->updated_at,
                ],
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفحص غير موجود',
                'status' => false
            ], 404));
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء تحديث بيانات الفحص',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }


    public function destroy($id)
    {
        try {
            $test = ClinicTest::findOrFail($id);
            $test->delete();

            return response()->json([
                'message' => 'تم حذف الفحص بنجاح',
                'status' => true
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفحص غير موجود',
                'status' => false
            ], 404));
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء حذف الفحص',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
