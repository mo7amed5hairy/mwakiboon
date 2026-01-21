<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientPrescriptionResource extends JsonResource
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
            // 'clinic' => $this->clinic?->clinic_name,

            'patient' => $this->patient?->patient_name,
            'doctor' => $this->patient?->doctor?->name, 
           'specilization' => $this->doctor?->apiMainSpecilization?->specilization_name,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'items' => PatientPrescriptionItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
