<?php

namespace App\Models;

use App\Models\ClinicPatientCredential;
use App\Models\user\Patient;
use App\Models\admin\Clinic;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class PatientCredential extends Authenticatable
{
       use HasApiTokens, Notifiable;

    protected $fillable = ['mobile', 'password'];

    protected $hidden = ['password'];
    
    
    
    public function clinicRelation()
    {
        return $this->hasOne(ClinicPatientCredential::class, 'credential_id');
    }
    
    // public function patient()
    // {
    //     return $this->hasOneThrough(
    //         Patient::class,
    //         ClinicPatientCredential::class,
    //         'credential_id',
    //         'id',
    //         'id',
    //         'patient_id'
    //     );
    // }
    
    // public function clinic()
    // {
    //     return $this->hasOneThrough(
    //         Clinic::class,
    //         ClinicPatientCredential::class,
    //         'credential_id',
    //         'id',
    //         'id',
    //         'clinic_id'
    //     );
    // }
    
        // المريض (واحد فقط)
    public function patient()
    {
        return $this->belongsToMany(
            Patient::class,
            'clinic_patient_credentials',
            'credential_id',
            'patient_id'
        )->distinct();
    }

    // العيادات (متعددة)
    public function clinics()
    {
        return $this->belongsToMany(
            Clinic::class,
            'clinic_patient_credentials',
            'credential_id',
            'clinic_id'
        );
    }

}
