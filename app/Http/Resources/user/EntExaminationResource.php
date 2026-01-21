<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntExaminationResource extends JsonResource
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
            // 'doctor_name' => $this->doctor?->name,
            'created_at' => $this->created_at->toDateTimeString(),
            ...$this->ent_data, // يفك الأوبجكت بنفس الشكل اللي دخل بيه من غير ما يغير أي أسماء
        ];
    }
}
