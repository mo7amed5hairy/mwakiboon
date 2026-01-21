<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HrSalaryRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id', 'clinic_id', 'record_month', 'transaction_type','amount', 'notes'
    ];

  

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}