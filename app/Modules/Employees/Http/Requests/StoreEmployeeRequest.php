<?php

namespace App\Modules\Employees\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreEmployeeRequest extends FormRequest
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
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|unique:employees,email',
            'phone' => 'required|numeric|min:8',
            'clinic_id' => 'required|exists:clinics,id',
            'is_doctor' => 'boolean',
            'is_admin' => 'boolean',
            'specialization_id' => 'nullable|exists:main_specilizations,id',
            'department_id' => 'nullable|exists:main_departments,id',
            'hire_date' => 'nullable|date',
            'salary' => 'nullable|numeric|min:0',
            'profile_image' => 'nullable|image|max:2048',
        ];
    }

    /**
     * Get validation messages
     */
    public function messages()
    {
        return trans('employees.validation.employee');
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
