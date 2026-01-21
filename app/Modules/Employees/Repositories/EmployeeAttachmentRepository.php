<?php

namespace App\Modules\Employees\Repositories;

use App\Core\Repositories\BaseRepository;
use App\Modules\Employees\Models\EmployeeAttachment;

class EmployeeAttachmentRepository extends BaseRepository
{
    /**
     * Set the model
     */
    public function setModel()
    {
        return EmployeeAttachment::class;
    }

    /**
     * Get attachments by employee
     */
    public function getByEmployee($employeeId)
    {
        return $this->model->where('employee_id', $employeeId)->get();
    }

    /**
     * Get attachment by ID with employee relation
     */
    public function getWithEmployee($id)
    {
        return $this->model->with('employee')->find($id);
    }

    /**
     * Delete attachment file
     */
    public function deleteFile($filePath)
    {
        if (file_exists(storage_path('app/' . $filePath))) {
            unlink(storage_path('app/' . $filePath));
        }
    }
}
