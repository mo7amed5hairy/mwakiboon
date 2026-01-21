<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HrSalaryRecordResource extends JsonResource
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
            'employee_name' => $this->employee->name ?? null,
            'amount' => $this->amount,
            'record_month' => $this->record_month,
            'transaction_type' => $this->transaction_type,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
