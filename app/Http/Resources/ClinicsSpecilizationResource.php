<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicsSpecilizationResource extends JsonResource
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
            'clinic_specilization_name' => $this->clinic_specilization_name,
            'clinic_name' => $this->clinic?->clinic_name,
            'main_specilization_name' => $this->main_specilization?->specilization_name,
            'created_at' => $this->created_at,
        ];
    }
}
