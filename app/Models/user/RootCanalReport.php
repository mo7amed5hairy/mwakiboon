<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RootCanalReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'Sunni_pulp_cases',
        'measurements',
        'options',
        'dropdowns'
    ];

    protected $casts = [
        'measurements' => 'array',
        'options' => 'array',
        'dropdowns' => 'array'
    ];


    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}
