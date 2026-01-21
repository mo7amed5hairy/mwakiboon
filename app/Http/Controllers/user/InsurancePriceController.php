<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use App\Models\user\InsurancePrice;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class InsurancePriceController extends Controller
{
    // public function index(Request $request)
    // {
    //     $request->validate([
    //         'company_id' => 'required|exists:insurance_companies,id',
    //     ]);

    //     $clinicId = Auth::user()->clinic_id;
    //     $companyId = $request->company_id;

    //     $prices = InsurancePrice::with(['clinic', 'company'])
    //         ->where('clinic_id', $clinicId)
    //         ->where('company_id', $companyId)
    //         ->get();

    //     $data = $prices->map(function ($price) {
    //         $itemName = null;

    //         switch ($price->item_type) {
    //             case 'procedure':
    //                 $item = \App\Models\user\ClinicProcedure::find($price->item_id);
    //                 $itemName = optional($item)->procedure_name;
    //                 break;

    //             case 'test':
    //                 $item = \App\Models\user\ClinicTest::find($price->item_id);
    //                 $itemName = optional($item)->test_name;
    //                 break;

    //             case 'medicine':
    //             case 'medical_supplies':
    //                 $item = \App\Models\user\MainStore::where('product_code', $price->item_id)
    //                     ->where('clinic_id', $price->clinic_id)
    //                     ->first();
    //                 $itemName = optional($item)->product_name;
    //                 break;
    //         }

    //         return [
    //             'id' => $price->id,
    //             // 'clinic_name' => $price->clinic->name ?? null,
    //             // 'company_name' => $price->company->name ?? null,
    //             'item_type' => $price->item_type,
    //             'item_id' => $price->item_id,
    //             'item_name' => $itemName,
    //             'special_price' => $price->special_price,
    //         ];
    //     });

    //     return response()->json([
    //         'status' => true,
    //         'data' => $data,
    //     ]);
    // }


    public function index(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:insurance_companies,id',
        ]);

        $clinicId = Auth::user()->clinic_id;
        $companyId = $request->company_id;

        $prices = InsurancePrice::where('clinic_id', $clinicId)
            ->where('company_id', $companyId)
            ->get();

        $data = $prices->map(function ($price) {
            $itemName = null;
            $itemSpecialType = null;
            $itemType = $price->item_type;

            switch ($price->item_type) {
                case 'procedure':
                    $item = ClinicProcedure::with('clinicSpecialization')->find($price->item_id);
                    $itemName = optional($item)->procedure_name;
                    $itemType = 'procedure';
                    $itemSpecialType = 'procedure';
                    break;

                case 'test':
                    $item = ClinicTest::with('clinicLab')->find($price->item_id);
                    $itemName = optional($item)->test_name;
                    $itemType =  'test';
                    $itemSpecialType = optional(optional($item)->clinicSpecialization)->clinic_specilization_name ?? 'procedure';
                    break;


                case 'medicine':
                case 'medical_supplies':
                    $item = MainStore::where('product_code', $price->item_id)
                        ->where('clinic_id', $price->clinic_id)
                        ->first();
                    $itemName = optional($item)->product_name;
                    // itemType remains as it is (medicine / medical_supplies)
                    break;
            }

            return [
                'id' => $price->id,
                'item_type' => $itemType,
                'item_id' => $price->item_id,
                'item_name' => $itemName,
                "itemSpecialType" => $itemSpecialType,
                'special_price' => $price->special_price,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }




    public function show($id)
    {
        try {
            $price = InsurancePrice::with(['clinic', 'company'])->findOrFail($id);

            if ($price->clinic_id !== Auth::user()->clinic_id) {
                return response()->json([
                    'status' => false,
                    'message' => 'السعر المطلوب غير موجود.'
                ], 404);
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'id' => $price->id,
                    'clinic_name' => $price->clinic->name ?? null,
                    'company_name' => $price->company->name ?? null,
                    'item_type' => $price->item_type,
                    'item_id' => $price->item_id,
                    'special_price' => $price->special_price,
                ]
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'status' => false,
                'message' => 'السعر المطلوب غير موجود.'
            ], 404);
        }
    }



    public function store(Request $request)
    {
        $validated = Validator::make($request->all(), [
            'company_id'    => 'required|exists:insurance_companies,id',
            'item_type'     => 'required|in:medicine,procedure,test,medical_supplies',
            'item_id'       => 'required',
            'special_price' => 'required|numeric|min:0',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'البيانات غير صحيحة',
                'errors'  => $validated->errors()
            ], 422);
        }

        $data = $validated->validated();

        $data['clinic_id'] = Auth::user()->clinic_id;

        // التحقق من التكرار يدويًا قبل محاولة الحفظ
        $exists = InsurancePrice::where('clinic_id', $data['clinic_id'])
            ->where('company_id', $data['company_id'])
            ->where('item_type', $data['item_type'])
            ->where('item_id', $data['item_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status'  => false,
                'message' => 'هذا السعر مضاف بالفعل لنفس العنصر داخل نفس العيادة والشركة.'
            ], 409); // Conflict
        }

        try {
            $price = InsurancePrice::create($data);

            return response()->json([
                'status' => true,
                'message' => 'تم إضافة السعر بنجاح.',
                'data' => $price
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1062) {
                return response()->json([
                    'status'  => false,
                    'message' => 'هذا السعر مضاف بالفعل (من قاعدة البيانات).'
                ], 409);
            }

            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ في السيرفر',
                'error'   => $e->getMessage()
            ], 500);
        }
    }




    public function update(Request $request, $id)
    {
        try {
            // نضيف clinic_id من المستخدم الحالي تلقائيًا
            $data = $request->all();
            $data['clinic_id'] = Auth::user()->clinic_id;

            $validated = validator($data, [
                'clinic_id' => 'required|exists:clinics,id',
                'company_id' => 'required|exists:insurance_companies,id',
                'item_type' => 'required|in:medicine,procedure,test',
                'item_id' => 'required|integer',
                'special_price' => 'required|numeric|min:0',
            ]);

            if ($validated->fails()) {
                throw new ValidationException($validated);
            }

            $price = InsurancePrice::findOrFail($id);

            // تحقق من التكرار مستخدمين clinic_id من المستخدم
            $exists = InsurancePrice::where('id', '!=', $id)
                ->where('clinic_id', $data['clinic_id'])
                ->where('company_id', $data['company_id'])
                ->where('item_type', $data['item_type'])
                ->where('item_id', $data['item_id'])
                ->first();

            if ($exists) {
                return response()->json([
                    'status' => false,
                    'message' => 'يوجد سعر آخر بنفس البيانات بالفعل.'
                ], 409);
            }

            $price->update($validated->validated());

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث السعر بنجاح',
                'data' => $price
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
        // تحقق من صحة $id ووجوده في قاعدة البيانات بدون حذف مؤقت
        $validator = validator(['id' => $id], [
            'id' => [
                'required',
                'integer',
                // شرط exists يتأكد إن السجل موجود ومش محذوف Soft Delete
                \Illuminate\Validation\Rule::exists('insurance_prices', 'id')->whereNull('deleted_at'),
            ],
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422));
        }

        // لو الفاليديشن نجح، نحذف السجل
        $price = InsurancePrice::findOrFail($id);
        $price->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف السعر بنجاح'
        ]);
    }
}
