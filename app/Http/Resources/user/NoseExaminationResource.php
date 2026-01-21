<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NoseExaminationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'sneezing' => $this->sneezing,
            'itching' => $this->itching,
            'congestion' => $this->congestion,
            'runny' => $this->runny,
            'notes' => $this->notes,
        ];
    }
}
