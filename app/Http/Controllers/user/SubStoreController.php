<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\SubStore;
use App\Models\StoreItemLog;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubStoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $clinic_id = Auth::user()->clinic_id;
        $subStores = SubStore::with(['clinic:id,clinic_name', 'employee:id,name', 'category:id,category_name'])
            ->where('clinic_id', $clinic_id)
            ->withCount('SubStoreStock')->get();
        $transformed = $subStores->map(function ($subStore) {
            return [
                'id' => $subStore->id,
                'store_name' => $subStore->store_name,
                'clinic_name' => $subStore->clinic->clinic_name,
                'employee_name' => $subStore->employee->name,
                'category_name' => $subStore->category ? $subStore->category->category_name : null,
                'category_id' => $subStore->category ? $subStore->category->id : null,
                'SubStoreStock_count' => count($subStore->SubStoreStock)
            ];
        });

        return response()->json([
            'status' => true,
            'clinic_id' => $clinic_id,
            'data' => $transformed
        ]);
    }


    public function store(Request $request)
    {
        $clinic_id = Auth::user()->clinic_id;
        $employee_id = Auth::user()->employee_id;

        try {
            $validatedData = $request->validate([
                // نحذف 'clinic_id' لأنه مابيترسل من المستخدم
                'store_name' => 'required|string|max:255|unique:sub_stores,store_name',
                'category_id' => 'required|exists:categories,id',
            ]);

            // نضيف clinic_id من المستخدم مباشرة
            $validatedData['clinic_id'] = $clinic_id;
            $validatedData['employee_id'] = $employee_id;

            $subStore = SubStore::create($validatedData);

            return response()->json([
                'status' => true,
                'message' => 'تم إنشاء المخزن الفرعي بنجاح',
                'data' => $subStore
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'حدثت أخطاء في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }
    }


    
    
    //   public function show($id)
    // {
    //     $clinicId = Auth::user()->clinic_id;

    //     $subStore = SubStore::with([
    //         'clinic:id,clinic_name',
    //         'employee:id,name',
    //         'category:id,category_name',
    //         'SubStoreStock.mainStore'
    //     ])
    //         ->withCount('SubStoreStock')
    //         ->where('clinic_id', $clinicId) // ✅ التحقق من العيادة
    //         ->find($id);

    //     if (!$subStore) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'المخزن الفرعي غير موجود'
    //         ], 404);
    //     }

    //     // البيانات العامة
    //     $formatted = [
    //         'id' => $subStore->id,
    //         'store_name' => $subStore->store_name,
    //         'clinic_name' => $subStore->clinic->clinic_name,
    //         'employee_name' => $subStore->employee->name,
    //         'category_name' => $subStore->category ? $subStore->category->category_name : null,
    //         'SubStoreStock_count' => count($subStore->SubStoreStock),
    //     ];

    //     // المنتجات (اسم المنتج من mainStore)
    //     $products = $subStore->SubStoreStock->map(function ($item) {
    //         return [
    //             'product_name'    => $item->mainStore?->product_name ?? 'غير متوفر',
    //             'product_code'    => $item->product_code,
    //             'quantity'        => $item->quantity,
    //             'expiration_date' => $item->expiration_date,
    //         ];
    //     });

    //     // الصادرات
    //     $exports = $subStore->SubStoreStock->map(function ($item) {
    //         return [
    //             'product_name' => $item->mainStore?->product_name ?? 'غير متوفر',
    //             'product_code' => $item->product_code,
    //             'main_quantity' => $item->main_quantity,
    //         ];
    //     });

    //     // جلب الـ issueLogs الخاصة بالمستخدم
    //     $issueLogs = IssueLog::where('clinic_id', $clinicId)
    //         ->where('sub_store_id', $subStore->id)
    //         ->get([
    //             'id',
    //             'transaction_type',
    //             'product_code',
    //             'quantity',
    //             'clinic_id',
    //             'sub_store_id',
    //             'description',
    //         ]);


    //     return response()->json([
    //         'status' => true,
    //         'data' => $formatted,
    //         'items' => $products,
    //         'exports' => $exports,
    //         'issueLogs' => $issueLogs
    //     ]);
    // }

   public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $subStore = SubStore::with([
            'clinic:id,clinic_name',
            'employee:id,name',
            'category:id,category_name',
            'SubStoreStock.mainStore'
        ])
            ->withCount('SubStoreStock')
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$subStore) {
            return response()->json([
                'status' => false,
                'message' => 'المخزن الفرعي غير موجود'
            ], 404);
        }

        $formatted = [
            'id' => $subStore->id,
            'store_name' => $subStore->store_name,
            'clinic_name' => $subStore->clinic->clinic_name,
            'employee_name' => $subStore->employee->name,
            'category_name' => $subStore->category ? $subStore->category->category_name : null,
            'SubStoreStock_count' => count($subStore->SubStoreStock),
        ];

        $products = $subStore->SubStoreStock->map(function ($item) {
            return [
                'product_name'    => $item->mainStore?->product_name ?? 'غير متوفر',
                'product_code'    => $item->product_code,
                'quantity'        => $item->quantity,
                'expiration_date' => $item->expiration_date,
            ];
        });

        $exports = $subStore->SubStoreStock->map(function ($item) {
            return [
                'product_name' => $item->mainStore?->product_name ?? 'غير متوفر',
                'product_code' => $item->product_code,
                'main_quantity' => $item->main_quantity,
            ];
        });

        $StoreItemLog = StoreItemLog::with([
            'employee:id,name',
            'patient:id,patient_name',
        ])
            ->where('clinic_id', $clinicId)
            ->where('sub_store_id', $subStore->id)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'invoice_no' => $log->invoice_no,
                    'item_code' => $log->item_code,
                    'item_name' => $log->item_name,
                    // 'item_type' => $log->item_type,
                    'qty' => $log->qty,
                    'employee_name' => $log->employee->name ?? 'غير معروف',
                    'patient_name' => $log->patient->patient_name ?? 'غير معروف',
                    'created_at' => $log->created_at,
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $formatted,
            'items' => $products,
            'exports' => $exports,
            'StoreItemLog' => $StoreItemLog
        ]);
    }


    public function update(Request $request, $id)
    {
        $clinic_id = Auth::user()->clinic_id;

        $subStore = SubStore::find($id);

        if (!$subStore) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'المخزن غير موجود',
            ], 404));
        }

        // التحقق من أن المخزن ينتمي للعيادة الخاصة بالمستخدم
        if ($subStore->clinic_id != $clinic_id) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بتعديل هذا المخزن',
            ], 403));
        }

        try {
            $validatedData = $request->validate([
                // حذفنا 'clinic_id' لأنها ممنوعة من التعديل
                'employee_id' => 'exists:employees,id',
                'store_name' => 'string|max:255',
                'category_id' => 'exists:categories,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'حدثت أخطاء في التحقق من البيانات',
                'errors' => $e->errors()
            ], 422));
        }

        $subStore->update($validatedData);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث بيانات المخزن الفرعي',
            'data' => $subStore
        ]);
    }


    public function destroy($id)
    {
        $subStore = SubStore::find($id);

        if (!$subStore) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'المخزن غير موجود',
            ], 404));
        }

        $subStore->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف المخزن الفرعي'
        ]);
    }
}
