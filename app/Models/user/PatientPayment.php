<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;

class PatientPayment extends Model
{

    protected $fillable = [
    'inv_id',
    'patient_id',
    'clinic_id',
    'paid_amount',
    'reciever_id',
];

    public function invoice()
    {
        return $this->belongsTo(PatientInvoice::class, 'inv_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function receiver()
    {
        return $this->belongsTo(Employee::class, 'reciever_id');
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
