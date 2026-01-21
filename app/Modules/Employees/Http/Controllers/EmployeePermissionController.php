<?php

namespace App\Modules\Employees\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Traits\ApiResponse;
use App\Modules\Employees\Services\EmployeePermissionService;
use App\Modules\Employees\Resources\EmployeePermissionResource;

class EmployeePermissionController extends Controller
{
    use ApiResponse;

    protected $service;

    public function __construct(EmployeePermissionService $service)
    {
        $this->service = $service;
    }

    /**
     * Assign main permission to employee
     */
    public function assignMainPermission(\App\Modules\Employees\Http\Requests\AssignMainPermissionRequest $request)
    {
        try {
            $permission = $this->service->assignMainPermission($request->validated());
            
            return $this->created(
                new EmployeePermissionResource($permission),
                trans('employees.messages.permission.assigned_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Remove main permission from employee
     */
    public function removeMainPermission($permissionId)
    {
        try {
            $this->service->removeMainPermission($permissionId);
            
            return $this->deleted(
                trans('employees.messages.permission.removed_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get main permissions for employee
     */
    public function getMainPermissions($employeeId)
    {
        try {
            $permissions = $this->service->getMainPermissions($employeeId);
            
            return $this->success(
                EmployeePermissionResource::collection($permissions),
                trans('employees.messages.permission.retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
}
