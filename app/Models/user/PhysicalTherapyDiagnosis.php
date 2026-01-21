<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalTherapyDiagnosis extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'physicalParts',
        'DangerOffalling',
        'PainLevel',
        'Disease',
        'TreatmentPlan',
    ];

    protected $casts = [
        'physicalParts' => 'array',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function painLevelEntry()
    {
        return $this->belongsTo(PhysicalTherapyEntry::class, 'PainLevel');
    }

    public function treatmentPlanEntry()
    {
        return $this->belongsTo(PhysicalTherapyEntry::class, 'TreatmentPlan');
    }
}