<?php

namespace App\Modules\Employees\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeMainPermission extends Model
{
    use SoftDeletes;

    protected $table = 'employee_main_permissions';

    protected $fillable = [
        'employee_id',
        'main_permission_id',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the employee that owns this permission
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the main permission
     */
    public function mainPermission()
    {
        return $this->belongsTo(\App\Models\admin\MainPermission::class, 'main_permission_id');
    }
}
