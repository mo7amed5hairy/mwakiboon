<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Resources\Json\JsonResource;

class PatientResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_name' => $this->patient_name,
            'clinic' => $this->clinic?->name,
            'gender' => $this->gender,
            'mobile' => $this->mobile,
            'whatsapp' => $this->whatsapp,
            'patient_age' => $this->patient_age,
            'doctor' => $this->doctor?->name,
            'referred_from' => $this->referred_from,
            'payment_method' => $this->payment_method,
            'insurance_company' => $this->insuranceCompany?->name,
            'coverage_category' => $this->coverageCategory?->name,
            'added_by' => $this->addedBy?->name,
            'created_at' => $this->created_at,
        ];
    }
}