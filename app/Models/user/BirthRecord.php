<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BirthRecord extends Model
{
    use SoftDeletes;
    
    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'patient_id',
        'MedicalRecommendation',
        'birth_data',
    ];

    protected $casts = [
        'birth_data' => 'array',
    ];

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}