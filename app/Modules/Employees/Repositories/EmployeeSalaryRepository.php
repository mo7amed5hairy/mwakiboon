<?php

namespace App\Modules\Employees\Repositories;

use App\Core\Repositories\BaseRepository;
use App\Modules\Employees\Models\EmployeeSalary;
use Illuminate\Support\Facades\DB;

class EmployeeSalaryRepository extends BaseRepository
{
    public function setModel()
    {
        return EmployeeSalary::class;
    }

    /**
     * Get salary by employee ID
     */
    public function getByEmployeeId($employeeId)
    {
        return $this->model->where('employee_id', $employeeId)->first();
    }

    /**
     * Get salary history for employee
     */
    public function getSalaryHistory($employeeId, $limit = 12)
    {
        return $this->model
            ->where('employee_id', $employeeId)
            ->orderBy('salary_date', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get active salary for employee
     */
    public function getActiveSalary($employeeId)
    {
        return $this->model
            ->where('employee_id', $employeeId)
            ->where('is_active', true)
            ->first();
    }

    /**
     * Get salaries by clinic
     */
    public function getByClinicId($clinicId)
    {
        return $this->model
            ->where('clinic_id', $clinicId)
            ->with(['employee', 'clinic'])
            ->get();
    }

    /**
     * Get total salary for employee in date range
     */
    public function getTotalSalaryInRange($employeeId, $startDate, $endDate)
    {
        return $this->model
            ->where('employee_id', $employeeId)
            ->whereBetween('salary_date', [$startDate, $endDate])
            ->sum(DB::raw('(basic_salary + bonus - deductions)'));
    }
}
