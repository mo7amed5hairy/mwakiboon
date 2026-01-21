<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Medication extends Model
{
    use SoftDeletes;

    protected $fillable = ['clinic_id', 'medication_name'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}


