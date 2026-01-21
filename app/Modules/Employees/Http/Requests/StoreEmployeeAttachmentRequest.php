<?php

namespace App\Modules\Employees\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreEmployeeAttachmentRequest extends FormRequest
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
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'description' => 'nullable|string|max:500',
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
            'file.required' => 'الملف مطلوب',
            'file.file' => 'يجب أن يكون المدخل ملفاً',
            'file.mimes' => 'صيغة الملف غير مدعومة',
            'file.max' => 'حجم الملف يجب ألا يتجاوز 5MB',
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
