<?php

namespace App\Modules\Employees\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeSalary extends Model
{
    use SoftDeletes;

    protected $table = 'employee_salaries';

    protected $fillable = [
        'employee_id',
        'clinic_id',
        'basic_salary',
        'bonus',
        'deductions',
        'commission_percentage',
        'salary_date',
        'is_active',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'bonus' => 'decimal:2',
        'deductions' => 'decimal:2',
        'commission_percentage' => 'decimal:2',
        'salary_date' => 'date',
        'is_active' => 'boolean',
    ];

    protected $dates = ['deleted_at'];

    /**
     * Get the employee
     */
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Get the clinic
     */
    public function clinic()
    {
        return $this->belongsTo(\App\Models\user\Clinic::class);
    }

    /**
     * Get total salary (basic + bonus - deductions)
     */
    public function getTotalSalaryAttribute()
    {
        return $this->basic_salary + $this->bonus - $this->deductions;
    }
}
