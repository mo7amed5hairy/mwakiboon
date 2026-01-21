<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientInvoice extends Model
{

    use SoftDeletes;

    protected $fillable = [
    'patient_id',
    'invoice_no',
    'clinic_id',
    'total_price',
    'payment_method',
    'payment_status',
    'tax',
    'discount',
    'paid_amount',
    'after_discount',
    'remaining_amount',
    'status'
   ];


    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function items()
    {
        return $this->hasMany(PatientInvoiceItem::class);
    }

    
}


