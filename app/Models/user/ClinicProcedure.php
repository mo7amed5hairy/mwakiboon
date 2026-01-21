<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use App\Models\admin\ClinicsSpecilization;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicProcedure extends Model
{

    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'procedure_name',
        'clinic_specialization_id',
        'service_type',
        'price',
    ];

    public function clinicSpecialization()
    {
        return $this->belongsTo(ClinicsSpecilization::class, 'clinic_specialization_id');
    }
}
