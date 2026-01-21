<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EyeInputType extends Model
{
    use SoftDeletes;

    protected $fillable = ['clinic_id', 'type'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function EyeDiagnosis()
    {
        return $this->hasMany(EyeDiagnosis::class);
    }
}


