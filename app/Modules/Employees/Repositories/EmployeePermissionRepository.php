<?php

namespace App\Modules\Employees\Repositories;

use App\Core\Repositories\BaseRepository;
use App\Modules\Employees\Models\EmployeeMainPermission;
use App\Modules\Employees\Models\EmployeeSubPermission;

class EmployeePermissionRepository extends BaseRepository
{
    protected $mainPermissionModel;
    protected $subPermissionModel;

    public function __construct()
    {
        $this->mainPermissionModel = new EmployeeMainPermission();
    }

    public function setModel()
    {
        return EmployeeMainPermission::class;
    }

    /**
     * Assign main permission to employee
     */
    public function assignMainPermission($employeeId, $mainPermissionId)
    {
        return $this->mainPermissionModel->create([
            'employee_id' => $employeeId,
            'main_permission_id' => $mainPermissionId,
        ]);
    }

    /**
     * Remove main permission from employee
     */
    public function removeMainPermission($permissionId)
    {
        return $this->mainPermissionModel->destroy($permissionId);
    }

    /**
     * Get main permissions for employee
     */
    public function getMainPermissions($employeeId)
    {
        return $this->mainPermissionModel
            ->where('employee_id', $employeeId)
            ->with('mainPermission')
            ->get();
    }
}
