<?php

namespace App\Models\user;


use App\Models\user\Bed;
use App\Models\admin\Clinic;
use App\Models\user\Patient;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientBooking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id', 'patient_id','procedure_id', 'bed_id', 'doctor_id',
        'booking_date', 'time_from', 'time_to', 'status'
    ];

    public function clinic() {
        return $this->belongsTo(Clinic::class);
    }

    public function patient() {
        return $this->belongsTo(Patient::class);
    }

    public function bed() {
        return $this->belongsTo(Bed::class);
    }

    public function doctor() {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }

    public function procedure() {
        return $this->belongsTo(ClinicProcedure::class);
    }
}
