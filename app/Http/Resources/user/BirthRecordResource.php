<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BirthRecordResource extends JsonResource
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
            'clinic_id' => $this->clinic_id,
            'doctor_name' => optional($this->doctor)->name,
            'patient_id' => $this->patient_id,
            'MedicalRecommendation' => $this->MedicalRecommendation,
            'birth_data' => $this->birth_data,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
