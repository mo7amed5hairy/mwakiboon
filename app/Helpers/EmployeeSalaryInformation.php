<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\HrSalaryRecord;
use App\Models\user\DoctorCommition;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class EmployeeSalaryInformation
{
    public static function getSalarySummary($employeeId, $recordMonth)
    {
        [$year, $month] = explode('-', $recordMonth);
        $clinicId = Auth::user()->clinic_id;

        $employee = Employee::find($employeeId);

        if (!$employee) {
            return null;
        }

        // 🧮 العمولات
        $totalCommission = DoctorCommition::where('doctor_id', $employeeId)
            ->whereMonth('created_at', $month)
            ->whereYear('created_at', $year)
            ->sum('commition_amount');

        // 🧮 المرتب الأساسي + العمولة = المبلغ المستحق قبل أي شيء
        $basePlusCommission = $employee->salary + $totalCommission;

        // 🧮 الخصومات
        $totalDeduction = HrSalaryRecord::where([
            ['employee_id', $employeeId],
            ['clinic_id', $clinicId],
            ['transaction_type', 'deduction'],
            ['record_month', $recordMonth],
        ])->sum('amount');

        // ✅ العلاوات
        $totalBonus = HrSalaryRecord::where([
            ['employee_id', $employeeId],
            ['clinic_id', $clinicId],
            ['transaction_type', 'bonus'],
            ['record_month', $recordMonth],
        ])->sum('amount');

        // ✅ المبالغ اللي اتم صرفها
        $totalPayment = HrSalaryRecord::where([
            ['employee_id', $employeeId],
            ['clinic_id', $clinicId],
            ['transaction_type', 'payment'],
            ['record_month', $recordMonth],
        ])->sum('amount');

        // 🧮 المتبقي بعد الخصومات
        $availableAfterDeduction = $basePlusCommission - $totalDeduction;

        // 🟥 تحقق: هل الخصم يغطي أو يتجاوز المستحق؟ → لا يصرف له
        $canBePaid = $availableAfterDeduction > 0;

        // 🟡 أقصى مبلغ ممكن صرفه الآن (بعد الخصومات والمدفوعات)
        $maxAllowablePayment = max($availableAfterDeduction - $totalPayment, 0);

        // 🧮 الراتب الصافي (يشمل العلاوات)
        $netSalary = $availableAfterDeduction + $totalBonus - $totalPayment;

        return [
            'base_salary' => $employee->salary,
            'total_commission' => $totalCommission,
            'total_deductions' => $totalDeduction,
            'total_bonus' => $totalBonus,
            'total_payment' => $totalPayment,
            'can_be_paid' => $canBePaid,
            'max_payment_allowed' => $maxAllowablePayment,
            'net_salary' => $netSalary,
            'base_plus_commission' => $basePlusCommission,
        ];
    }
}
