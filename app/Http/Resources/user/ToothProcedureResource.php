<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ToothProcedureResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'procedures' => (object) $this->procedures,

            // ✅ اسم الدكتور
            'doctor_name' => optional($this->doctor)->name,

            // ✅ وقت الإنشاء
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}