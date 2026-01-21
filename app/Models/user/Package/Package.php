<?php

namespace App\Models\user\Package;

use App\Models\admin\Clinic;
use App\Models\admin\ClinicsSpecilization;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = [
        'package_name',
        'number_of_sessions',
        'price',
        'clinic_specialization_id',
        'note',
        'clinic_id',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function specialization()
    {
        return $this->belongsTo(ClinicsSpecilization::class, 'clinic_specialization_id');
    }

    public function scopeForClinic($query, $clinicId)
    {
        return $query->where('clinic_id', $clinicId);
    }
}
