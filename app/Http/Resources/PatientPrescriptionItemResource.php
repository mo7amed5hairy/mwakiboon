<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientPrescriptionItemResource extends JsonResource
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
                        'medication_id' => $this->medicine_id,
            'medication_dose_id' => $this->medication_dose_id,
            'medicine' => $this->medicine?->medication_name,
            'dose' => $this->dose?->dose_name,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
