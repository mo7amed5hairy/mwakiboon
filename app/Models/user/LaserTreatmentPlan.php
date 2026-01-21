<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LaserTreatmentPlan extends Model
{
     use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
    ];
}
