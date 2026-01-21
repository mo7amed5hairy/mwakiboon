<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalHistory extends Model
{
    use SoftDeletes;

    protected $table = 'medical_history';

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'medicalConditions',
        'currentMedications',
        'allergies',
        'foodIntolerances',
        'previousSurgeries',
        'familyHistory',
    ];

    protected $casts = [
        'medicalConditions' => 'array',
        'currentMedications' => 'array',
        'allergies' => 'array',
        'foodIntolerances' => 'array',
        'previousSurgeries' => 'array',
        'familyHistory' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}