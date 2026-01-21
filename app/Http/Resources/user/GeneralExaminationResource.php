<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GeneralExaminationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'head_size' => $this->head_size,
            'weight' => $this->weight,
            'height' => $this->height,
            'temperature' => $this->temperature,
            'oxygen_saturation' => $this->oxygen_saturation,
        ];
    }
}
