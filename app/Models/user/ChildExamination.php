<?php

namespace App\Models\user;

use App\Models\user\Complaint;
use App\Models\user\Medication;
use App\Models\user\EarExamination;
use App\Models\user\MedicationDose;
use App\Models\user\NoseExamination;
use App\Models\user\ThroatExamination;
use App\Models\user\ChildFamilyHistory;
use App\Models\user\GeneralExamination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildExamination extends Model
{
    use SoftDeletes;

    protected $fillable = ['note', 'delivery', 'cdd', 'cdd_desc', 'patient_id', 'clinic_id', 'ChilderComplaintMapping', 'Allergy', 'MedicationsTaken'];

    public function noseExamination()
    {
        return $this->hasOne(NoseExamination::class);
    }

    public function earExamination()
    {
        return $this->hasOne(EarExamination::class);
    }

    public function throatExamination()
    {
        return $this->hasOne(ThroatExamination::class);
    }

    public function childFamilyHistory()
    {
        return $this->hasOne(ChildFamilyHistory::class);
    }

    public function generalExamination()
    {
        return $this->hasOne(GeneralExamination::class);
    }

    public function complaints()
    {
        return $this->belongsToMany(Complaint::class, 'child_examination_complaint');
    }

    public function allergies()
    {
        return $this->belongsToMany(MedicationDose::class, 'child_examination_allergy');
    }

    public function medications()
    {
        return $this->belongsToMany(Medication::class, 'child_examination_medications');
    }
}
