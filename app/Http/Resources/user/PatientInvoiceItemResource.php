<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use App\Models\user\ClinicProcedure;
use Illuminate\Http\Resources\Json\JsonResource;


class PatientInvoiceItemResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_invoice_id' => $this->patient_invoice_id,
            'item_id' => $this->item_id,
            'source_id' => $this->source_id,
            'item_type' => $this->item_type,
            'item_name' => $this->getItemName($this->item_type, $this->item_id),
            'price' => $this->price,
            'qty' => $this->qty,
            'total_price' => $this->total,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'from_back' => true,

        ];
    }

    protected function getItemName($type, $id)
    {
        switch ($type) {
            case 'procedure':
                return ClinicProcedure::find($id)?->procedure_name ?? null;

            case 'test':
                return ClinicTest::find($id)?->test_name ?? null;

            case 'medicine':
            case 'medical_supplies':
                return MainStore::where('product_code', $id)->first()?->product_name ?? null;

            default:
                return null;
        }
    }
}
