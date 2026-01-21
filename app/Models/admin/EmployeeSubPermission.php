<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeSubPermission extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'sub_permission_id',
        'employee_id',
        'clinic_id',
        'status',
    ];  

    // العَلاقات
    public function subPermission()
    {
        return $this->belongsTo(SubPermission::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}