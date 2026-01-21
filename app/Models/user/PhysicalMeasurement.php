<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalMeasurement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'height',
        'weight',
        'bodyFatPercentage',
        'muscleMass',
        'waistCircumference',
        'hipCircumference',
        'bloodPressureSystolic',
        'bloodPressureDiastolic',
        'restingHeartRate',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}