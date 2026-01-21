<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InternalMedicineRecordResource extends JsonResource
{
    public function toArray($request)
    {
        return array_merge([
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'created_at' => $this->created_at->toDateTimeString(),
             'doctor_name' => optional($this->doctor)->name,

        ], $this->record_data ?? []);
    }
}