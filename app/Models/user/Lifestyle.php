<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lifestyle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'activityLevel',
        'exerciseFrequency',
        'exerciseTypes',
        'sleepHours',
        'sleepQuality',
        'stressLevel',
        'smokingStatus',
        'alcoholConsumption',
        'waterIntake',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function exerciseType()
    {
        return $this->belongsTo(ExerciseType::class, 'exerciseTypes');
    }
}