<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'doctor_id','clinic_id', 'patient_id', 'procedure_id',
        'duration', 'date', 'start_time', 'end_time',
        'status', 'notes'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function procedure()
    {
        return $this->belongsTo(ClinicProcedure::class, 'procedure_id');
    }

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}


