<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;

class PatientInvoiceItem extends Model
{
    protected $fillable = ['patient_invoice_id','doctor_id', 'item_id','source_id', 'item_type', 'price', 'qty', 'total'];

    public function invoice()
    {
        return $this->belongsTo(PatientInvoice::class, 'patient_invoice_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}