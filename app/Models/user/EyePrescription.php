<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EyePrescription extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'patient_id',
        'refraction_data'
    ];
    
     // لو الـ primary key اسمه id (افتراضي)، يبقى:
    protected $primaryKey = 'id';

    // لو الـ id عندك Auto Increment لازم ده يبقى true
    public $incrementing = true;

    // ولازم نوعه integer
    protected $keyType = 'int';

    protected $casts = [
        'refraction_data' => 'array',
    ];

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}
