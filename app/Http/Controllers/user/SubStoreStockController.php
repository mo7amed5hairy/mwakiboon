<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\IssueLog;
use Illuminate\Http\Request;
use App\Models\user\SubStore;
use App\Models\user\MainStore;
use App\Models\user\SubStoreStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class SubStoreStockController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    // public function index()
    // {
    //     $dispensingIssues = SubStoreStock::with([
    //         'clinic:id,clinic_name',        // علاقة بـ Clinic model ترجع id و name
    //         'subStore:id,store_name',      // علاقة بـ SubStore model ترجع id و name
    //         'mainStore:id,product_name', // علاقة بـ MainStore model ترجع id و product_name
    //     ])->get();

    //     $data = $dispensingIssues->map(function ($item) {
    //         return [
    //             'clinic'         => $item->clinic->clinic_name ?? 'غير متوفر',
    //             'sub_store'      => $item->subStore->store_name ?? 'غير متوفر',
    //             'sub_store_id'      => $item->subStore->id ?? 'غير متوفر',
    //             'product_name'     => $item->mainStore->product_name ?? 'غير متوفر',
    //             'product_code'   => $item->product_code,
    //             'quantity'       => $item->quantity,
    //             'selling_price'  => $item->selling_price,
    //             'purchase_price' => $item->purchase_price,
    //             'expiration_date' => $item->expiration_date,
    //             'notes'         => $item->notes,
    //             'created_at'    => $item->created_at->toDateTimeString(),
    //         ];
    //     });

    //     return response()->json([
    //         'status'  => true,
    //         'message' => 'بيانات عمليات الصرف',
    //         'data'    => $data,
    //     ]);
    // }





    // public function index(Request $request)
    // {
    //     $clinicId = Auth::user()->clinic_id;
    //     $date = $request->input('date');

    //     if ($date) {
    //         // تحويل التاريخ لبداية اليوم ونهايته
    //         $startOfDay = Carbon::parse($date)->startOfDay();
    //         $endOfDay = Carbon::parse($date)->endOfDay();

    //         $dispensingIssues = SubStoreStock::with([
    //             'clinic:id,clinic_name',
    //             'subStore:id,store_name',
    //             'mainStore:id,product_name',
    //         ])
    //             ->where('clinic_id', $clinicId) // ✅ تحقق من العيادة
    //             ->whereBetween('created_at', [$startOfDay, $endOfDay])
    //             ->get();
    //     } else {
    //         // الشهر الحالي
    //         $startOfMonth = now()->startOfMonth();
    //         $endOfMonth = now()->endOfMonth();

    //         $dispensingIssues = SubStoreStock::with([
    //             'clinic:id,clinic_name',
    //             'subStore:id,store_name',
    //             'mainStore:id,product_name,quantity',
    //         ])
    //             ->where('clinic_id', $clinicId) // ✅ تحقق من العيادة
    //             ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
    //             ->get();
    //     }

    //     $data = $dispensingIssues->map(function ($item) {
    //         return [
    //             'clinic'           => $item->clinic->clinic_name ?? 'غير متوفر',
    //             'sub_store'        => $item->subStore->store_name ?? 'غير متوفر',
    //             'sub_store_id'     => $item->subStore->id ?? 'غير متوفر',
    //             'product_name'     => $item->mainStore->product_name ?? 'غير متوفر',
    //             'product_code'     => $item->product_code,
    //             'main_quantity'    => $item->main_quantity ?? 'غير متوفر',
    //             'quantity'         => $item->quantity,
    //             'remaining_stock'  => $item->mainStore->quantity,
    //             'selling_price'    => $item->selling_price,
    //             'purchase_price'   => $item->purchase_price,
    //             'expiration_date'  => $item->expiration_date,
    //             'notes'            => $item->notes,
    //             'created_at'       => $item->created_at->toDateTimeString(),
    //         ];
    //     });

    //     return response()->json([
    //         'status'  => true,
    //         'message' => 'بيانات عمليات الصرف',
    //         'data'    => $data,
    //     ]);
    // }


 public function index(Request $request)
{
    $clinicId = Auth::user()->clinic_id;
    $date = $request->input('date');

    if ($date && preg_match('/^\d{4}-\d{2}$/', $date)) {
        // لو التاريخ بصيغة "2025-07"
        $parsedDate = Carbon::createFromFormat('Y-m', $date);
        $start = $parsedDate->startOfMonth();
        $end = $parsedDate->endOfMonth();
    } elseif ($date) {
        // لو بصيغة "2025-07-01"
        $parsedDate = Carbon::parse($date);

        // ✅ لو يوم 1: اعتبره شهر
        if ($parsedDate->day == 1) {
            $start = $parsedDate->copy()->startOfMonth();
            $end = $parsedDate->copy()->endOfMonth();
        } else {
            // يوم عادي: اعتبره يوم واحد فقط
            $start = $parsedDate->startOfDay();
            $end = $parsedDate->endOfDay();
        }
    } else {
        // التاريخ مش متبعتش: الشهر الحالي
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();
    }

    Log::info("Start: " . $start);
    Log::info("End: " . $end);

    $dispensingIssues = SubStoreStock::with([
        'clinic:id,clinic_name',
        'subStore:id,store_name',
        'mainStore:id,product_name,quantity',
    ])
        ->where('clinic_id', $clinicId)
        ->whereBetween(DB::raw('DATE(created_at)'), [$start->toDateString(), $end->toDateString()])
        ->get();

    $data = $dispensingIssues->map(function ($item) {
        return [
            'clinic'           => $item->clinic->clinic_name ?? 'غير متوفر',
            'sub_store'        => $item->subStore->store_name ?? 'غير متوفر',
            'sub_store_id'     => $item->subStore->id ?? 'غير متوفر',
            'product_name'     => $item->mainStore->product_name ?? 'غير متوفر',
            'product_code'     => $item->product_code,
            'main_quantity'    => $item->main_quantity ?? 'غير متوفر',
            'quantity'         => $item->quantity,
            'remaining_stock'  => $item->mainStore->quantity ?? 'غير متوفر',
            'selling_price'    => $item->selling_price,
            'purchase_price'   => $item->purchase_price,
            'expiration_date'  => $item->expiration_date,
            'notes'            => $item->notes,
            'created_at'       => $item->created_at->toDateTimeString(),
        ];
    });

    return response()->json([
        'status'  => true,
        'message' => 'بيانات عمليات الصرف',
        'data'    => $data,
    ]);
}










    /**
     * Store a newly created resource in storage.
     */



    // public function store(Request $request)
    // {
    //     try {
    //         $clinicId = Auth::user()->clinic_id;
    //         if (!$clinicId) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'المستخدم غير مرتبط بعيادة.',
    //             ], 403);
    //         }

    //         // التحقق من صحة البيانات بدون clinic_id
    //         $validated = validator($request->all(), [
    //             'product_code'  => 'required|string',
    //             'sub_store_id'  => 'required|integer|exists:sub_stores,id',
    //             'main_store_id' => 'required|integer|exists:main_store,id',
    //             'quantity'      => 'required|integer|min:1',
    //             'notes'         => 'nullable|string',
    //         ])->validate();

    //         DB::beginTransaction();

    //         $remainingQuantity = $validated['quantity'];
    //         $productCode = $validated['product_code'];

    //         // جلب المنتجات من المخزن الرئيسي الخاصة بعيادة المستخدم فقط
    //         $mainStoreProducts = MainStore::where('product_code', $productCode)
    //             ->where('clinic_id', $clinicId) // هنا استخدمنا clinic_id من المستخدم
    //             ->where('quantity', '>', 0)
    //             ->whereDate('expiration_date', '>', Carbon::today())
    //             ->orderBy('expiration_date')
    //             ->orderBy('id')
    //             ->get();

    //         if ($mainStoreProducts->isEmpty()) {
    //             throw new HttpResponseException(response()->json([
    //                 'status'  => false,
    //                 'message' => 'لا توجد كمية متاحة لهذا المنتج في المخزن الرئيسي أو المنتج منتهي الصلاحية.'
    //             ], 404));
    //         }

    //         foreach ($mainStoreProducts as $product) {
    //             if ($remainingQuantity <= 0) break;

    //             $deductQty = min($product->quantity, $remainingQuantity);

    //             $product->quantity -= $deductQty;
    //             $product->save();

    //             SubStoreStock::create([
    //                 'clinic_id'       => $clinicId,
    //                 'sub_store_id'    => $validated['sub_store_id'],
    //                 'main_store_id'   => $product->id,
    //                 'product_code'    => $product->product_code,
    //                 'quantity'        => $deductQty,
    //                 'main_quantity'  => $deductQty,
    //                 'selling_price'   => $product->sale_price,
    //                 'purchase_price'  => $product->purchase_price,
    //                 'expiration_date' => $product->expiration_date,
    //                 'notes'           => $validated['notes'] ?? null,
    //             ]);

    //             $subStore = SubStore::find($validated['sub_store_id']);
    //             $subStoreName = $subStore ? $subStore->store_name : 'غير معروف';

    //             IssueLog::create([
    //                 'transaction_id'    => $product->id,
    //                 'transaction_type'  => 'صرف من المخزن الرئيسي للمخزن الفرعي',
    //                 'product_code'      => $product->product_code,
    //                 'quantity'          => $deductQty,
    //                 'description'       => "صرف كمية $deductQty من المنتج (كود: {$product->product_code}) من المخزن الرئيسي (Clinic ID: $clinicId) إلى المخزن الفرعي ($subStoreName)",
    //                 'logged_at'         => now(),
    //             ]);

    //             $remainingQuantity -= $deductQty;
    //         }

    //         if ($remainingQuantity > 0) {
    //             DB::rollBack();
    //             throw new HttpResponseException(response()->json([
    //                 'status'  => false,
    //                 'message' => 'الكمية المطلوبة غير متوفرة حاليًا في المخزن.'
    //             ], 400));
    //         }

    //         DB::commit();

    //         return response()->json([
    //             'status'  => true,
    //             'message' => 'تم صرف المنتج بنجاح.'
    //         ]);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status'  => false,
    //             'message' => 'خطأ في التحقق من البيانات',
    //             'errors'  => $e->errors()
    //         ], 422));
    //     } catch (HttpResponseException $e) {
    //         throw $e;
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         throw new HttpResponseException(response()->json([
    //             'status'  => false,
    //             'message' => 'حدث خطأ أثناء الصرف.',
    //             'error'   => $e->getMessage()
    //         ], 500));
    //     }
    // }
    
    
    
      public function store(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id;
            if (!$clinicId) {
                return response()->json([
                    'status' => false,
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                ], 403);
            }

            // التحقق من صحة البيانات بدون clinic_id
            $validated = validator($request->all(), [
                'product_code'  => 'required|string',
                'sub_store_id'  => 'required|integer|exists:sub_stores,id',
                'main_store_id' => 'required|integer|exists:main_store,id',
                'quantity'      => 'required|integer|min:1',
                'notes'         => 'nullable|string',
            ])->validate();

            DB::beginTransaction();

            $remainingQuantity = $validated['quantity'];
            $productCode = $validated['product_code'];

            // جلب المنتجات من المخزن الرئيسي الخاصة بعيادة المستخدم فقط
            $mainStoreProducts = MainStore::where('product_code', $productCode)
                ->where('clinic_id', $clinicId) // هنا استخدمنا clinic_id من المستخدم
                ->where('quantity', '>', 0)
                ->whereDate('expiration_date', '>', Carbon::today())
                ->orderBy('expiration_date')
                ->orderBy('id')
                ->get();

            if ($mainStoreProducts->isEmpty()) {
                throw new HttpResponseException(response()->json([
                    'status'  => false,
                    'message' => 'لا توجد كمية متاحة لهذا المنتج في المخزن الرئيسي أو المنتج منتهي الصلاحية.'
                ], 404));
            }

            foreach ($mainStoreProducts as $product) {
                if ($remainingQuantity <= 0) break;

                $deductQty = min($product->quantity, $remainingQuantity);

                $product->quantity -= $deductQty;
                $product->save();

                SubStoreStock::create([
                    'clinic_id'       => $clinicId,
                    'sub_store_id'    => $validated['sub_store_id'],
                    'main_store_id'   => $product->id,
                    'product_code'    => $product->product_code,
                    'quantity'        => $deductQty,
                    'main_quantity'  => $deductQty,
                    'selling_price'   => $product->sale_price,
                    'purchase_price'  => $product->purchase_price,
                    'expiration_date' => $product->expiration_date,
                    'notes'           => $validated['notes'] ?? null,
                ]);

                $subStore = SubStore::find($validated['sub_store_id']);
                $subStoreName = $subStore ? $subStore->store_name : 'غير معروف';

                IssueLog::create([
                    'transaction_id'    => $product->id,
                    'transaction_type'  => 'صرف من المخزن الرئيسي للمخزن الفرعي',
                    'product_code'      => $product->product_code,
                    'quantity'          => $deductQty,
                    'clinic_id'         => $clinicId, // تمت الإضافة
                    'sub_store_id'      => $validated['sub_store_id'], // تمت الإضافة
                    'description'       => "صرف كمية $deductQty من المنتج (كود: {$product->product_code}) من المخزن الرئيسي (Clinic ID: $clinicId) إلى المخزن الفرعي ($subStoreName)",
                    'logged_at'         => now(),
                ]);


                $remainingQuantity -= $deductQty;
            }

            if ($remainingQuantity > 0) {
                DB::rollBack();
                throw new HttpResponseException(response()->json([
                    'status'  => false,
                    'message' => 'الكمية المطلوبة غير متوفرة حاليًا في المخزن.'
                ], 400));
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'تم صرف المنتج بنجاح.'
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status'  => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors'  => $e->errors()
            ], 422));
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new HttpResponseException(response()->json([
                'status'  => false,
                'message' => 'حدث خطأ أثناء الصرف.',
                'error'   => $e->getMessage()
            ], 500));
        }
    }



    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $dispensingIssue = SubStoreStock::with([
            'clinic:id,clinic_name',
            'subStore:id,store_name',
            'mainStore:id,product_name',
        ])->find($id);

        // تحقق من وجود السجل وتطابق العيادة
        if (!$dispensingIssue || $dispensingIssue->clinic_id != $clinicId) {
            return response()->json([
                'status' => false,
                'message' => 'عملية الصرف غير موجودة',
                'data' => null,
            ], 404);
        }

        $data = [
            'clinic'          => $dispensingIssue->clinic->clinic_name ?? 'غير متوفر',
            'sub_store'       => $dispensingIssue->subStore->store_name ?? 'غير متوفر',
            'product_name'    => $dispensingIssue->mainStore->product_name ?? 'غير متوفر',
            'product_code'    => $dispensingIssue->product_code,
            'quantity'        => $dispensingIssue->quantity,
            'selling_price'   => $dispensingIssue->selling_price,
            'purchase_price'  => $dispensingIssue->purchase_price,
            'expiration_date' => $dispensingIssue->expiration_date,
            'notes'           => $dispensingIssue->notes,
            'created_at'      => $dispensingIssue->created_at->toDateTimeString(),
        ];

        return response()->json([
            'status'  => true,
            'message' => 'بيانات عملية الصرف',
            'data'    => $data,
        ]);
    }


    /**
     * Update the specified resource in storage.
     */




    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'main_store_id'   => 'required|integer|exists:main_store,id',
            'quantity' => 'required|integer|min:1',
            'notes'           => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status'  => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors'  => $validator->errors(),
            ], 422));
        }

        DB::beginTransaction();

        try {
            $validated = $validator->validated();

            $dispense = SubStoreStock::where('main_store_id', $validated['main_store_id'])
                ->whereNull('deleted_at')
                ->first();

            if (!$dispense) {
                throw new HttpResponseException(response()->json([
                    'status'  => false,
                    'message' => 'سجل الصرف غير موجود أو محذوف.',
                ], 404));
            }

            $mainStore = MainStore::find($validated['main_store_id']);

            $returnQuantity = $validated['quantity'];

            if ($returnQuantity > $dispense->quantity) {
                throw new HttpResponseException(response()->json([
                    'status'  => false,
                    'message' => 'كمية المرتجع أكبر من الكمية المصروفة المتاحة.',
                ], 422));
            }

            $dispense->quantity -= $returnQuantity;
            $mainStore->quantity += $returnQuantity;

            if ($dispense->quantity <= 0) {
                $dispense->quantity = 0;
                $dispense->deleted_at = Carbon::now();
            }

            if (isset($validated['notes'])) {
                $dispense->notes = $validated['notes'];
            }

            $dispense->save();
            $mainStore->save();

            // إضافة تسجيل الحركة بعد تحديث المرتجع
            IssueLog::create([
                'transaction_id'    => $dispense->id,  // سجل الصرف المُعدل
                'transaction_type'  => 'مرتجع من مخزن فرعي إلى المخزن الرئيسي',
                'product_code'      => $mainStore->product_code,
                'quantity'          => $returnQuantity,
                'description' => "تم إرجاع كمية $returnQuantity من المنتج (كود: {$mainStore->product_code}) إلى المخزن الرئيسي (Main Store ID: {$mainStore->id}) من المخزن الفرعي (" . ($dispense->subStore->store_name ?? 'غير معروف') . ") بعد تعديل سجل الصرف.",
                'logged_at'         => now(),
            ]);

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'تم عمل المرتجع بنجاح.',
                'data'    => $dispense,
            ]);
        } catch (HttpResponseException $e) {
            DB::rollBack();
            throw $e;  // إعادة رمي الاستثناء ليتم التعامل معه من Laravel تلقائياً
        } catch (\Exception $e) {
            DB::rollBack();

            throw new HttpResponseException(response()->json([
                'status'  => false,
                'message' => 'حدث خطأ أثناء عملية المرتجع.',
                'error'   => $e->getMessage(),
            ], 500));
        }
    }






    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
