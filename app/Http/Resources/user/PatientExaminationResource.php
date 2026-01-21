<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientExaminationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'clinic_id' => $this->clinic_id,
            'allergy' => $this->allergy,
            'chiefComplain' => $this->chiefComplain,
            'currentMedication' => $this->currentMedication,
            'familyHistory' => $this->familyHistory,
            'medicalHistory' => $this->medicalHistory,
            'ophthalmicHx' => $this->ophthalmicHx,
            'other' => $this->other,
            'created_at' => $this->created_at,
        ];
    }
}
