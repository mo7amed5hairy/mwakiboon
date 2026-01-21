<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GlassesPrescription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id', 'patient_id', 'prescription_date', 'prescription_data'
    ];

    protected $casts = [
        'prescription_data' => 'array',
    ];
}