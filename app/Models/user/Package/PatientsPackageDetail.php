<?php

namespace App\Models\user\Package;
use Illuminate\Database\Eloquent\Model;

class PatientsPackageDetail extends Model
{
    protected $table = 'patients_package_details';
    protected $fillable = [
        'check_in',
        'check_out',
        'status',
        'patients_package_id',
    ];


    public function patientPackage()
    {
        return $this->belongsTo(PatientPackage::class, 'patients_package_id');
    }
}
