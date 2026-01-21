<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GynecologyRecordResource extends JsonResource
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
            'doctor_id' => $this->doctor_id,
            'doctor_name' => optional($this->doctor)->name,
            'patient_id' => $this->patient_id,
            'case_data' => $this->case_data,
            'created_at' => $this->created_at->toDateTimeString()
        ];
    }
}
