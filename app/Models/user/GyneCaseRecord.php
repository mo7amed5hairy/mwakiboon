<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class GyneCaseRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'case_data'
    ];

    protected $casts = [
        'case_data' => 'array',
    ];

     public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
    
}




