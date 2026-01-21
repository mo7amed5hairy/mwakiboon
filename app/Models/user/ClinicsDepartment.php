<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use App\Models\admin\MainDepartment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClinicsDepartment extends Model
{
        use HasFactory, SoftDeletes;

    protected $fillable = [
        'main_department_id',
        'clinic_department_name',
        'clinic_id',
        'added_by',
    ];

 public function mainDepartment()
{
    return $this->belongsTo(MainDepartment::class,'main_department_id');
}

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(Employee::class, 'added_by');
    }
}


