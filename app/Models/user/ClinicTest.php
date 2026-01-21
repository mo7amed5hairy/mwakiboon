<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicTest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'clinic_lab_id',
        'test_name',
        'cost',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function clinicLab()
    {
        return $this->belongsTo(ClinicLab::class, 'clinic_lab_id');
    }
}


