<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\IssueLog;
use Illuminate\Http\Request;
use App\Models\user\MainStore;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\user\SupplierInvoice;
use Illuminate\Support\Facades\Auth;
use App\Models\user\SupplierInvoiceItem;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class SupplierInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */


    public function index(Request $request)
    {
        // التحقق من وجود supplier_id إجباريًا وبأنه رقم صحيح
        $validated = $request->validate([
            'supllier_id' => 'required|exists:suppliers,id',
            'from_date'   => 'nullable|date',
            'to_date'     => 'nullable|date|after_or_equal:from_date',
        ], [
            'supllier_id.required' => 'رقم المورد مطلوب',
            'supllier_id.exists'   => 'المورد غير موجود',
            'from_date.date'       => 'تاريخ البداية غير صالح',
            'to_date.date'         => 'تاريخ النهاية غير صالح',
            'to_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية',
        ]);

        $supplierId = $validated['supllier_id'];

        // معالجة التواريخ
        try {
            $start = isset($validated['from_date'])
                ? Carbon::parse($validated['from_date'])->startOfDay()
                : now()->startOfMonth();

            $end = isset($validated['to_date'])
                ? Carbon::parse($validated['to_date'])->endOfDay()
                : now()->endOfMonth();
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'from_date' => ['التاريخ غير صالح'],
                'to_date' => ['التاريخ غير صالح'],
            ]);
        }

        // جلب الفواتير
        $invoices = SupplierInvoice::with([
            'clinic:id,clinic_name',
            'supplier:id,supplier_name',
            'supplier_invoice_items.category:id,category_name',
        ])
            ->where('supplier_id', $supplierId)
            ->where('clinic_id', Auth::user()->clinic_id) // ✅ التحقق من العيادة للمستخدم الحالي
            ->whereBetween('created_at', [$start, $end])
            ->get();

        if ($invoices->isEmpty()) {
            return response()->json([
                'message' => 'لا يوجد فواتير في هذه الفترة',
                'status' => false,
                'data' => [],
            ], 200);
        }

        // تجهيز البيانات
        $data = $invoices->map(function ($invoice) {
            return [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'clinic_name' => $invoice->clinic->clinic_name ?? 'غير متوفر',
                'supplier_name' => $invoice->supplier->supplier_name ?? 'غير متوفر',
                'invoice_total_price' => $invoice->invoice_total_price,
                'items' => $invoice->supplier_invoice_items->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'product_name' => $item->product_name,
                        'product_code' => $item->product_code,
                        'quantity' => $item->quantity,
                        'purchase_price' => $item->purchase_price,
                        'sale_price' => $item->sale_price,
                        'total_purchase_price' => $item->total_purchase_price,
                        'min_stock' => $item->min_stock,
                        'expiration_date' => $item->expiration_date,
                        'category_name' => $item->category->category_name ?? 'غير متوفر',
                        'product_status' => $item->product_status,
                    ];
                }),
                'created_at' => $invoice->created_at->toDateTimeString(),
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }




    /**
     * Store a newly created resource in storage.
     */


    public function store(Request $request)
    {

        $clinic_id = Auth::user()->clinic_id;

        try {
            $data = $request->validate([
                'invoice_no' => 'required|unique:supplier_invoices,invoice_no',
                // 'clinic_id' => 'required|exists:clinics,id',
                'supplier_id' => 'required|exists:suppliers,id',
                'products' => 'required|array|min:1',

                'products.*.category_id' => 'required|exists:categories,id',
                'products.*.product_status' => 'required|in:Previously_Available,New_Product',
                'products.*.product_name' => 'required|string|max:255',
                'products.*.product_code' => 'nullable|string|max:255|unique:main_store,product_code',
                'products.*.quantity' => 'required|integer|min:1',
                'products.*.purchase_price' => 'nullable|numeric',
                'products.*.sale_price' => 'nullable|numeric',
                'products.*.total_purchase_price' => 'nullable|numeric',
                'products.*.min_stock' => 'nullable|integer',
                'products.*.expiration_date' => 'required|date',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        DB::beginTransaction();

        try {

            // حساب الاجمالي قبل إنشاء الفاتورة
            $totalInvoicePrice = 0;
            foreach ($data['products'] as $product) {
                // لو القيمة موجودة اضفها للإجمالي، لو مش موجودة اعتبرها صفر
                $totalInvoicePrice += $product['total_purchase_price'] ?? 0;
            }

            // إنشاء الفاتورة
            $invoice = SupplierInvoice::create([
                'invoice_no' => $data['invoice_no'],
                'clinic_id'  => $clinic_id,
                'supplier_id'  => $data['supplier_id'],
                'invoice_total_price'  => $totalInvoicePrice,
            ]);

            foreach ($data['products'] as $product) {

                // توليد أو استرجاع الكود
                if ($product['product_status'] === 'Previously_Available') {
                    $existing = MainStore::where('category_id', $product['category_id'])
                        ->where('product_name', $product['product_name'])
                        ->first();

                    if ($existing) {
                        $product['product_code'] = $existing->product_code;
                    } else {
                        $product['product_code'] = 'AUTO-' . strtoupper(uniqid());
                    }
                } elseif ($product['product_status'] === 'New_Product') {
                    if (empty($product['product_code'])) {
                        $product['product_code'] = 'AUTO-' . strtoupper(uniqid());
                    }
                }

                // حفظ بيانات المنتج في جدول عناصر الفاتورة
                SupplierInvoiceItem::create([
                    'supplier_invoice_id' => $invoice->id,
                    'category_id'         => $product['category_id'],
                    'product_name'        => $product['product_name'],
                    'product_code'        => $product['product_code'],
                    'quantity'            => $product['quantity'],
                    'purchase_price'      => $product['purchase_price'],
                    'sale_price'          => $product['sale_price'],
                    'total_purchase_price' => $product['total_purchase_price'],
                    'min_stock'           => $product['min_stock'],
                    'expiration_date'     => $product['expiration_date'],
                ]);


                // إضافة منتج جديد
                MainStore::create([
                    'clinic_id'     => $clinic_id,
                    'category_id'     => $product['category_id'],
                    'product_name'    => $product['product_name'],
                    'product_code'    => $product['product_code'],
                    'quantity'        => $product['quantity'],
                    'main_quantity'   => $product['quantity'],
                    'purchase_price'  => $product['purchase_price'],
                    'sale_price'      => $product['sale_price'],
                    'min_stock'       => $product['min_stock'],
                    'expiration_date' => $product['expiration_date'],
                    'total_purchase_price' => $product['total_purchase_price'],

                ]);

                // تسجيل الحركة في اللوج
                IssueLog::create([
                    'transaction_id'   => $invoice->id,
                    'transaction_type' => 'إضافة إلى المخزن الرئيسي من المورد',
                    'product_code'     => $product['product_code'],
                    'quantity'         => $product['quantity'],
                    'description'      => "إضافة منتج جديد/تحديث من فاتورة رقم {$invoice->invoice_no}",
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'تم حفظ الفاتورة والمنتجات بنجاح',
                'status' => true,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'حدث خطأ أثناء حفظ البيانات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }





    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $invoice = SupplierInvoice::with([
            'clinic:id,clinic_name',
            'supplier_invoice_items',
            'supplier:id,supplier_name' // تم تصحيح الاسم من suppliers إلى supplier
        ])->find($id);

        // التحقق من وجود الفاتورة
        if (!$invoice) {
            throw new HttpResponseException(response()->json([
                'message' => 'الفاتورة غير موجودة',
                'status' => false,
            ], 404));
        }

        // ✅ التحقق من العيادة
        if ($invoice->clinic_id !== Auth::user()->clinic_id) {
            throw new HttpResponseException(response()->json([
                'message' => 'غير مصرح بعرض هذه الفاتورة',
                'status' => false,
            ], 403));
        }

        return response()->json([
            'status' => true,
            'data' => $invoice
        ]);
    }



    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $invoice = SupplierInvoice::find($id);

        if (!$invoice) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'الفاتورة غير موجودة',
            ], 404));
        }

        $invoice->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الفاتورة بنجاح',
        ]);
    }
}
