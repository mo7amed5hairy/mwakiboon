<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\user\Expense;
use App\Models\user\Patient;
use App\Models\admin\Employee;
use Illuminate\Http\Request;
use App\Models\user\Appointment;
use App\Models\user\Room;
use Illuminate\Support\Facades\DB;
use App\Models\user\HrSalaryRecord;
use App\Models\user\PatientInvoice;
use App\Models\user\PatientPayment;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\SupplierInvoiceItem;
use Illuminate\Support\Facades\Validator;

class AccountingReportController extends Controller
{
    // public function employeeTransactionsReport(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'date_from' => 'required|date',
    //         'date_to' => 'required|date|after_or_equal:date_from',
    //         'employee_id' => 'nullable|exists:employees,id',
    //         'transaction_type' => 'required|in:payment,deduction,bonus,all',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'خطأ في البيانات المدخلة',
    //             'errors' => $validator->errors()
    //         ], 422);
    //     }

    //     $query = HrSalaryRecord::with('employee')
    //         ->whereBetween('created_at', [$request->date_from, $request->date_to]);

    //     if ($request->employee_id) {
    //         $query->where('employee_id', $request->employee_id);
    //     }

    //     if ($request->transaction_type !== 'all') {
    //         $query->where('transaction_type', $request->transaction_type);
    //     }

    //     $transactions = $query->orderBy('created_at')->get()->map(function ($row) {
    //         return [
    //             'التاريخ' => \Carbon\Carbon::parse($row->transaction_date)->format('d/m/Y'),
    //             'الموظف' => $row->employee->name ?? 'غير معروف',
    //             'المبلغ' => (float) $row->amount,
    //             'نوع العملية' => $this->translateType($row->transaction_type),
    //         ];
    //     });

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم جلب التقرير بنجاح',
    //         'data' => $transactions
    //     ]);
    // }



