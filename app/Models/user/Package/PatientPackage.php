<?php

namespace App\Models\user\Package;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use Illuminate\Database\Eloquent\Model;

class PatientPackage extends Model
{
    protected $table = 'patients_package';
    protected $fillable = [
        'package_name',
        'number_of_sessions',
        'price',
        'package_id',
        'patient_id',
        'clinic_id',
    ];
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }
    
    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function patientsPackageDetails()
    {
        return $this->hasMany(PatientsPackageDetail::class, 'patients_package_id');
    }
}
