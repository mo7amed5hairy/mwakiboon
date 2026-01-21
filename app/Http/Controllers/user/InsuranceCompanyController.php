<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\InsuranceCompany;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Models\user\InsurancePrice;
use App\Models\user\ClinicProcedure;
use App\Models\user\ClinicLab;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;

class InsuranceCompanyController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $companies = InsuranceCompany::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get();

        $data = $companies->map(function ($company) {
            return [
                'id' => $company->id,
                'clinic_name' => $company->clinic->clinic_name ?? null,
                'name' => $company->name,
                'registration_number' => $company->registration_number,
                'phone' => $company->phone,
                'email' => $company->email,
                'address' => $company->address,
                'contact_person' => $company->contact_person,
                'contact_phone' => $company->contact_phone,
                'notes' => $company->notes,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }


    // public function store(Request $request)
    // {
    //     try {
    //         $validated = validator($request->all(), [
    //             // 'clinic_id' => 'required|exists:clinics,id',  // نحذف هذا السطر
    //             'name' => 'required|string|max:255',
    //             'registration_number' => 'nullable|string|max:255',
    //             'phone' => 'nullable|string|max:20',
    //             'email' => 'nullable|email|max:255',
    //             'address' => 'nullable|string',
    //             'contact_person' => 'nullable|string|max:255',
    //             'contact_phone' => 'nullable|string|max:20',
    //             'notes' => 'nullable|string',
    //         ]);

    //         if ($validated->fails()) {
    //             throw new ValidationException($validated);
    //         }

    //         $clinic_id = Auth::user()->clinic_id; // أخذ الـ clinic_id من المستخدم

    //         // تحقق من التكرار
    //         $existing = InsuranceCompany::where('clinic_id', $clinic_id)
    //             ->where('name', $request->name)
    //             ->first();

    //         if ($existing) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'يوجد بالفعل شركة تأمين بنفس الاسم داخل نفس العيادة.'
    //             ], 409); // Conflict
    //         }

    //         // ندمج الـ clinic_id مع البيانات المُحققة قبل الحفظ
    //         $data = $validated->validated();
    //         $data['clinic_id'] = $clinic_id;

    //         $company = InsuranceCompany::create($data);

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم إضافة شركة التأمين بنجاح',
    //             'data' => $company
    //         ]);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'errors' => $e->errors()
    //         ], 422));
    //     }
    // }
    
    
    
    
   public function store(Request $request)
    {
        try {
            $validated = validator($request->all(), [
                // 'clinic_id' => 'required|exists:clinics,id',  // نحذف هذا السطر
                'name' => 'required|string|max:255',
                'registration_number' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'contact_person' => 'nullable|string|max:255',
                'contact_phone' => 'nullable|string|max:20',
                'notes' => 'nullable|string',
                'default_percentage' => 'nullable|numeric|min:0|max:100',
            ]);

            if ($validated->fails()) {
                throw new ValidationException($validated);
            }

            $clinic_id = Auth::user()->clinic_id; // أخذ الـ clinic_id من المستخدم

            // تحقق من التكرار
            $existing = InsuranceCompany::where('clinic_id', $clinic_id)
                ->where('name', $request->name)
                ->first();

            if ($existing) {
                return response()->json([
                    'status' => false,
                    'message' => 'يوجد بالفعل شركة تأمين بنفس الاسم داخل نفس العيادة.'
                ], 409); // Conflict
            }

            // ندمج الـ clinic_id مع البيانات المُحققة قبل الحفظ
            $data = $validated->validated();
            $data['clinic_id'] = $clinic_id;


            // 👈 هنا الافتراضي 0 لو مش مبعوت
            $data['default_percentage'] = $data['default_percentage'] ?? 0;

            $company = InsuranceCompany::create($data);

            $types = ['procedure', 'test', 'medicine', 'medical_supplies'];
            $this->getAndStoreAvailableItemsForInsurance($company->id, $types);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة شركة التأمين بنجاح',
                'data' => $company
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }



    public function show($id)
    {
        $company = InsuranceCompany::with('clinic:id,clinic_name')->find($id);

        if (!$company || $company->clinic_id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'شركة التأمين غير موجودة',
            ], 404));
        }

        $data = [
            'id' => $company->id,
            'clinic_name' => $company->clinic->clinic_name ?? null,
            'name' => $company->name,
            'registration_number' => $company->registration_number,
            'phone' => $company->phone,
            'email' => $company->email,
            'address' => $company->address,
            'contact_person' => $company->contact_person,
            'contact_phone' => $company->contact_phone,
            'notes' => $company->notes,
        ];

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }


    public function update(Request $request, $id)
    {
        $company = InsuranceCompany::find($id);

        if (!$company) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'شركة التأمين غير موجودة',
            ], 404));
        }

        // تحقق إن الشركة تخص نفس العيادة للمستخدم الحالي (اختياري لكنه مهم للسلامة)
        if ($company->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'غير مسموح بتحديث شركة تأمين ليست ضمن عيادتك.'
            ], 403);
        }

        try {
            $validated = validator($request->all(), [
                // نمنع استقبال clinic_id من التحديث
                // 'clinic_id' => 'sometimes|exists:clinics,id',  // نحذف هذا السطر
                'name' => 'sometimes|string|max:255',
                'registration_number' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string',
                'contact_person' => 'nullable|string|max:255',
                'contact_phone' => 'nullable|string|max:20',
                'notes' => 'nullable|string',
            ]);

            if ($validated->fails()) {
                throw new ValidationException($validated);
            }

            $company->update($validated->validated());

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث شركة التأمين بنجاح',
                'data' => $company
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }
    }


    public function destroy($id)
    {
        $company = InsuranceCompany::find($id);

        if (!$company) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'شركة التأمين غير موجودة',
            ], 404));
        }

        $company->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف شركة التأمين بنجاح'
        ]);
    }
    
      private function getAndStoreAvailableItemsForInsurance($companyId, array $types)
    {
        $clinicId = Auth::user()->clinic_id;

        // 👈 الحصول على النسبة الافتراضية للشركة
        $company = InsuranceCompany::findOrFail($companyId);
        $defaultPercentage = $company->default_percentage ?? 0;

        $allData = [];

        foreach ($types as $type) {
            $data = [];

            switch ($type) {
                case 'procedure':
                    $existingIds = InsurancePrice::where([
                        ['clinic_id', $clinicId],
                        ['company_id', $companyId],
                        ['item_type', 'procedure']
                    ])->pluck('item_id')->toArray();

                    $procedures = ClinicProcedure::where('clinic_id', $clinicId)
                        ->whereNotIn('id', $existingIds)
                        ->get();

                    foreach ($procedures as $procedure) {
                        $originalPrice = $procedure->price;
                        $priceAfterDiscount = $originalPrice - ($originalPrice * $defaultPercentage / 100);

                        $data[] = [
                            'clinic_id' => $clinicId,
                            'company_id' => $companyId,
                            'item_type' => 'procedure',
                            'item_id' => $procedure->id,
                            'special_price' => $priceAfterDiscount,
                        ];
                    }
                    break;

                case 'test':
                    $existingIds = InsurancePrice::where([
                        ['clinic_id', $clinicId],
                        ['company_id', $companyId],
                        ['item_type', 'test']
                    ])->pluck('item_id')->toArray();

                    $labs = ClinicLab::where('clinic_id', $clinicId)->get();

                    foreach ($labs as $lab) {
                        $tests = ClinicTest::where('clinic_id', $clinicId)
                            ->where('clinic_lab_id', $lab->id)
                            ->whereNotIn('id', $existingIds)
                            ->get();

                        foreach ($tests as $test) {
                            $originalPrice = $test->cost;
                            $priceAfterDiscount = $originalPrice - ($originalPrice * $defaultPercentage / 100);

                            $data[] = [
                                'clinic_id' => $clinicId,
                                'company_id' => $companyId,
                                'item_type' => 'test',
                                'item_id' => $test->id,
                                'special_price' => $priceAfterDiscount,
                            ];
                        }
                    }
                    break;

                case 'medicine':
                case 'medical_supplies':
                    $categoryName = $type === 'medicine' ? 'أدوية' : 'مستلزمات طبية';

                    $excludedProductCodes = InsurancePrice::where([
                        ['clinic_id', $clinicId],
                        ['company_id', $companyId],
                        ['item_type', $type],
                    ])->pluck('item_id')->toArray();

                    $stocks = MainStore::where('clinic_id', $clinicId)
                        ->whereHas('category', function ($q) use ($categoryName) {
                            $q->where('category_name', $categoryName);
                        })
                        ->whereNotIn('product_code', $excludedProductCodes)
                        ->orderBy('created_at', 'desc')
                        ->get();

                    $grouped = $stocks->groupBy('product_code');

                    foreach ($grouped as $group) {
                        $latest = $group->first();
                        $originalPrice = $latest->sale_price;
                        $priceAfterDiscount = $originalPrice - ($originalPrice * $defaultPercentage / 100);

                        $data[] = [
                            'clinic_id' => $clinicId,
                            'company_id' => $companyId,
                            'item_type' => $type,
                            'item_id' => $latest->product_code,
                            'special_price' => $priceAfterDiscount,
                        ];
                    }
                    break;
            }

            // تخزين الداتا إن وجدت
            if (!empty($data)) {
                foreach ($data as $row) {
                    InsurancePrice::create($row);
                }
            }

            $allData[$type] = $data;
        }

        return $allData; // ترجعه لو حابب تستخدمه أو ترسله فى الريسبونس
    }
    
}
