<?php

namespace App\Http\Requests\Package;

use Illuminate\Foundation\Http\FormRequest;

class PackageRequest extends FormRequest
{
    public function rules(): array
    {
        $packageId = $this->route('package'); 

        return [
            'package_name' => ['required','string','max:255','unique:packages,package_name,' . $packageId, ],
            'number_of_sessions' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'clinic_specialization_id' => 'required|exists:clinics_specilizations,id',
            'note' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'package_name.required' => 'اسم الباقة مطلوب.',
            'package_name.string' => 'اسم الباقة يجب أن يكون نصًا.',
            'package_name.max' => 'اسم الباقة لا يجب أن يتجاوز 255 حرفًا.',
            'package_name.unique' => 'اسم الباقة مستخدم بالفعل.',

            'number_of_sessions.required' => 'عدد الجلسات مطلوب.',
            'number_of_sessions.integer' => 'عدد الجلسات يجب أن يكون رقمًا صحيحًا.',
            'number_of_sessions.min' => 'عدد الجلسات يجب أن تكون على الأقل جلسة واحدة.',

            'price.required' => 'سعر الباقة مطلوب.',
            'price.numeric' => 'السعر يجب أن يكون رقمًا.',
            'price.min' => 'السعر يجب أن يكون رقمًا موجبًا.',

            'clinic_specialization_id.required' => 'تخصص العيادة مطلوب.',
            'clinic_specialization_id.exists' => 'التخصص المحدد غير موجود.',

            'note.string' => 'الملاحظات يجب أن تكون نصًا.',
        ];
    }
}
