<?php

namespace App\Modules\Employees\Services;

use App\Modules\Employees\Repositories\EmployeePermissionRepository;

class EmployeePermissionService
{
    protected $repository;

    public function __construct()
    {
        $this->repository = new EmployeePermissionRepository();
    }

    /**
     * Assign main permission to employee
     */
    public function assignMainPermission(array $data)
    {
        return $this->repository->assignMainPermission(
            $data['employee_id'],
            $data['main_permission_id']
        );
    }

    /**
     * Remove main permission from employee
     */
    public function removeMainPermission($permissionId)
    {
        return $this->repository->removeMainPermission($permissionId);
    }

    /**
     * Get main permissions for employee
     */
    public function getMainPermissions($employeeId)
    {
        return $this->repository->getMainPermissions($employeeId);
    }
}
