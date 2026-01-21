<?php

namespace App\Models\admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'department_id',
        'sub_store_id',
        'specilazation_id',
        'is_dr',
        'is_admin',
        'title',
        'name',
        'job',
        'gender',
        'commision',
        'address',
        'email',
        'mobile',
        'salary',
        'duty_start_date',
        'duty_end_date',
        'join_date',
        'nationality',
        'martial_status',
    ];


    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

        public function MainDepartment()
    {
        return $this->belongsTo(MainDepartment::class, 'department_id');
    }
    
        public function MainSpecilization()
    {
        return $this->belongsTo(MainSpecilization::class, 'specilazation_id'); // note spelling
    }

    public function apiMainSpecilization()
    {
        return $this->belongsTo(MainSpecilization::class, 'specilazation_id');
    }

    
        public function employeeMainPermissions()
    {
        return $this->hasMany(EmployeeMainPermission::class, 'employee_id');
    }
    
      public function user()
    {
        return $this->hasOne(User::class, 'employee_id');
    }
}
