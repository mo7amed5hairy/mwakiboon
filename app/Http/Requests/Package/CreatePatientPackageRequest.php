<?php

namespace App\Http\Requests\Package;

use Illuminate\Foundation\Http\FormRequest;

class CreatePatientPackageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'package_id' => 'required|exists:packages,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id'  => 'required|exists:employees,id'
        ];
    }

    public function messages(): array
    {
        return [
            'package_id.required' => 'الباقة مطلوبة.',
            'package_id.exists'   => 'الباقة المحددة غير موجودة.',

            'patient_id.required' => 'المريض مطلوب.',
            'patient_id.exists'   => 'المريض المحدد غير موجود.',


            'doctor_id.required' => 'الدكتوؤ مطلوب.',
            'doctor_id.exists'   => 'الدكتور المحدد غير موجود.',
        ];
    }
}
