<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ToothImplantResource extends JsonResource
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
            'doctor_id' => $this->doctor_id,
            'doctor_name' => optional($this->doctor)->name,
            'type_brand' => $this->type_brand,
            'cement_options' => $this->cement_options,
            'diameter_options' => $this->diameter_options,
            'length_options' => $this->length_options,
            'prosthesis_options' => $this->prosthesis_options,
            'abutment' => $this->abutment,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
