<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Resources\Json\JsonResource;

class EyePrescriptionResource extends JsonResource
{
//   public function toArray($request)
//     {
//         return array_merge(
//             [
//                 'id' => $this->id,
//                 'patient_id' => $this->patient_id,
//                 'doctor_name' => optional($this->doctor)->name,
//                 'created_at' => $this->created_at->toDateTimeString()
//             ],
//             $this->refraction_data ?? []
//         );
//     }
    
    public function toArray($request)
{
    // نتأكد إن refraction_data Array
    $refraction = $this->refraction_data;
    if (is_string($refraction)) {
        $refraction = json_decode($refraction, true);
    }

    // لو فيه id جوا refraction_data نشيله
    if (is_array($refraction) && array_key_exists('id', $refraction)) {
        unset($refraction['id']);
    }

    return [
        'id' => $this->id,  // ده الـ AUTO_INCREMENT من الجدول نفسه
        'patient_id' => $this->patient_id,
        'doctor_name' => optional($this->doctor)->name,
        'created_at' => $this->created_at ? $this->created_at->toDateTimeString() : null,
    ] + ($refraction ?? []); // هنا دمج refraction_data من غير ما يكون فيه id
}
}