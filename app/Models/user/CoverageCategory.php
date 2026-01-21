<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CoverageCategory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'clinic_id',
        'name',
        'coverage_percentage',
    ];

    public function company() {
        return $this->belongsTo(InsuranceCompany::class);
    }

        public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}