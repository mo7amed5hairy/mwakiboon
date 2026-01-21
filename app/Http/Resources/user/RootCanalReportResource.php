<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RootCanalReportResource extends JsonResource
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
            'Sunni_pulp_cases' => $this->Sunni_pulp_cases,
            'measurements' => $this->measurements,
            'options' => $this->options,
            'dropdowns' => $this->dropdowns,
            'doctor_name' => optional($this->doctor)->name,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
