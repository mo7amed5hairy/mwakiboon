<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\HrSalaryRecord;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Helpers\EmployeeSalaryInformation;
use App\Http\Resources\user\HrSalaryRecordResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class HrSalaryRecordController extends Controller
{


    public function index(Request $request)
    {
        try {
            $clinicId = Auth::user()->clinic_id;

            $query = HrSalaryRecord::with('employee')
                ->where('clinic_id', $clinicId);

            // لو فيه فلترة بالتواريخ باستخدام created_at
            if ($request->filled('DATE_FROM') && $request->filled('DATE_TO')) {
                $from = Carbon::parse($request->DATE_FROM)->startOfDay();
                $to = Carbon::parse($request->DATE_TO)->endOfDay();

                $query->whereBetween('created_at', [$from, $to]);
            }

            $records = $query->orderBy('created_at', 'desc')->get();

            $data = $records->map(function ($record) {
                return [
                    'id' => $record->id,
                    'employee_id' => $record->employee_id,
                    'clinic_id' => $record->clinic_id,
                    'transaction_type' => $record->transaction_type,
                    'record_month' => $record->record_month,
                    'amount' => $record->amount,
                    'employee_name' => $record->employee?->name,
                ];
            });

            return response()->json([
                'status' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات',
                'error' => $e->getMessage()
            ], 500);
        }
    }




    // public function getEmployeeTotalSalary(Request $request)
    // {
    //     try {
    //         $clinicId = Auth::user()->clinic_id;

    //         $query = HrSalaryRecord::with('employee')
    //             ->where('clinic_id', $clinicId);

    //         // فلترة بتاريخ الإنشاء
    //         if ($request->filled('DATE_FROM') && $request->filled('DATE_TO')) {
    //             $from = Carbon::parse($request->DATE_FROM)->startOfDay();
    //             $to = Carbon::parse($request->DATE_TO)->endOfDay();

    //             $query->whereBetween('created_at', [$from, $to]);
    //         }

    //         // فلترة برقم الموظف
    //         if ($request->filled('employee_id')) {
    //             $query->where('employee_id', $request->employee_id);
    //         }

    //         $records = $query->orderBy('created_at', 'desc')->get();

    //         $data = $records->map(function ($record) {
    //             return [
    //                 'id' => $record->id,
    //                 'employee_id' => $record->employee_id,
    //                 'clinic_id' => $record->clinic_id,
    //                 'transaction_type' => $record->transaction_type,
    //                 'record_month' => $record->record_month,
    //                 'amount' => $record->amount,
    //                 'employee_name' => $record->employee?->name,
    //             ];
    //         });

    //         return response()->json([
    //             'status' => true,
    //             'data' => $data
    //         ]);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'حدث خطأ أثناء جلب البيانات',
    //             'error' => $e->getMessage()
    //         ], 500);
    //     }
    // }
    
    
    public function getEmployeeTotalSalary(Request $request)
{
    try {
        $clinicId = Auth::user()->clinic_id;

        $query = HrSalaryRecord::with('employee')
            ->where('clinic_id', $clinicId);

        // فلترة بتاريخ الإنشاء (اختياري)
        if ($request->filled('DATE_FROM') && $request->filled('DATE_TO')) {
            $from = Carbon::parse($request->DATE_FROM)->startOfDay();
            $to = Carbon::parse($request->DATE_TO)->endOfDay();

            $query->whereBetween('created_at', [$from, $to]);
        }

        // فلترة برقم الموظف (اختياري)
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $records = $query->orderBy('created_at', 'desc')->get();

        $data = $records->map(function ($record) {
            return [
                'id' => $record->id,
                'employee_id' => $record->employee_id,
                'clinic_id' => $record->clinic_id,
                'transaction_type' => $record->transaction_type,
                'record_month' => $record->record_month,
                'amount' => $record->amount,
                'employee_name' => $record->employee?->name,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $data
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ أثناء جلب البيانات',
            'error' => $e->getMessage()
        ], 500);
    }
}





    public function store(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'record_month' => 'required|date_format:Y-m',
            'transaction_type' => 'required|in:payment,deduction,bonus',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'errors' => $validator->errors()
            ], 422));
        }

        $validated = $validator->validated();

        // ✅ تحقق من أن الشهر الحالي فقط مسموح
        $currentMonth = now()->format('Y-m');

        if ($validated['record_month'] !== $currentMonth) {
            return response()->json([
                'status' => false,
                'message' => 'مسموح فقط بإضافة العمليات على شهر ' . $currentMonth . ' الحالي.',
            ], 422);
        }

        // استدعاء دالة حساب الراتب من الهيلبر
        $salaryData = EmployeeSalaryInformation::getSalarySummary(
            $validated['employee_id'],
            $validated['record_month']
        );

        $basePlusCommission = $salaryData['base_plus_commission'];

        // ✅ 1. منع الصرف لو الخصم غطى المرتب + العمولة
        if (!$salaryData['can_be_paid']) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن صرف راتب بسبب وجود خصومات تغطي كامل الراتب والعمولة.',
            ], 422);
        }

        // ✅ 2. منع صرف مبلغ أكبر من المتاح بعد الخصم والمدفوعات السابقة
        if (
            $validated['transaction_type'] === 'payment' &&
            $validated['amount'] > $salaryData['max_payment_allowed']
        ) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن صرف مبلغ أكبر من المتاح بعد الخصومات والمدفوعات السابقة.',
            ], 422);
        }

        // ✅ 3. منع صرف مبلغ أكبر من إجمالي المرتب + العمولة
        if (
            $validated['transaction_type'] === 'payment' &&
            $validated['amount'] > $basePlusCommission
        ) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن صرف مبلغ أكبر من إجمالي الراتب والعمولة.',
            ], 422);
        }

        // ✅ 4. منع خصم مبلغ أكبر من إجمالي المرتب + العمولة
        if (
            $validated['transaction_type'] === 'deduction' &&
            $validated['amount'] > $basePlusCommission
        ) {
            return response()->json([
                'status' => false,
                'message' => 'لا يمكن خصم مبلغ أكبر من إجمالي الراتب والعمولة.',
            ], 422);
        }

        // 🟢 إضافة السجل
        $record = HrSalaryRecord::create([
            'employee_id' => $validated['employee_id'],
            'clinic_id' => $clinicId,
            'record_month' => $validated['record_month'],
            'transaction_type' => $validated['transaction_type'],
            'amount' => $validated['amount'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return new HrSalaryRecordResource($record);
    }






    public function show($id)
    {
        $record = HrSalaryRecord::with(['employeeSalaryInfo.employee'])->find($id);

        if (
            !$record ||
            $record->clinic_id != Auth::user()->clinic_id
        ) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Record not found'
            ], 404));
        }

        return new HrSalaryRecordResource($record);
    }
}
