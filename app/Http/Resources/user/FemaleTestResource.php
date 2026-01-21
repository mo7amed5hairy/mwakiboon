<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FemaleTestResource extends JsonResource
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
            'name' => $this->name,
            'test_type' => $this->test_type === 'Pregnancy_Follow_up' ? 'Pregnancy_Follow_up' : 'Gynecology',
            'clinic_name' => $this->clinic?->clinic_name,
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
        ];
    }
}
