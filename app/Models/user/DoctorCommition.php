<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;

class DoctorCommition extends Model
{

    protected $fillable = [
        'doctor_id',
        'patient_id',
        'type',
        'item_name',
        'price',
        'commition_amount',
        'employee_commition',
    ];

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

  
}
