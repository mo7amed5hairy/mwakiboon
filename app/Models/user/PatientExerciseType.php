<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use App\Models\user\ExerciseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientExerciseType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'exercise_type_id',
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
        return $this->belongsTo(ExerciseType::class);
    }
}