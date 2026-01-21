<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceResponse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id', 'claim_id', 'status', 'notes'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function claim()
    {
        return $this->belongsTo(InsuranceClaim::class);
    }
}

