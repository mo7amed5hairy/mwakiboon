<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OldGlassDistance extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'eye_prescription_id',
        'eye',
        'sphere',
        'cylinder',
        'axis',
        'va',
        'ph',
          'ou',

    ];

    public function eyePrescription()
    {
        return $this->belongsTo(EyePrescription::class);
    }
}