<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InsurancePrice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'company_id',
        'item_type',
        'item_id',
        'special_price',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class, 'company_id');
    }
}