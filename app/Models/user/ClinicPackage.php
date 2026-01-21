<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicPackage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'name',
        'sessions_count',
        'price',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}


