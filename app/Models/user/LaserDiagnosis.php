<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaserDiagnosis extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'diagnosis_data',
    ];

    protected $casts = [
        'diagnosis_data' => 'array',
    ];
}


