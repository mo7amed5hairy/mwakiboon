<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChildFamilyHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'chronic_disease' => $this->chronic_disease,
            'chronic_disease_desc' => $this->chronic_disease_desc,
            'allergies' => $this->allergies,
            'allergies_desc' => $this->allergies_desc,
            'genetic_diseases' => $this->genetic_diseases,
            'genetic_diseases_desc' => $this->genetic_diseases_desc,
            'notes' => $this->notes,
        ];
    }
}
