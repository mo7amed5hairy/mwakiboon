<?php

namespace App\Modules\Employees\Services;

use App\Modules\Employees\Repositories\EmployeeAttachmentRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class EmployeeAttachmentService
{
    protected $repository;

    public function __construct(EmployeeAttachmentRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get all attachments
     */
    public function getAll()
    {
        return $this->repository->all();
    }

    /**
     * Get attachment by ID
     */
    public function getById($id)
    {
        return $this->repository->find($id);
    }

    /**
     * Get attachments for employee
     */
    public function getEmployeeAttachments($employeeId)
    {
        return $this->repository->getByEmployee($employeeId);
    }

    /**
     * Create attachment with file upload
     */
    public function create(array $data)
    {
        if (isset($data['file'])) {
            $file = $data['file'];
            $path = Storage::disk('public')->putFile('employee-attachments', $file);
            
            $data['file_path'] = $path;
            $data['file_name'] = $file->getClientOriginalName();
            $data['file_type'] = $file->getClientOriginalExtension();
            $data['file_size'] = $file->getSize();
            
            unset($data['file']);
        }

        return $this->repository->create($data);
    }

    /**
     * Update attachment
     */
    public function update($id, array $data)
    {
        $attachment = $this->repository->find($id);

        if (!$attachment) {
            return null;
        }

        if (isset($data['file'])) {
            // Delete old file
            $this->deleteFile($attachment->file_path);

            // Upload new file
            $file = $data['file'];
            $path = Storage::disk('public')->putFile('employee-attachments', $file);
            
            $data['file_path'] = $path;
            $data['file_name'] = $file->getClientOriginalName();
            $data['file_type'] = $file->getClientOriginalExtension();
            $data['file_size'] = $file->getSize();
            
            unset($data['file']);
        }

        return $this->repository->update($id, $data);
    }

    /**
     * Delete attachment with file
     */
    public function delete($id)
    {
        $attachment = $this->repository->find($id);

        if ($attachment && $attachment->file_path) {
            $this->deleteFile($attachment->file_path);
        }

        return $this->repository->delete($id);
    }

    /**
     * Delete file from storage
     */
    private function deleteFile($filePath)
    {
        try {
            Storage::disk('public')->delete($filePath);
        } catch (\Exception $e) {
            Log::warning('Failed to delete employee attachment file: ' . $filePath);
        }
    }
}
