<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicPatientCredential extends Model
{
    protected $table = 'clinic_patient_credentials';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'credential_id',
    ];

    public function credential()
    {
        return $this->belongsTo(PatientCredential::class, 'credential_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }
}
