<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\CoverageCategory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;


class CoverageCategoryController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $request->validate([
            'company_id' => 'required|exists:insurance_companies,id',
        ]);

        $companyId = $request->company_id;

        $categories = CoverageCategory::with(['company', 'clinic'])
            ->where('clinic_id', $clinicId)
            ->where('company_id', $companyId) // ✅ التصفية حسب الشركة
            ->get()
            ->map(function ($category) {
                return [
                    'id' => $category->id,
                    'company_name' => $category->company->name ?? null,
                    'clinic_name' => $category->clinic->clinic_name ?? null,
                    'name' => $category->name,
                    'coverage_percentage' => $category->coverage_percentage,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $categories
        ]);
    }




    // public function store(Request $request)
    // {
    //     try {
    //         $userClinicId = Auth::user()->clinic_id;

    //         if (!$userClinicId) {
    //             throw new HttpResponseException(response()->json([
    //                 'status' => false,
    //                 'message' => 'المستخدم غير مرتبط بعيادة.',
    //             ], 403));
    //         }


    //             $validator = Validator::make($request->all(), [
    //                 'company_id' => 'required|exists:insurance_companies,id',
    //                 'name' => [
    //                     'required',
    //                     'string',
    //                     'max:255',
    //                     Rule::unique('coverage_categories', 'name')
    //                         ->where(function ($query) use ($request, $userClinicId) {
    //                             return $query->where('company_id', $request->company_id)
    //                                          ->where('clinic_id', $userClinicId);
    //                         }),
    //                 ],
    //                 'coverage_percentage' => 'required|numeric|min:0|max:100',
    //             ]);
                
                
    //         if ($validator->fails()) {
    //             throw new ValidationException($validator);
    //         }

    //         // تحقق من التكرار باستخدام clinic_id من المستخدم
    //         $existing = CoverageCategory::where('company_id', $request->company_id)
    //             ->where('clinic_id', $userClinicId)
    //             ->where('name', $request->name)
    //             ->first();

    //         if ($existing) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'هذه الفئة التأمينية موجودة بالفعل لنفس الشركة والعيادة.'
    //             ], 409); // Conflict
    //         }

    //         // دمج بيانات التحقق مع clinic_id من المستخدم
    //         $data = $validator->validated();
    //         $data['clinic_id'] = $userClinicId;

    //         $category = CoverageCategory::create($data);

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم إضافة فئة التأمين بنجاح',
    //             'data' => $category
    //         ], 201);
    //     } catch (\Illuminate\Validation\ValidationException $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'هذه الفئة موجودة بالفعل لنفس العيادة والشركة',
    //             'errors' => $e->errors(),
    //         ], 422);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'حدث خطأ غير متوقع',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
    
public function store(Request $request)
{
    try {
        $userClinicId = Auth::user()->clinic_id;

        if (!$userClinicId) {
            return response()->json([
                'status' => false,
                'message' => 'المستخدم غير مرتبط بعيادة.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'company_id' => 'required|exists:insurance_companies,id',
            'name' => 'required|string|max:255',
            'coverage_percentage' => 'required|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            throw new \Illuminate\Validation\ValidationException($validator);
        }

        // تنظيف الاسم للتحقق (trim + lower) لمنع اختلاف المسافات/case
        $normalizedName = mb_strtolower(trim($request->name));

        // تحقق من التكرار (نتأكد من تجاهل السجلات المحذوفة soft deleted)
        $existing = CoverageCategory::where('company_id', $request->company_id)
            ->where('clinic_id', $userClinicId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
            ->whereNull('deleted_at')
            ->first();

        if ($existing) {
            return response()->json([
                'status' => false,
                'message' => 'هذه الفئة التأمينية موجودة بالفعل لنفس الشركة والعيادة.'
            ], 409);
        }

        $data = $validator->validated();
        $data['clinic_id'] = $userClinicId;
        $data['name'] = trim($request->name);

        // حاول الإدخال — إذا DB رمت خطأ (مثلاً قيد فريد)، نلقطه
        try {
            $category = CoverageCategory::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة فئة التأمين بنجاح',
                'data' => $category
            ], 201);

        } catch (\Illuminate\Database\QueryException $qe) {
            // Duplicate entry (unique constraint)
            if (isset($qe->errorInfo[1]) && $qe->errorInfo[1] == 1062) {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الفئة التأمينية موجودة بالفعل لنفس الشركة والعيادة.',
                ], 409);
            }

            // أي خطأ SQL آخر — لوج ونرجع 500
            \Log::error('CoverageCategory QueryException: '.$qe->getMessage(), [
                'company_id' => $request->company_id,
                'clinic_id' => $userClinicId,
                'name' => $request->name,
                'error' => $qe->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ في قاعدة البيانات',
                'error' => $qe->getMessage(),
            ], 500);
        }

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'status' => false,
            'message' => 'فشل التحقق من البيانات',
            'errors' => $e->errors(),
        ], 422);

    } catch (\Exception $e) {
        \Log::error('CoverageCategory store exception: '.$e->getMessage(), [
            'input' => $request->all()
        ]);

        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ غير متوقع',
            'error' => $e->getMessage(),
        ], 500);
    }
}






    public function update(Request $request, $id)
    {
        try {
            $category = CoverageCategory::findOrFail($id);

            $userClinicId = Auth::user()->clinic_id;
            if (!$userClinicId) {
                return response()->json([
                    'status' => false,
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'company_id' => 'required|exists:insurance_companies,id',
                'name' => 'required|string|max:255',
                'coverage_percentage' => 'required|numeric|min:0|max:100',
                // نحذف 'clinic_id' من التحقق لأنه من المستخدم
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            $validated = $validator->validated();

            // تحقق من التكرار مع استثناء السجل الحالي وباستخدام عيادة المستخدم
            $existing = CoverageCategory::where('company_id', $validated['company_id'])
                ->where('clinic_id', $userClinicId)
                ->where('name', $validated['name'])
                ->where('id', '!=', $id)
                ->first();

            if ($existing) {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الفئة التأمينية موجودة بالفعل لنفس الشركة والعيادة.'
                ], 409);
            }

            // أضف clinic_id من المستخدم للبيانات المُحدّثة
            $validated['clinic_id'] = $userClinicId;

            $category->update($validated);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث فئة التأمين بنجاح',
                'data' => $category
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'فئة التأمين غير موجودة'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ في الخادم',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function show($id)
    {
        $category = CoverageCategory::with(['company', 'clinic'])->find($id);

        if (!$category) {
            return response()->json(['message' => 'Coverage category not found'], 404);
        }

        return response()->json([
            'id' => $category->id,
            'company_name' => $category->company->name ?? null,
            'clinic_name' => $category->clinic->clinic_name ?? null,
            'name' => $category->name,
            'coverage_percentage' => $category->coverage_percentage,
        ]);
    }


    public function destroy($id)
    {
        try {
            $category = CoverageCategory::findOrFail($id);
            $category->delete();

            return response()->json([
                'status' => true,
                'message' => 'تم حذف فئة التأمين بنجاح'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'فئة التأمين غير موجودة'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ  ',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
