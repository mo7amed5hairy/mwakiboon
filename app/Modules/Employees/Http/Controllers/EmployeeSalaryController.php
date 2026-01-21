<?php

namespace App\Modules\Employees\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Traits\ApiResponse;
use App\Modules\Employees\Services\EmployeeSalaryService;
use App\Modules\Employees\Resources\EmployeeSalaryResource;

class EmployeeSalaryController extends Controller
{
    use ApiResponse;

    protected $service;

    public function __construct(EmployeeSalaryService $service)
    {
        $this->service = $service;
    }

    /**
     * Get salary information for employee
     */
    public function getSalaryInfo($employeeId)
    {
        try {
            $salaryInfo = $this->service->getSalaryInfo($employeeId);
            
            if (!$salaryInfo) {
                return $this->notFound(
                    trans('employees.messages.salary.not_found')
                );
            }

            return $this->success(new EmployeeSalaryResource($salaryInfo));
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get salary history for employee
     */
    public function getSalaryHistory($employeeId)
    {
        try {
            $salaryHistory = $this->service->getSalaryHistory($employeeId);
            
            return $this->success(
                EmployeeSalaryResource::collection($salaryHistory),
                trans('employees.messages.salary.history_retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get daily collection for employee
     */
    public function getDailyCollection($employeeId)
    {
        try {
            $dailyCollection = $this->service->getDailyCollection($employeeId);
            
            return $this->success(
                $dailyCollection,
                trans('employees.messages.salary.collection_retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
}
