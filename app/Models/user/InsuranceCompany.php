<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InsuranceCompany extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'name',
        'registration_number',
        'phone',
        'email',
        'address',
        'contact_person',
        'contact_phone',
        'notes',
        'default_percentage',

    ];

     public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}