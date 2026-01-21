<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientExamination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'allergy',
        'chiefComplain',
        'currentMedication',
        'familyHistory',
        'medicalHistory',
        'ophthalmicHx',
        'other'
    ];
}


