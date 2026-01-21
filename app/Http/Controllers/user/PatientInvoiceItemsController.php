<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\PatientInvoice;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientInvoiceItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class PatientInvoiceItemsController extends Controller
{
    // حذف عناصر من الفاتورة

    public function removeItemsFromInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'invoice_no' => 'required|string|exists:patient_invoices,invoice_no',
            'item_ids' => 'required|array|min:1',
            'item_ids.*' => 'required|integer|exists:patient_invoice_items,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل التحقق من البيانات',
                'errors' => $validator->errors(),
            ], 422));
        }

        $clinicId = Auth::user()->clinic_id;

        $invoice = PatientInvoice::where('invoice_no', $request->invoice_no)
            ->where('clinic_id', $clinicId)
            ->first();

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'الفاتورة غير موجودة'
            ], 404);
        }

        PatientInvoiceItem::where('patient_invoice_id', $invoice->id)
            ->whereIn('id', $request->item_ids)
            ->delete();

        $items = PatientInvoiceItem::where('patient_invoice_id', $invoice->id)->get();

        $total_before_discount = $items->sum(fn($item) => $item->price * $item->qty);
        $discount = $invoice->discount ?? 0;
        $after_discount = $total_before_discount - $discount;
        $tax = $after_discount * 0.1;
        $total_with_tax = $after_discount + $tax;

        $paid = $invoice->paid_amount;

        // تأكد إن المدفوع لا يتجاوز الإجمالي الجديد
        if ($paid > $total_with_tax) {
            $paid = $total_with_tax;
        }

        $remaining = $total_with_tax - $paid;
        $payment_status = $remaining <= 0 ? 'paid' : 'unpaid';

        $invoice->update([
            'total_price' => $total_with_tax,
            'after_discount' => $after_discount,
            'tax' => $tax,
            'paid_amount' => $paid, // ← التحديث المهم هنا
            'remaining_amount' => $remaining,
            'payment_status' => $payment_status,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم حذف العناصر وتحديث الفاتورة بنجاح',
            'invoice' => [
                'invoice_no' => $invoice->invoice_no,
                'total_price' => $total_with_tax,
                'after_discount' => $after_discount,
                'tax' => $tax,
                'paid_amount' => $paid,
                'remaining_amount' => $remaining,
                'payment_status' => $payment_status,
            ]
        ]);
    }
}
