<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\ClinicLab;
use App\Models\user\ClinicTest;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicLabController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $labs = ClinicLab::with('clinic:id,clinic_name')
                ->withCount('tests')
                ->where('clinic_id', $clinicId) // ✅ فلترة حسب عيادة المستخدم
                ->get();

            $labs = $labs->map(function ($lab) {
                return [
                    'id' => $lab->id,
                    'clinic_id' => $lab->clinic_id,
                    'clinic_name' => optional($lab->clinic)->clinic_name,
                    'lab_name' => $lab->lab_name,
                    'phone_number' => $lab->phone_number,
                    'email' => $lab->email,
                    'test_count' => $lab->tests_count,
                    'created_at' => $lab->created_at,
                    'updated_at' => $lab->updated_at,
                ];
            });

            return response()->json([
                'message' => 'تم جلب المختبرات بنجاح',
                'status' => true,
                'data' => $labs,
            ], 200);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء جلب المختبرات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }



    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'lab_name' => 'required|string|max:255',
                'phone_number' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        try {
            $clinicId = Auth::user()->clinic_id;

            $exists = ClinicLab::where('clinic_id', $clinicId)
                ->where('lab_name', $validated['lab_name'])
                ->exists();

            if ($exists) {
                throw new HttpResponseException(response()->json([
                    'message' => 'هذا المختبر مسجل بالفعل في نفس العيادة',
                    'status' => false,
                ], 409));
            }

            $lab = ClinicLab::create([
                'clinic_id' => $clinicId,
                'lab_name' => $validated['lab_name'],
                'phone_number' => $validated['phone_number'] ?? null,
                'email' => $validated['email'] ?? null,
            ]);

            return response()->json([
                'message' => 'تم إضافة المختبر بنجاح',
                'status' => true,
                'data' => $lab,
            ], 201);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء الإضافة',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }




    public function show($id)
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            // أولًا بنجيب المعمل بشرط يكون تبع نفس العيادة
            $lab = ClinicLab::with('clinic:id,clinic_name')
                ->where('clinic_id', $clinicId)
                ->findOrFail($id);

            // ثم نجيب الفحوصات الخاصة به فقط
            $tests = ClinicTest::where('clinic_lab_id', $id)
                ->where('clinic_id', $clinicId)
                ->get();

            $labData = [
                'id' => $lab->id,
                'clinic_id' => $lab->clinic_id,
                'clinic_name' => optional($lab->clinic)->clinic_name,
                'lab_name' => $lab->lab_name,
                'phone_number' => $lab->phone_number,
                'email' => $lab->email,
                'created_at' => $lab->created_at,
                'updated_at' => $lab->updated_at,
                'deleted_at' => $lab->deleted_at,
                'tests' => $tests->map(function ($test) {
                    return [
                        'id' => $test->id,
                        'test_name' => $test->test_name,
                        'cost' => $test->cost,
                        'created_at' => $test->created_at,
                        'updated_at' => $test->updated_at,
                    ];
                }),
            ];

            return response()->json([
                'status' => true,
                'data' => $labData,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'المعمل غير موجود أو لا يتبع العيادة الخاصة بك',
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات',
                'error' => $e->getMessage(),
            ], 500);
        }
    }





    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                // حذفنا clinic_id من هنا لأنه هيتم أخذه من المستخدم
                'lab_name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
            ]);

            $clinicId = Auth::user()->clinic_id;

            $lab = ClinicLab::where('id', $id)->where('clinic_id', $clinicId)->first();

            if (!$lab) {
                throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
            }

            // تحديث مع إضافة clinic_id من المستخدم (لو عايز تثبته ضمن البيانات)
            $lab->update(array_merge($validated, ['clinic_id' => $clinicId]));

            return response()->json([
                'message' => 'تم تحديث بيانات المختبر بنجاح',
                'status' => true,
                'data' => $lab,
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'المختبر غير موجود أو لا يخص العيادة الخاصة بك',
                'status' => false,
            ], 404));
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء التحديث',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $lab = ClinicLab::findOrFail($id);
            $lab->delete();

            return response()->json([
                'message' => 'تم حذف المختبر بنجاح',
                'status' => true
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'المختبر غير موجود',
                'status' => false
            ], 404));
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء الحذف',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
