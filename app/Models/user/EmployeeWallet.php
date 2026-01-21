<?php

namespace App\Models\user;


use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeWallet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'clinic_id',
        'closing_date',
        'opening_balance',
        'expected_amount',
        'received_amount',
        'closing_balance',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
