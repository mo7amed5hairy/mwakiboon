<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PhysicalTherapyEntry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'type',
        'name',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
