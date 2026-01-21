<?php

namespace App\Http\Controllers\user;

use App\Models\IssueLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\user\SupplierInvoice;
use Illuminate\Support\Facades\Auth;
use App\Models\user\SupplierInvoicePayment;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class SupplierInvoicePaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */




    // public function index(Request $request)
    // {
    //     $clinicId = Auth::user()->clinic_id;

    //     // جلب المدفوعات الخاصة بعيادة المستخدم فقط
    //     $payments = SupplierInvoicePayment::with([
    //         'clinic:id,clinic_name',
    //         'invoice:id,invoice_no,invoice_total_price,supplier_id,clinic_id',
    //         'invoice.payments',
    //         'supplier:id,supplier_name',
    //     ])
    //         ->where('clinic_id', $clinicId)
    //         ->where('supplier_id', $request->supplier_id)
    //         ->orderBy('created_at', 'asc')
    //         ->get();

    //     // حساب المدفوعات حسب الفاتورة بشكل مجمع
    //     $paymentsByInvoice = $payments->groupBy('invoice_id');

    //     $data = collect();

    //     foreach ($paymentsByInvoice as $invoicePayments) {
    //         $totalPaidSoFar = 0;

    //         foreach ($invoicePayments as $payment) {
    //             $invoice = $payment->invoice;

    //             $totalPaidSoFar += $payment->paid_amount;
    //             $remaining = $invoice ? ($invoice->invoice_total_price - $totalPaidSoFar) : null;

    //             $data->push([
    //                 'id' => $payment->id,
    //                 'clinic_name' => optional($payment->clinic)->clinic_name ?? 'غير متوفر',
    //                 'invoice_no' => $invoice->invoice_no ?? 'غير متوفر',
    //                 'supplier_name' => optional($payment->supplier)->supplier_name ?? 'غير متوفر',
    //                 'payment_method' => $payment->payment_method,
    //                 'Check_no' => $payment->Check_no,
    //                 'paid_amount' => $payment->paid_amount,
    //                 'remaining_amount' => $remaining,
    //                 'payment_status' => $payment->payment_status,
    //                 'recipient_name' => $payment->recipient_name,
    //                 'created_at' => $payment->created_at->toDateTimeString(),
    //             ]);
    //         }
    //     }

    //     // الفواتير الخاصة بالعيادة فقط
    //     $invoices = SupplierInvoice::with('payments')
    //         ->where('clinic_id', $clinicId)
    //         ->get();

    //     $invoiceSelect = $invoices->filter(function ($invoice) {
    //         $totalPaid = $invoice->payments->sum('paid_amount');
    //         return $invoice->invoice_total_price > $totalPaid;
    //     })->map(function ($invoice) {
    //         $totalPaid = $invoice->payments->sum('paid_amount');
    //         $remaining = $invoice->invoice_total_price - $totalPaid;

    //         return [
    //             'id' => $invoice->id,
    //             'name' => 'رقم الفاتورة ' . $invoice->invoice_no . ' ومتبقى ' . number_format($remaining, 2),
    //         ];
    //     })->values();

    //     return response()->json([
    //         'status' => true,
    //         'data' => $data->sortByDesc('created_at')->values(),
    //         'invoice_select' => $invoiceSelect,
    //     ]);
    // }


//     public function index(Request $request)
// {
//     $clinicId = Auth::user()->clinic_id;

//     // جلب الفواتير الخاصة بالمورد المطلوب والعيادة
//     $invoices = SupplierInvoice::with(['payments', 'supplier'])
//         ->where('clinic_id', $clinicId)
//         ->when($request->filled('supplier_id'), function ($query) use ($request) {
//             return $query->where('supplier_id', (int) $request->supplier_id);
//         })
//         ->get();


//     $data = collect();

// foreach ($invoices as $invoice) {
//     $totalPaid = $invoice->payments
//         ->filter(fn($p) => $p !== null) // فلترة null
//         ->sum('paid_amount');

//     $remaining = $invoice->invoice_total_price - $totalPaid;

