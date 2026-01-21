<?php

namespace App\Modules\Employees\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class AssignMainPermissionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized
     */
    public function authorize()
    {
        return true; // Authorization handled by middleware
    }

    /**
     * Get validation rules
     */
    public function rules()
    {
        return [
            'employee_id' => 'required|exists:employees,id',
            'main_permission_id' => 'required|exists:main_permissions,id',
        ];
    }

    /**
     * Get validation messages
     */
    public function messages()
    {
        return [
            'employee_id.required' => 'الموظف مطلوب',
            'employee_id.exists' => 'الموظف المحدد غير موجود',
            'main_permission_id.required' => 'الصلاحية الرئيسية مطلوبة',
            'main_permission_id.exists' => 'الصلاحية الرئيسية المحددة غير موجودة',
        ];
    }

    /**
     * Handle failed validation
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
