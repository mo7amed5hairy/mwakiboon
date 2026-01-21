<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;

class GynecologyRecord extends Model
{
    protected $fillable = ['clinic_id', 'doctor_id', 'patient_id', 'case_data'];

    protected $casts = [
        'case_data' => 'array'
    ];

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}
