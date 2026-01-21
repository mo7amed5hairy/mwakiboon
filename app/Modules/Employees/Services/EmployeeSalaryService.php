<?php

namespace App\Modules\Employees\Services;

use App\Modules\Employees\Repositories\EmployeeSalaryRepository;

class EmployeeSalaryService
{
    protected $repository;

    public function __construct(EmployeeSalaryRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get salary information for employee
     */
    public function getSalaryInfo($employeeId)
    {
        return $this->repository->getByEmployeeId($employeeId);
    }

    /**
     * Get salary history for employee
     */
    public function getSalaryHistory($employeeId)
    {
        return $this->repository->getSalaryHistory($employeeId);
    }

    /**
     * Get active salary for employee
     */
    public function getActiveSalary($employeeId)
    {
        return $this->repository->getActiveSalary($employeeId);
    }

    /**
     * Create or update salary
     */
    public function createOrUpdateSalary($employeeId, $data)
    {
        $salary = $this->repository->getByEmployeeId($employeeId);

        if ($salary) {
            return $this->repository->update($salary->id, $data);
        }

        $data['employee_id'] = $employeeId;
        return $this->repository->create($data);
    }

    /**
     * Get daily collection for employee
     */
    public function getDailyCollection($employeeId, $date = null)
    {
        $date = $date ?? now()->toDateString();
        
        // Get salary info
        $salary = $this->getSalaryInfo($employeeId);
        
        if (!$salary) {
            return [
                'employee_id' => $employeeId,
                'date' => $date,
                'basic_salary' => 0,
                'daily_amount' => 0,
            ];
        }

        $dailyAmount = $salary->basic_salary / 30; // 30 days in a month

        return [
            'employee_id' => $employeeId,
            'date' => $date,
            'basic_salary' => $salary->basic_salary,
            'daily_amount' => $dailyAmount,
            'bonus' => $salary->bonus,
            'deductions' => $salary->deductions,
            'total' => $salary->basic_salary + $salary->bonus - $salary->deductions,
        ];
    }

    /**
     * Get total salary in date range
     */
    public function getTotalSalaryInRange($employeeId, $startDate, $endDate)
    {
        return $this->repository->getTotalSalaryInRange($employeeId, $startDate, $endDate);
    }
}
