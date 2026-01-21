<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;

class EyeVasc extends Model
{
    protected $fillable = ['eye_prescription_id', 'eye', 'value'];

    public function eyePrescription()
    {
        return $this->belongsTo(EyePrescription::class);
    }
}
