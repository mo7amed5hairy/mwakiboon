<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;

class DailyClosure extends Model
{
    public $table = 'daily_closings';
    protected $fillable = [
        'clinic_id',
        'employee_id',
        'amount_required',
        'amount_collected',
        'closing_date',
    ];

    protected $casts = [
        'closing_date' => 'datetime',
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



