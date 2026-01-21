<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientDailyProgress extends Model
{
    use SoftDeletes;

    protected $table = 'patient_daily_progresses';

    protected $fillable = [
        'patient_program_id',
        'patient_id',
        'date',
        'breakfast',
        'lunch',
        'dinner',
        'snacks',
        'water_cups'
    ];

    protected $casts = [
        'breakfast' => 'array',
        'lunch' => 'array',
        'dinner' => 'array',
        'snacks' => 'array',
        'date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function program()
    {
        return $this->belongsTo(PatientProgram::class, 'patient_program_id');
    }
}