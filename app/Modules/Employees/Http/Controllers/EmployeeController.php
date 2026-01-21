<?php

namespace App\Modules\Employees\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Traits\ApiResponse;
use App\Modules\Employees\Services\EmployeeService;
use App\Modules\Employees\Resources\EmployeeResource;

class EmployeeController extends Controller
{
    use ApiResponse;

    protected $service;

    public function __construct(EmployeeService $service)
    {
        $this->service = $service;
    }

    /**
     * Get all employees
     */
    public function index()
    {
        try {
            $employees = $this->service->getAll();
            
            return $this->success(
                EmployeeResource::collection($employees),
                trans('employees.messages.employee.retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Create new employee
     */
    public function store(\App\Modules\Employees\Http\Requests\StoreEmployeeRequest $request)
    {
        try {
            $employee = $this->service->create($request->validated());
            
            return $this->created(
                new EmployeeResource($employee),
                trans('employees.messages.employee.created_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get single employee
     */
    public function show($id)
    {
        try {
            $employee = $this->service->getById($id);
            
            if (!$employee) {
                return $this->notFound(
                    trans('employees.messages.employee.not_found')
                );
            }

            return $this->success(new EmployeeResource($employee));
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Update employee
     */
    public function update(\App\Modules\Employees\Http\Requests\UpdateEmployeeRequest $request, $id)
    {
        try {
            $employee = $this->service->update($id, $request->validated());
            
            if (!$employee) {
                return $this->notFound(
                    trans('employees.messages.employee.not_found')
                );
            }

            return $this->updated(
                new EmployeeResource($employee),
                trans('employees.messages.employee.updated_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Delete employee
     */
    public function destroy($id)
    {
        try {
            $employee = $this->service->getById($id);
            
            if (!$employee) {
                return $this->notFound(
                    trans('employees.messages.employee.not_found')
                );
            }

            $this->service->softDelete($id);
            
            return $this->deleted(
                trans('employees.messages.employee.deleted_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get doctors by clinic
     */
    public function getDoctorsByClinic($clinicId)
    {
        try {
            $doctors = $this->service->getDoctorsByClinic($clinicId);
            
            return $this->success(
                EmployeeResource::collection($doctors),
                trans('employees.messages.employee.doctors_retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get doctor details
     */
    public function getDoctorById($doctorId)
    {
        try {
            $doctor = $this->service->getDoctorDetails($doctorId);
            
            if (!$doctor) {
                return $this->notFound(
                    trans('employees.messages.employee.not_found')
                );
            }

            return $this->success(new EmployeeResource($doctor));
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get non-doctors
     */
    public function getNonDoctors()
    {
        try {
            $employees = $this->service->getNonDoctors();
            
            return $this->success(EmployeeResource::collection($employees));
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
}
