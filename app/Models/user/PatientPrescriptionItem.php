<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientPrescriptionItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_prescription_id',
        'medicine_id',
        'medication_dose_id',
        'notes',
    ];

    public function prescription()
    {
        return $this->belongsTo(PatientPrescription::class, 'patient_prescription_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medication::class, 'medicine_id');
    }

    public function dose()
    {
        return $this->belongsTo(MedicationDose::class, 'medication_dose_id');
    }


}
