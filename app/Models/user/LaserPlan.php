<?php

namespace App\Models\user;

use App\Models\user\ClinicProcedure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaserPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'laser_type_id',
        'laser_treatment_plan_id',
        'session_count',
        'frequency',
        'start_date',
        'notes',
        'diagnosis_id',
        'wavelength',           // الطول الموجي
        'energy_intensity',     // شدة الطاقة (جول/سم²)
        'pulse_width',          // عرض النبضة (مللي ثانية)
        'spot_size',            // حجم البقعة (مم)
        'cooling_settings',     // إعدادات التبريد
    ];



    public function procedure()
    {
        return $this->belongsTo(ClinicProcedure::class, 'procedure_id');
    }
    public function laser_types()
    {
        return $this->belongsTo(LaserType::class, 'laser_type_id');
    }

    public function laser_treatment_plan()
    {
        return $this->belongsTo(LaserTreatmentPlan::class, 'laser_treatment_plan_id');
    }

    public function sessions()
    {
        return $this->hasMany(LaserSession::class, 'plan_id');
    }

    // app/Models/user/PhysicalTherapyPlan.php

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
