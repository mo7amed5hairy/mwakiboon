<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DentalImplantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
//  public function toArray($request)
// {
//     return array_merge(
//         [
//             'id' => $this->id,
//             'patient_id' => $this->patient_id,
//             'doctor_name' => optional($this->doctor)->name,
//         ],
//         $this->implant_data ?? [],
//         [
//             'created_at' => $this->created_at->toDateTimeString(),
//         ]
//     );
// }

public function toArray($request)
{
    return [
        'id' => $this->id, // ✅ ID الجدول نفسه
        'patient_id' => $this->patient_id,
        'doctor_name' => optional($this->doctor)->name,
        'Zinc_Oxide' => $this->implant_data['Zinc_Oxide'] ?? null,
        'build_up_material' => $this->implant_data['build_up_material'] ?? null,
        'post_type' => $this->implant_data['post_type'] ?? null,
        'select_material_crown' => $this->implant_data['select_material_crown'] ?? null,
        'created_at' => $this->created_at,
    ];
}


}
