<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicalCondition extends Model
{
    use SoftDeletes;

    protected $fillable = ['condition_name'];

        public function patients()
    {
        return $this->belongsToMany(Patient::class, 'medical_condition_patient');
    }

}


