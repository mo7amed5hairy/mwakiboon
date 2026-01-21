<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EyeDiagnosis extends Model
{
    use SoftDeletes;

    protected $fillable = ['clinic_id', 'eye_input_type_id', 'diagnosis'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function eyeInputType()
    {
        return $this->belongsTo(EyeInputType::class);
    }
}


