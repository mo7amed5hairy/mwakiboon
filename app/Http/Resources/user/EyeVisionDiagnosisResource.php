<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EyeVisionDiagnosisResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        $vision = $this->vision_data ?? [];

        return [
            'patient_id' => $this->patient_id,
               'id' => $this->id,
               'od' => (object) ($vision['od'] ?? []),
               'os' => (object) ($vision['os'] ?? []),
               'notes' => (object) ($vision['notes'] ?? []),
               'eom' => $this->eom,
               'coverUncover' => $this->coverUncover,
               'tbut' => $this->tbut,
               'diagnosis' => $this->diagnosis,
               'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}