//     // هات آخر دفعة (لو موجودة) بعد الفلترة
//     $lastPayment = $invoice->payments
//         ->filter(fn($p) => $p !== null)
//         ->sortByDesc('created_at')
//         ->first();

//     $data->push([
//         'invoice_id' => $invoice->id,
//         'clinic_name' => optional($invoice->clinic)->clinic_name ?? 'غير متوفر',
//         'invoice_no' => $invoice->invoice_no,
//         'supplier_name' => optional($invoice->supplier)->supplier_name ?? 'غير متوفر',
//         'paid_amount' => number_format($totalPaid, 2),
//         'remaining_amount' => $remaining,
//         'payment_method' => $lastPayment->payment_method ?? null,
//         'Check_no' => $lastPayment->Check_no ?? null,
//         'payment_status' => $remaining == 0 ? 'totaly_paid' : 'partially_paid',
//         'recipient_name' => $lastPayment->recipient_name ?? null,
//         'created_at' => optional($lastPayment)->created_at
//             ? $lastPayment->created_at->toDateTimeString()
//             : $invoice->created_at->toDateTimeString(),
//     ]);
// }


//     // الفواتير القابلة للاختيار (مازال فيها رصيد متبقي)
//     $invoiceSelect = $invoices->filter(function ($invoice) {
//         $totalPaid = $invoice->payments->sum('paid_amount');
//         return $invoice->invoice_total_price > $totalPaid;
//     })->map(function ($invoice) {
//         $totalPaid = $invoice->payments->sum('paid_amount');
//         $remaining = $invoice->invoice_total_price - $totalPaid;

//         return [
//             'id' => $invoice->id,
//             'name' => 'رقم الفاتورة ' . $invoice->invoice_no . ' ومتبقى ' . number_format($remaining, 2),
//         ];
//     })->values();

//     return response()->json([
//         'status' => true,
//         'data' => $data->sortByDesc('created_at')->values(),
//         'invoice_select' => $invoiceSelect,
//     ]);
// }





