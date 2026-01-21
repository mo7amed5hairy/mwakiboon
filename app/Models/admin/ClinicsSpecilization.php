<?php

namespace App\Models\admin;

use App\Models\admin\Clinic;
use App\Models\admin\MainSpecilization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClinicsSpecilization extends Model
{

        use HasFactory, SoftDeletes; // أضف SoftDeletes هنا


    protected $fillable = [
        'main_specilization_id',
        'clinic_specilization_name',
        'clinic_id',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }



        public function main_specilization()
        {
            return $this->belongsTo(MainSpecilization::class, 'main_specilization_id');
        }

}
