<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GlassesPrescriptionResource extends JsonResource
{
    public function toArray($request)
    {
        return $this->prescription_data;
    }
}
