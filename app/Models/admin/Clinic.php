<?php

namespace App\Models\admin;

use App\Models\user\ClinicsDepartment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Clinic extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_name',
        'logo',
        'description',
        'address',
        'landline',
        'mobile',
        'email',
        'slot_interval',
        'attachments',
        'currency_id',
    ];

    public function departments()
    {
        return $this->hasMany(ClinicsDepartment::class);
    }

    public function specializations()
    {
        return $this->hasMany(ClinicsSpecilization::class);
    }

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }

    public function getLogoAttribute($value)
    {
        return $value ? asset('storage/' . $value) : null;
    }
    
     public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}
