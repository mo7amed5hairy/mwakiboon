<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClinicLab extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'lab_name',
        'phone_number',
        'email',
    ];

        public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

        public function tests()
    {
        return $this->hasMany(ClinicTest::class, 'clinic_lab_id');
    }


}

