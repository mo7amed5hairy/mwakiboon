<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EyeVisionDiagnosis extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'vision_data',
        'eom',
        'coverUncover',
        'tbut',
        'diagnosis',
    ];

    protected $casts = [
        'vision_data' => 'array',
    ];
}