public function index(Request $request)
{
    $clinicId = Auth::user()->clinic_id;

    logger()->info('🔍 supplier_id from request: ', [$request->supplier_id]);
    logger()->info('🏥 clinic_id from user: ' . $clinicId);

    DB::enableQueryLog();

    // كويري الفواتير
    $query = SupplierInvoice::with(['payments', 'supplier'])
        ->where('clinic_id', $clinicId);

    if ($request->has('supplier_id') && $request->supplier_id !== null && $request->supplier_id !== '') {
        $query->where('supplier_id', (int) $request->supplier_id);
        logger()->info('✅ supplier_id condition applied', [$request->supplier_id]);
    } else {
        logger()->warning('⚠️ supplier_id not applied, value is empty or null', [$request->supplier_id]);
    }

    $invoices = $query->get();

    logger()->info('🧾 Executed SQL Queries: ', DB::getQueryLog());
    logger()->info('📦 Supplier IDs in invoices: ', $invoices->pluck('supplier_id')->all());

    $data = collect();

    foreach ($invoices as $invoice) {
        $totalPaid = $invoice->payments
            ->filter(fn($p) => $p !== null)
            ->sum('paid_amount');

        $remaining = $invoice->invoice_total_price - $totalPaid;

        $lastPayment = $invoice->payments
            ->filter(fn($p) => $p !== null)
            ->sortByDesc('created_at')
            ->first();

        $data->push([
            'invoice_id' => $invoice->id,
            'clinic_name' => optional($invoice->clinic)->clinic_name ?? 'غير متوفر',
            'invoice_no' => $invoice->invoice_no,
            'supplier_name' => optional($invoice->supplier)->supplier_name ?? 'غير متوفر',
            'paid_amount' => number_format($totalPaid, 2),
            'remaining_amount' => $remaining,
            'payment_method' => $lastPayment->payment_method ?? null,
            'Check_no' => $lastPayment->Check_no ?? null,
            'payment_status' => $remaining == 0 ? 'totaly_paid' : 'partially_paid',
            'recipient_name' => $lastPayment->recipient_name ?? null,
            'created_at' => optional($lastPayment)->created_at
                ? $lastPayment->created_at->toDateTimeString()
                : $invoice->created_at->toDateTimeString(),
        ]);
    }

    $invoiceSelect = $invoices->filter(function ($invoice) {
        $totalPaid = $invoice->payments->sum('paid_amount');
        return $invoice->invoice_total_price > $totalPaid;
    })->map(function ($invoice) {
        $totalPaid = $invoice->payments->sum('paid_amount');
        $remaining = $invoice->invoice_total_price - $totalPaid;

        return [
            'id' => $invoice->id,
            'name' => 'رقم الفاتورة ' . $invoice->invoice_no . ' ومتبقى ' . number_format($remaining, 2),
        ];
    })->values();

    return response()->json([
        'status' => true,
        'data' => $data->sortByDesc('created_at')->values(),
        'invoice_select' => $invoiceSelect,
    ]);
}








    /**
     * Store a newly created resource in storage.
     */

    public function store(Request $request)
    {
        try {
            // حذف التحقق من clinic_id لأنها ستُستخلص من المستخدم الحالي
            $data = $request->validate([
                'supplier_id' => 'required|exists:suppliers,id',
                'invoice_id' => 'required|exists:supplier_invoices,id',
                'payment_method' => 'required|in:Check,Cash',
                'paid_amount' => 'required|numeric|min:0.01',
                'recipient_name' => 'required|string|max:255',

                // شرط للتحقق من check_no بناءً على payment_method
                'Check_no' => 'nullable|string|required_if:payment_method,Check',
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
            $invoice = SupplierInvoice::findOrFail($data['invoice_id']);

            // استخلاص clinic_id من المستخدم الحالي
            $clinicId = Auth::user()->clinic_id;

            $totalPaid = SupplierInvoicePayment::where('invoice_id', $data['invoice_id'])->sum('paid_amount');
            $remainingAmount = $invoice->invoice_total_price - $totalPaid;

            if ($remainingAmount <= 0) {
                return response()->json([
                    'message' => 'تم تسديد الفاتورة بالكامل ولا يمكن سدادها مرة أخرى',
                    'status' => false,
                ], 400);
            }

            if ($data['paid_amount'] > $remainingAmount) {
                return response()->json([
                    'message' => 'المبلغ المدفوع أكبر من المبلغ المتبقي للفاتورة',
                    'status' => false,
                ], 400);
            }

            $newRemaining = $remainingAmount - $data['paid_amount'];
            $paymentStatus = $newRemaining == 0 ? 'totaly_paid' : 'partially_paid';

            // لو الدفع كاش نخلي check_no = null لو مش موجود
            $checkNo = $data['payment_method'] === 'Check' ? $data['Check_no'] : null;

            $payment = SupplierInvoicePayment::create([
                'clinic_id' => $clinicId,  // هنا استخدمنا clinic_id من المستخدم الحالي
                'supplier_id' => $data['supplier_id'],
                'invoice_id' => $data['invoice_id'],
                'payment_method' => $data['payment_method'],
                'paid_amount' => $data['paid_amount'],
                'remaining_amount' => $newRemaining,
                'payment_status' => $paymentStatus,
                'recipient_name' => $data['recipient_name'],
                'Check_no' => $checkNo,
            ]);

            IssueLog::create([
                'transaction_id'   => $payment->id,
                'transaction_type' => 'دفع مورد',
                'product_code'     => null,
                'quantity'         => $data['paid_amount'],
                'description'      => "تم دفع مبلغ {$data['paid_amount']} جنيه من فاتورة رقم {$invoice->invoice_no}",
            ]);

            DB::commit();

            return response()->json([
                'message' => 'تم تسجيل التسديد بنجاح',
                'status' => true,
                'payment' => $payment,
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









    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'invoice_id' => 'required|exists:supplier_invoices,id',
                'payment_method' => 'required|in:Check,Cash',
                'check_no' => 'nullable|string|max:255',
                'paid_amount' => 'required|numeric|min:0.01',
                'recipient_name' => 'required|string|max:255',
            ]);

            // لو طريقة الدفع Check، خلي check_no مطلوب
            if ($data['payment_method'] === 'Check' && empty($data['check_no'])) {
                throw new HttpResponseException(response()->json([
                    'message' => 'رقم الشيك مطلوب عند اختيار طريقة الدفع شيك',
                    'status' => false,
                ], 422));
            }
            if ($data['payment_method'] === 'Cash') {
                $data['check_no'] = null; // نعطي null لو الدفع كاش
            }
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        DB::beginTransaction();

        try {
            $payment = SupplierInvoicePayment::findOrFail($id);
            $invoice = SupplierInvoice::findOrFail($data['invoice_id']);

            // استخلاص clinic_id من المستخدم الحالي
            $clinicId = Auth::user()->clinic_id;

            // حساب المبلغ المدفوع حاليا عدا الدفع اللي عايزين نحدثه
            $totalPaidExcludingCurrent = SupplierInvoicePayment::where('invoice_id', $invoice->id)
                ->where('id', '!=', $payment->id)
                ->sum('paid_amount');

            $newTotalPaid = $totalPaidExcludingCurrent + $data['paid_amount'];
            $remainingAmount = $invoice->invoice_total_price - $newTotalPaid;

            if ($remainingAmount < 0) {
                throw new HttpResponseException(response()->json([
                    'message' => 'المبلغ المدفوع يتجاوز إجمالي الفاتورة',
                    'status' => false,
                ], 422));
            }

            // تحديث بيانات الدفع مع استخدام clinic_id من المستخدم الحالي
            $payment->update([
                'clinic_id' => $clinicId,
                'invoice_id' => $data['invoice_id'],
                'payment_method' => $data['payment_method'],
                'check_no' => $data['check_no'],
                'paid_amount' => $data['paid_amount'],
                'remaining_amount' => $remainingAmount,
                'payment_status' => $remainingAmount == 0 ? 'totaly_paid' : 'partially_paid',
                'recipient_name' => $data['recipient_name'],
            ]);

            DB::commit();

            return response()->json([
                'message' => 'تم تحديث بيانات الدفع بنجاح',
                'status' => true,
                'payment' => $payment,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'حدث خطأ أثناء تحديث البيانات',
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
        $clinicId = Auth::user()->clinic_id;

        $payment = SupplierInvoicePayment::with([
            'clinic:id,clinic_name',
            'invoice:id,invoice_no,invoice_total_price,clinic_id',
            'invoice.payments',
            'supplier:id,supplier_name'
        ])->find($id);

        if (!$payment || $payment->clinic_id != $clinicId) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'العنصر غير موجود',
            ], 404));
        }

        // حساب المبلغ المتبقي بعد هذه الدفعة
        $invoice = $payment->invoice;
        $allPayments = $invoice?->payments ?? collect();

        // ترتيب الدفعات حسب الوقت
        $sortedPayments = $allPayments->sortBy('created_at');

        $totalPaidSoFar = 0;
        foreach ($sortedPayments as $p) {
            $totalPaidSoFar += $p->paid_amount;

            // لما نوصل للدفعه الحالية نوقف
            if ($p->id == $payment->id) {
                break;
            }
        }

        $remaining = $invoice ? ($invoice->invoice_total_price - $totalPaidSoFar) : null;

        $data = [
            'id' => $payment->id,
            'clinic_name' => optional($payment->clinic)->clinic_name,
            'invoice_no' => optional($invoice)->invoice_no,
            'supplier_name' => optional($payment->supplier)->supplier_name,
            'payment_method' => $payment->payment_method,
            'Check_no' => $payment->Check_no,
            'paid_amount' => $payment->paid_amount,
            'remaining_amount' => $remaining,
            'payment_status' => $payment->payment_status,
            'recipient_name' => $payment->recipient_name,
            'created_at' => $payment->created_at->toDateTimeString(),
        ];

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    }



    /**
     * Update the specified resource in storage.
     */


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $payment = SupplierInvoicePayment::find($id);

        if (!$payment) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'عملية الدفع غير موجودة',
            ], 404));
        }

        $payment->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف عملية الدفع بنجاح',
        ]);
    }
}
