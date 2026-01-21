<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientProgram extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'title',
        'startDate',
        'endDate',
        'dailyWaterTarget',
        'breakfast',
        'lunch',
        'dinner',
        'snacks',
        'calories',
        'protein',
        'fat',
        'carbs',
        'fiber',
    ];

    protected $casts = [
        'breakfast' => 'array',
        'lunch' => 'array',
        'dinner' => 'array',
        'snacks' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function dailyProgress()
    {
        return $this->hasMany(PatientDailyProgress::class);
    }
}