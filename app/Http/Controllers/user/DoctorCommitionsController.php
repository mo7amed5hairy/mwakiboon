<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Http\Controllers\Controller;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientInvoiceItem;

class DoctorCommitionsController extends Controller
{
    public function doctorRevenue(Request $request)
    {
        $request->validate([
            'doctor_id' => 'required|exists:employees,id'
        ]);

        // تأكد أنه دكتور فعلاً
        $doctor = Employee::where('id', $request->doctor_id)
            ->where('is_dr', '1')
            ->first();

        if (!$doctor) {
            return response()->json([
                'status' => false,
                'message' => 'الموظف المحدد ليس دكتورًا أو غير موجود.'
            ], 404);
        }

        $commissions = DoctorCommition::with('patient')
            ->where('doctor_id', $request->doctor_id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                $doctorAmount = $item->commition_amount;
                $doctorCommition = $item->employee_commition; // النسبة
                $clinicRevenue = $item->price - $doctorAmount;

                return [
                    'date' => $item->created_at->format('Y-m-d'),
                    'patient_name' => $item->patient->patient_name ?? 'غير معروف',
                    'procedure_name' => $item->item_name,
                    'price' => $item->price,
                    'doctor_commition' => $doctorCommition,
                    'doctor_amount' => $doctorAmount,
                    'clinic_revenue' => $clinicRevenue
                ];
            });

        return response()->json([
            'status' => true,
            'data' => $commissions
        ]);
    }




    // public function getClinicRevenueItems()
    // {
    //     $clinicId = Auth::user()->clinic_id;

    //     $items = PatientInvoiceItem::whereHas('invoice', function ($query) use ($clinicId) {
    //         $query->where('clinic_id', $clinicId);
    //     })
    //         ->with([
    //             'invoice:id,clinic_id,total_price,created_at',
    //             'doctor:id,name,specilazation_id',
    //             'doctor.MainSpecilization:id,specilization_name'
    //         ])
    //         ->get()
    //         ->map(function ($item) {
    //             return [
    //                 'clinic_id'         => $item->invoice->clinic_id ?? null,
    //                 'invoice_total'     => $item->invoice->total_price ?? null,
    //                 'invoice_date'      => $item->invoice->created_at ?? null,
    //                 'doctor_name'       => $item->doctor->name ?? null,
    //                 'specialization'    => $item->doctor->MainSpecilization->specilization_name ?? null,
    //                 'item_type'         => $item->item_type,
    //                 // 'price'             => $item->price,
    //                 // 'qty'               => $item->qty,
    //                 // 'total'             => $item->total,
    //             ];
    //         });

    //     return response()->json([
    //         'status' => true,
    //         'data' => $items
    //     ]);
    // }
    
    
    
        public function getClinicRevenueItems()
{
    $clinicId = Auth::user()->clinic_id;

    $items = PatientInvoiceItem::whereHas('invoice', function ($query) use ($clinicId) {
        $query->where('clinic_id', $clinicId);
    })
        ->with([
            'invoice:id,clinic_id,invoice_no,total_price,created_at', // ✅ أضفنا invoice_no هنا
            'doctor:id,name,specilazation_id',
            'doctor.MainSpecilization:id,specilization_name'
        ])
        ->get()
        ->map(function ($item) {
            return [
                'inv_no'         => $item->invoice->invoice_no ?? null, // ✅ استخدم invoice_no
                'invoice_total'  => $item->invoice->total_price ?? null,
                'invoice_date'   => $item->invoice->created_at ?? null,
            ];
        })
        ->unique('inv_no') // ✅ إزالة التكرار حسب رقم الفاتورة
        ->values();

    return response()->json([
        'status' => true,
        'data' => $items
    ]);
}
}
