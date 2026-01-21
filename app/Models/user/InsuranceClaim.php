<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceClaim extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id', 'patient_id', 'patient_invoice_id', 'company_id', 'claim_date',
        'amount', 'status', 'response_date', 'response_notes',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }
    
        public function patientInvoice()
    {
        return $this->belongsTo(PatientInvoice::class, 'patient_invoice_id');
    }

}


