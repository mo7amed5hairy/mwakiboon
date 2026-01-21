<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use App\Models\admin\MainSpecilization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientPrescription extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'medication_dose_id',
        'medicine_id',
        'notes',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }


    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
    
    public function specilization()
    {
        return $this->belongsTo(MainSpecilization::class, 'specilazation_id');
    }

    public function medicationDose()
    {
        return $this->belongsTo(MedicationDose::class, 'medication_dose_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medication::class, 'medicine_id');
    }

    public function items()
    {
        return $this->hasMany(PatientPrescriptionItem::class, 'patient_prescription_id');
    }
}
