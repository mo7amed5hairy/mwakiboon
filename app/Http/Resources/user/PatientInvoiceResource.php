<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\user\PatientInvoiceItemResource;

class PatientInvoiceResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'invoice_no' => $this->invoice_no,
            'clinic' => $this->clinic?->clinic_name,
            'patient' => $this->patient?->patient_name,
            'doctor' => $this->patient?->doctor?->name,
            'payment_method' => $this->payment_method,
            'taxPercentage' => $this->tax,
            'discount' => $this->discount,
            'paid_amount' => $this->paid_amount,
            'remaining_amount' => $this->remaining_amount,
            'total_price' => $this->total_price,
            'created_at' => $this->created_at,
            'items' => PatientInvoiceItemResource::collection($this->items),
        ];
    }
}
