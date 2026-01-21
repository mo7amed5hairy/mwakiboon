<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientBookingResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            // 'clinic' => $this->clinic->clinic_name ?? null,
            'patient' => $this->patient->patient_name ?? null,
            'booking_date' => $this->booking_date,
            'time_from' => $this->time_from,
            'time_to' => $this->time_to,
            'doctor' => $this->doctor->name ?? null,
            // 'room' => $this->bed->room_id ?? null,
            // 'bed_no' => $this->bed->bed_no ?? null,
            // 'procedure' => $this->procedure->procedure_name ?? null,
            'status' => $this->status ?? 'pending',

        ];
    }
}
