<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Patient extends Model
{
    use SoftDeletes,Notifiable;

       protected $fillable = [
        'patient_name', 'clinic_id', 'gender', 'dob', 'mobile', 'whatsapp',
        'patient_age', 'doctor_id', 'referred_from', 'payment_method',
        'insurance_company_id', 'coverage_category_id', 'added_by','insurance_card_number'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }

    public function insuranceCompany()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }

    public function coverageCategory()
    {
        return $this->belongsTo(CoverageCategory::class);
    }

    public function useraddedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

        public function medicalConditions()
    {
        return $this->belongsToMany(MedicalCondition::class, 'medical_condition_patient');
    }

}


