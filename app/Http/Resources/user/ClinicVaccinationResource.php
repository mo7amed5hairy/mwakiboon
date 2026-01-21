<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicVaccinationResource extends JsonResource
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
            'clinic_name' => $this->clinic->clinic_name ?? null,
            'vaccine_name' => $this->vaccine_name,
            'scheduled_age' => $this->scheduled_age,
            'created_at' => $this->created_at,
        ];
    }
}


