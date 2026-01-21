<?php

namespace App\Modules\Employees\Repositories;

use App\Core\Repositories\BaseRepository;
use App\Modules\Employees\Models\Employee;

class EmployeeRepository extends BaseRepository
{
    /**
     * Set the model
     */
    protected function setModel()
    {
        $this->model = new Employee();
    }

    /**
     * Get doctors by clinic
     */
    public function getDoctorsByClinic($clinicId)
    {
        return $this->model
            ->where('clinic_id', $clinicId)
            ->where('is_doctor', true)
            ->get();
    }

    /**
     * Get non-doctors
     */
    public function getNonDoctors($clinicId = null)
    {
        $query = $this->model->where('is_doctor', false);

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        return $query->get();
    }

    /**
     * Get doctor by ID with relations
     */
    public function getDoctorById($doctorId)
    {
        return $this->model
            ->where('is_doctor', true)
            ->with([
                'clinic:id,clinic_name',
                'mainPermissions',
                'subPermissions',
            ])
            ->find($doctorId);
    }

    /**
     * Get employee with all relations
     */
    public function getWithRelations($id)
    {
        return $this->model
            ->with([
                'clinic',
                'attachments',
                'mainPermissions',
                'subPermissions',
            ])
            ->find($id);
    }

    /**
     * Get employees by clinic
     */
    public function getByClinic($clinicId, array $filters = [])
    {
        $query = $this->model->where('clinic_id', $clinicId);

        if (!empty($filters)) {
            $query = $this->applyFilters($query, $filters);
        }

        return $query->get();
    }

    /**
     * Apply filters to query
     */
    protected function applyFilters($query, array $filters)
    {
        if (isset($filters['is_doctor'])) {
            $query->where('is_doctor', $filters['is_doctor']);
        }

        if (isset($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (isset($filters['name'])) {
            $query->where('first_name', 'like', '%' . $filters['name'] . '%')
                ->orWhere('last_name', 'like', '%' . $filters['name'] . '%');
        }

        return parent::applyFilters($query, $filters);
    }
}
