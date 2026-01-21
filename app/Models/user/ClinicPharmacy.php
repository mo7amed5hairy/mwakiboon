<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicPharmacy extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id', 'pharmacy_name', 'phone'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}