    public function employeeTransactionsReport()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            // جلب السجلات الخاصة بعيادة المستخدم فقط
            $transactions = HrSalaryRecord::with('employee')
                ->where('clinic_id', $clinicId)
                ->orderBy('created_at')
                ->get()
                ->map(function ($row) {
                    return [
                        'Date' => \Carbon\Carbon::parse($row->transaction_date)->format('d/m/Y'),
                        'employee' => $row->employee->name ?? 'غير معروف',
                        'Amount' => (float) $row->amount,
                        'Transaction Type' => $this->translateType($row->transaction_type),
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب التقرير بنجاح',
                'data' => $transactions
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }




    private function translateType($type)
    {
        return match ($type) {
            'payment' => 'صرف',
            'deduction' => 'خصم',
            'bonus' => 'مكافأة',
            default => 'غير معروف',
        };
    }







    // public function supplierInvoicesReport()
    // {
    //     try {
    //         $clinicId = Auth::user()->clinic_id;

    //         $items = SupplierInvoiceItem::with([
    //             'invoice.supplier:id,supplier_name', // جلب اسم المورد
    //             'category:id,category_name',         // جلب التصنيف
    //         ])
    //             ->whereHas('invoice', function ($query) use ($clinicId) {
    //                 $query->where('clinic_id', $clinicId);
    //             })
    //             ->orderByDesc('created_at')
    //             ->get()
    //             ->map(function ($item) {
    //                 return [
    //                     'Date' => optional($item->invoice)->created_at?->format('d/m/Y'),
    //                     'Supplier' => optional($item->invoice->supplier)->supplier_name ?? '',
    //                     'Total' => number_format($item->total_purchase_price, 2),
    //                     'Category' => optional($item->category)->category_name ?? '',
    //                 ];
    //             });

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم جلب تقرير الموردين بنجاح',
    //             'data' => $items
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'حدث خطأ أثناء جلب التقرير',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function supplierInvoicesReport()
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $items = SupplierInvoiceItem::with([
                'invoice.supplier:id,supplier_name', // جلب اسم المورد
                'category:id,category_name',         // جلب التصنيف
            ])
                ->whereHas('invoice', function ($query) use ($clinicId) {
                    $query->where('clinic_id', $clinicId);
                })
                ->orderByDesc('created_at')
                ->get()
                ->map(function ($item) {
                    return [
                        'Date' => optional($item->invoice)->created_at?->format('d/m/Y'),
                        'Supplier' => optional($item->invoice->supplier)->supplier_name ?? '',
                        'Total' => number_format($item->total_purchase_price, 2),
                        'Category' => optional($item->category)->category_name ?? '',
                        'InvoiceNo' => optional($item->invoice)->invoice_no ?? '', // ✅ رقم الفاتورة هنا

                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب تقرير الموردين بنجاح',
                'data' => $items
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function patientPaymentsReport(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $payments = PatientPayment::with([
                'invoice:id,invoice_no,patient_id,payment_method',
                'invoice.patient:id,patient_name',
                'receiver:id,name',
            ])
                ->where('clinic_id', $clinicId)
                ->latest()
                ->get()
                ->map(function ($payment) {
                    return [
                        'date' => \Carbon\Carbon::parse($payment->created_at)->format('Y-m-d h:i A'),
                        'invoice_no' => $payment->invoice->invoice_no ?? '',
                        'patient_name' => $payment->invoice->patient->patient_name ?? '',
                        'amount' => number_format($payment->paid_amount, 0, '.', ','),
                        'receiver_name' => $payment->receiver->name ?? '',
                        'payment_method' => $payment->invoice->payment_method ?? '',
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'Patient payment report retrieved successfully',
                'data' => $payments
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to fetch report',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function unpaidInvoices(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $invoices = PatientInvoice::where('clinic_id', $clinicId)
            ->where('payment_status', 'unpaid')
            ->select('invoice_no', 'total_price', 'paid_amount', 'remaining_amount')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'تم جلب الفواتير الغير مسددة بنجاح',
            'data' => $invoices
        ]);
    }




    public function monthlyProfitLoss()
    {
        $clinic_id = Auth::user()->clinic_id;

        // إجمالي الإيرادات من فواتير المرضى "المغلقة فقط"
        $revenues = DB::table('patient_invoices')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(total_price) as revenue")
            ->where('clinic_id', $clinic_id)
            ->where('status', 'closed')
            ->whereNull('deleted_at')
            ->groupBy('month')
            ->pluck('revenue', 'month');

        // إجمالي المصروفات
        $expenses = DB::table('expenses')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month, SUM(amount) as expense")
            ->where('clinic_id', $clinic_id)
            ->whereNull('deleted_at')
            ->groupBy('month')
            ->pluck('expense', 'month');

        // دمج كل الشهور الفريدة
        $allMonths = collect($revenues->keys())->merge($expenses->keys())->unique()->sort();

        $result = $allMonths->map(function ($month) use ($revenues, $expenses) {
            $revenue = (float)($revenues[$month] ?? 0);
            $expense = (float)($expenses[$month] ?? 0);
            $profit = $revenue - $expense;
            $profitMargin = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : 0;

            return [
                'month' => Carbon::createFromFormat('Y-m', $month)->format('F Y'), // eg. July 2025
                'revenue' => $revenue,
                'expense' => $expense,
                'profit_or_loss' => $profit,
                'profit_margin_percent' => $profitMargin,
            ];
        })->values();

        return response()->json([
            'status' => 1,
            'data' => $result
        ]);
    }






//   public function Dashboardstatistics(Request $request)
//     {
//         $clinicId = Auth::user()->clinic_id;

//         // تواريخ الإحصائيات الزمنية
//         $to = $request->filled('to') ? Carbon::parse($request->to) : Carbon::today();
//         $from = $request->filled('from') ? Carbon::parse($request->from) : Carbon::today();

//         $previousFrom = $from->copy()->subDays($from->diffInDays($to));
//         $previousTo = $from->copy();

//         // عدد المرضى في الفترة الحالية
//         $currentPatients = Patient::where('clinic_id', $clinicId)
//             ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
//             ->count();

//         // عدد المرضى في الفترة السابقة
//         $previousPatients = Patient::where('clinic_id', $clinicId)
//             ->whereBetween('created_at', [$previousFrom->startOfDay(), $previousTo->endOfDay()])
//             ->count();

//         // مواعيد الفترة الحالية حسب تاريخ الموعد وليس تاريخ الإنشاء
//         $confirmedAppointments = Appointment::where('clinic_id', $clinicId)
//             ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
//             ->whereIn('status', ['completed', 'check-in'])
//             ->count();

//         $cancelledAppointments = Appointment::where('clinic_id', $clinicId)
//             ->where('status', 'cancelled')
//             ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
//             ->count();

//         $pendingAppointments = Appointment::where('clinic_id', $clinicId)
//             ->where('status', 'pending')
//             ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
//             ->count();

//         $totalAppointments = $confirmedAppointments + $cancelledAppointments + $pendingAppointments;

//         // مواعيد الفترة السابقة (confirm فقط للمقارنة)
//         $previousAppointments = Appointment::where('clinic_id', $clinicId)
//             ->whereBetween('date', [$previousFrom->startOfDay(), $previousTo->endOfDay()])
//             ->whereIn('status', ['completed', 'check-in'])
//             ->count();

//         // حساب النسب
//         $patientChange = $previousPatients == 0 ? 100 : round((($currentPatients - $previousPatients) / max($previousPatients, 1)) * 100, 2);
//         $appointmentChange = $previousAppointments == 0 ? 100 : round((($confirmedAppointments - $previousAppointments) / max($previousAppointments, 1)) * 100, 2);

//         // 📊 الربح السنوي (إيرادات - مصروفات)
//         $year = $request->filled('year') ? $request->year : Carbon::now()->year;

//         $monthlyProfit = [];
//         for ($month = 1; $month <= 12; $month++) {
//             $monthStart = Carbon::create($year, $month, 1)->startOfMonth();
//             $monthEnd = Carbon::create($year, $month, 1)->endOfMonth();

//             $revenue = PatientInvoice::where('clinic_id', $clinicId)
//                 ->whereBetween('created_at', [$monthStart, $monthEnd])
//                 ->sum('total_price');

//             $expenses = Expense::where('clinic_id', $clinicId)
//                 ->whereBetween('created_at', [$monthStart, $monthEnd])
//                 ->sum('amount');

//             $monthName = $monthStart->format('F'); // مثل: January، February ...
//             $monthlyProfit[] = [
//                 'month' => $monthName,
//                 'value' => $revenue - $expenses
//             ];
//         }


//         // 📅 الإيرادات اليومية للشهر الحالي
//         $currentMonth = Carbon::now()->month;
//         $currentYear = Carbon::now()->year;
//         $daysInMonth = Carbon::create($currentYear, $currentMonth)->daysInMonth;

//         $dailyRevenue = [];
//         for ($day = 1; $day <= $daysInMonth; $day++) {
//             $date = Carbon::create($currentYear, $currentMonth, $day);

//             $revenue = PatientInvoice::where('clinic_id', $clinicId)
//                 ->whereDate('created_at', $date)
//                 ->sum('total_price');

//             $dailyRevenue[] = [
//                 'date' => $date->toDateString(),
//                 'revenue' => (float) $revenue
//             ];
//         }


//         return response()->json([
//             'status' => true,
//             'previous_period' => [
//                 'from' => $previousFrom->toDateString(),
//                 'to' => $previousTo->toDateString(),
//             ],
//             'patients' => [
//                 'current' => $currentPatients,
//                 'previous' => $previousPatients,
//                 'change_percent' => $patientChange,
//             ],
//             'appointments' => [
//                 'total' => $totalAppointments,
//                 'confirmed' => $confirmedAppointments,
//                 'cancelled' => $cancelledAppointments,
//                 'pending' => $pendingAppointments,
//                 'change_percent' => $appointmentChange,
//             ],
//             'financial' => [
//                 'year' => $year,
//                 'monthly_profit' => $monthlyProfit,
//                 'daily_revenue_current_month' => $dailyRevenue

//             ],
//         ]);
//     }




public function Dashboardstatistics(Request $request)
{
    $clinicId = Auth::user()->clinic_id;

    // ✅ جملة تحديد السنة
    $year = $request->filled('year') ? (int) $request->year : null;

    // لو في سنة مبعوتة نفلتر بيها
    if ($year) {
        $from = Carbon::create($year, 1, 1)->startOfYear();
        $to = Carbon::create($year, 12, 31)->endOfYear();
    } else {
        // الوضع القديم (from/to)
        $to = $request->filled('to') ? Carbon::parse($request->to) : Carbon::today();
        $from = $request->filled('from') ? Carbon::parse($request->from) : Carbon::today();
    }

    $previousFrom = $from->copy()->subDays($from->diffInDays($to));
    $previousTo = $from->copy();
    
    
    $roomsCount = Room::where('clinic_id', $clinicId)->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count();
    
    $bedsCount = Room::where('clinic_id', $clinicId)->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count('beds_no');

    $employeesCount = Employee::where('clinic_id', $clinicId)->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->count();

    // 👇 هنا نفس استعلاماتك لكن كلها متفلترة بالسنة أو بالفترة المختارة
    $currentPatients = Patient::where('clinic_id', $clinicId)
        ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
        ->count();

    $previousPatients = Patient::where('clinic_id', $clinicId)
        ->whereBetween('created_at', [$previousFrom->startOfDay(), $previousTo->endOfDay()])
        ->count();

    $confirmedAppointments = Appointment::where('clinic_id', $clinicId)
        ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
        ->whereIn('status', ['completed', 'check-in'])
        ->count();

    $cancelledAppointments = Appointment::where('clinic_id', $clinicId)
        ->where('status', 'cancelled')
        ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
        ->count();

    $pendingAppointments = Appointment::where('clinic_id', $clinicId)
        ->where('status', 'pending')
        ->whereBetween('date', [$from->startOfDay(), $to->endOfDay()])
        ->count();

    $totalAppointments = $confirmedAppointments + $cancelledAppointments + $pendingAppointments;

    $previousAppointments = Appointment::where('clinic_id', $clinicId)
        ->whereBetween('date', [$previousFrom->startOfDay(), $previousTo->endOfDay()])
        ->whereIn('status', ['completed', 'check-in'])
        ->count();

    $patientChange = $previousPatients == 0 ? 0 : round((($currentPatients - $previousPatients) / max($previousPatients, 1)) * 100, 2);
    $appointmentChange = $previousAppointments == 0 ? 0 : round((($confirmedAppointments - $previousAppointments) / max($previousAppointments, 1)) * 100, 2);

    // 📊 الربح السنوي
    $targetYear = $year ?? Carbon::now()->year;

    $monthlyProfit = [];
    for ($month = 1; $month <= 12; $month++) {
        $monthStart = Carbon::create($targetYear, $month, 1)->startOfMonth();
        $monthEnd = Carbon::create($targetYear, $month, 1)->endOfMonth();

        $revenue = PatientInvoice::where('clinic_id', $clinicId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('total_price');

        $expenses = Expense::where('clinic_id', $clinicId)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthlyProfit[] = [
            'month' => $monthStart->format('F'),
            'value' => $revenue - $expenses
        ];
    }

    // 📅 الإيرادات اليومية (لو سنة مبعوتة → الشهر 12 فاضي، لو لأ → الشهر الحالي)
    $dailyRevenue = [];
    if (!$year) {
        $currentMonth = Carbon::now()->month;
        $currentYear = Carbon::now()->year;
        $daysInMonth = Carbon::create($currentYear, $currentMonth)->daysInMonth;

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($currentYear, $currentMonth, $day);

            $revenue = PatientInvoice::where('clinic_id', $clinicId)
                ->whereDate('created_at', $date)
                ->sum('total_price');

            $dailyRevenue[] = [
                'date' => $date->toDateString(),
                'revenue' => (float) $revenue
            ];
        }
    }

    return response()->json([
        'status' => true,
        'previous_period' => [
            'from' => $previousFrom->toDateString(),
            'to' => $previousTo->toDateString(),
        ],
        'patients' => [
            'current' => $currentPatients,
            'previous' => $previousPatients,
            'change_percent' => $patientChange,
        ],
          'rooms' => [
        'total' => $roomsCount
        ],
          'beds' => [
        'total' => $bedsCount
        ],
          'employees' => [
        'total' => $employeesCount
         ],
        'appointments' => [
            'total' => $totalAppointments,
            'confirmed' => $confirmedAppointments,
            'cancelled' => $cancelledAppointments,
            'pending' => $pendingAppointments,
            'change_percent' => $appointmentChange,
        ],
        'financial' => [
            'year' => $targetYear,
            'monthly_profit' => $monthlyProfit,
            'daily_revenue_current_month' => $dailyRevenue,
        ],
    ]);
}








    public function clinicProfitStats()
    {
        $clinicId = Auth::user()->clinic_id;

        $today = now();
        $startOfMonth = $today->copy()->startOfMonth();
        $endOfMonth = $today->copy()->endOfMonth();
        $startOfYear = $today->copy()->startOfYear();
        $endOfYear = $today->copy()->endOfYear();

        $monthlyProfit = DB::table('patient_invoices')
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('after_discount');

        $yearlyProfit = DB::table('patient_invoices')
            ->where('clinic_id', $clinicId)
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$startOfYear, $endOfYear])
            ->sum('after_discount');

        return response()->json([
            'status' => true,
            'month' => $today->format('F'),
            'year' => $today->format('Y'),
            'monthly_profit' => $monthlyProfit,
            'yearly_profit' => $yearlyProfit,
        ]);
    }
}
