<?php

namespace App\Modules\Employees\Services;

use App\Core\Services\BaseService;
use App\Modules\Employees\Repositories\EmployeeRepository;

class EmployeeService extends BaseService
{
    /**
     * Set the repository
     */
    protected function setRepository()
    {
        $this->repository = new EmployeeRepository();
    }

    /**
     * Get doctors by clinic
     */
    public function getDoctorsByClinic($clinicId)
    {
        return $this->repository->getDoctorsByClinic($clinicId);
    }

    /**
     * Get non-doctors
     */
    public function getNonDoctors($clinicId = null)
    {
        return $this->repository->getNonDoctors($clinicId);
    }

    /**
     * Get doctor by ID with all details
     */
    public function getDoctorDetails($doctorId)
    {
        $doctor = $this->repository->getDoctorById($doctorId);

        if (!$doctor) {
            return null;
        }

        // إضافة معلومات إضافية
        return [
            'id' => $doctor->id,
            'name' => $doctor->full_name,
            'email' => $doctor->email,
            'phone' => $doctor->phone,
            'clinic' => $doctor->clinic,
            'permissions' => [
                'main' => $doctor->mainPermissions,
                'sub' => $doctor->subPermissions,
            ],
        ];
    }

    /**
     * Get employee salary information
     */
    public function getEmployeeSalary($employeeId)
    {
        $employee = $this->repository->find($employeeId);

        if (!$employee) {
            return null;
        }

        // يمكنك إضافة منطق معقد هنا
        // مثل حساب الراتب الإجمالي مع العلاوات والخصومات
        return [
            'employee_id' => $employee->id,
            'employee_name' => $employee->full_name,
            'base_salary' => $employee->salary,
            // ... حسابات أخرى
        ];
    }

    /**
     * Get employees by clinic with filters
     */
    public function getEmployeesByClinic($clinicId, array $filters = [])
    {
        return $this->repository->getByClinic($clinicId, $filters);
    }

    /**
     * Create employee with additional logic
     */
    public function create(array $data)
    {
        // يمكنك إضافة منطق إضافي قبل الحفظ
        // مثل التحقق من الأشياء المعقدة
        
        return parent::create($data);
    }

    /**
     * Update employee with additional logic
     */
    public function update($id, array $data)
    {
        // يمكنك إضافة منطق إضافي قبل التحديث
        
        return parent::update($id, $data);
    }
}
