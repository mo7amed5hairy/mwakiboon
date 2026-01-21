<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalTherapyPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'diagnosis_id',
        'procedure_id',
        'session_count',
        'frequency',
        'start_date',
        'notes',
    ];



    public function diagnosis()
    {
        return $this->belongsTo(PhysicalTherapyDiagnosis::class, 'diagnosis_id');
    }

    public function procedure()
    {
        return $this->belongsTo(PhysicalTherapyEntry::class, 'procedure_id');
    }

    public function sessions()
    {
        return $this->hasMany(PhysicalTherapySession::class, 'plan_id');
    }

    // app/Models/user/PhysicalTherapyPlan.php

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
