<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildVaccination extends Model
{
       use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'clinic_vaccination_ids',
    ];

    protected $casts = [
        'clinic_vaccination_ids' => 'array',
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
