<?php

namespace App\Models\user;

use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InternalMedicineRecord extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'doctor_id',
        'patient_id',
        'record_data',
    ];

    protected $casts = [
        'record_data' => 'array',
    ];

    // App\Models\user\InternalMedicineRecord.php

    public function doctor()
    {
        return $this->belongsTo(Employee::class, 'doctor_id');
    }
}
