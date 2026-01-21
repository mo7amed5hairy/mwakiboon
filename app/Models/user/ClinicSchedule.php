<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClinicSchedule extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'day',
        'work_status',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}





