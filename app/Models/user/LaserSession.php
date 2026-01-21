<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use App\Models\user\LaserPlan;
use Illuminate\Database\Eloquent\Model;

class LaserSession extends Model
{

    protected $fillable = [
        'plan_id',
        'clinic_id',
        'patient_id',
        'patient_booking_id',
        'session_date',
        'status',
    ];

    protected $casts = [
        'session_date' => 'date',
        'status' => 'string',
    ];

    /**
     * العلاقة مع الخطة العلاجية
     */
    public function plan()
    {
        return $this->belongsTo(LaserPlan::class, 'plan_id');
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }

    public function patientBooking()
    {
        return $this->belongsTo(PatientBooking::class);
    }

    // public function physical_therapy_entries()
    // {
    //     return $this->belongsTo(PhysicalTherapyEntry::class);
    // }
}
