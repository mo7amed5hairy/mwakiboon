<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMainPermission extends Model
{
    use SoftDeletes;

    public $timestamps = true;

    protected $fillable = [
        'permission_id',
        'employee_id',
        'clinic_id',
        'status',
    ];

    // العلاقات
    public function permission()
    {
        return $this->belongsTo(MainPermission::class, 'permission_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }
}