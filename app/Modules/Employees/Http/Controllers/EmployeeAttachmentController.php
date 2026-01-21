<?php

namespace App\Modules\Employees\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Traits\ApiResponse;
use App\Modules\Employees\Services\EmployeeAttachmentService;
use App\Modules\Employees\Resources\EmployeeAttachmentResource;

class EmployeeAttachmentController extends Controller
{
    use ApiResponse;

    protected $service;

    public function __construct(EmployeeAttachmentService $service)
    {
        $this->service = $service;
    }

    /**
     * Get all employee attachments
     */
    public function index()
    {
        try {
            $attachments = $this->service->getAll();
            
            return $this->success(
                EmployeeAttachmentResource::collection($attachments),
                trans('employees.messages.attachment.retrieved')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Create new attachment
     */
    public function store(\App\Modules\Employees\Http\Requests\StoreEmployeeAttachmentRequest $request)
    {
        try {
            $attachment = $this->service->create($request->validated());
            
            return $this->created(
                new EmployeeAttachmentResource($attachment),
                trans('employees.messages.attachment.created_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Get single attachment
     */
    public function show($id)
    {
        try {
            $attachment = $this->service->getById($id);
            
            if (!$attachment) {
                return $this->notFound(
                    trans('employees.messages.attachment.not_found')
                );
            }

            return $this->success(new EmployeeAttachmentResource($attachment));
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Update attachment
     */
    public function update(\App\Modules\Employees\Http\Requests\UpdateEmployeeAttachmentRequest $request, $id)
    {
        try {
            $attachment = $this->service->update($id, $request->validated());
            
            if (!$attachment) {
                return $this->notFound(
                    trans('employees.messages.attachment.not_found')
                );
            }

            return $this->updated(
                new EmployeeAttachmentResource($attachment),
                trans('employees.messages.attachment.updated_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }

    /**
     * Delete attachment
     */
    public function destroy($id)
    {
        try {
            $attachment = $this->service->getById($id);
            
            if (!$attachment) {
                return $this->notFound(
                    trans('employees.messages.attachment.not_found')
                );
            }

            $this->service->delete($id);
            
            return $this->deleted(
                trans('employees.messages.attachment.deleted_successfully')
            );
        } catch (\Exception $e) {
            return $this->error($e->getMessage(), 500);
        }
    }
}
