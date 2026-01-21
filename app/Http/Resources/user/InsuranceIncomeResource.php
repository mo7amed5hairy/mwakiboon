<?php

namespace App\Http\Resources\user;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Resources\Json\JsonResource;

class InsuranceIncomeResource extends JsonResource
{
    public function toArray($request)
    {
        // استعلام مباشر للحصول على اسم وسيلة الدفع
        $paymentMethodName = null;

        if ($this->payment_method) {
            $paymentMethodName = DB::table('payment_methods')
                ->where('id', $this->payment_method)
                ->value('name');
        }

        return [
            'id' => $this->id,
            'clinic_name' => $this->clinic->clinic_name ?? null,
            'company_name' => $this->company->name ?? null,
            'claim_id' => $this->claim_id,
            'amount_received' => $this->amount_received,
            'received_date' => $this->received_date,
            'reference_number' => $this->reference_number,
            'payment_method' => $paymentMethodName,
            'supplier_name' => $this->supplier_name,
            'receiver_name' => $this->receiver_name,
            'created_at' => $this->created_at,

        ];
    }
}
