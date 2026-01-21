<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ToothImplant extends Model
{

    use  SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'doctor_id',
        'type_brand',
        'cement_options',
        'diameter_options',
        'length_options',
        'prosthesis_options',
        'abutment',
    ];

    // inside ToothImplant.php

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}
