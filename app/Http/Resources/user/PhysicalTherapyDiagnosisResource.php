<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PhysicalTherapyDiagnosisResource extends JsonResource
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
            'patient_id' => $this->patient_id,
            'physicalParts' => $this->physicalParts,
            'DangerOffalling' => $this->DangerOffalling,
            'PainLevel' => $this->PainLevel,
            'Disease' => $this->Disease,
            'TreatmentPlan' => $this->TreatmentPlan,
            'created_at' => $this->created_at

        ];
    }
}
