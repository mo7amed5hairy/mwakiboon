<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceCompanyAttachment extends Model
{
    use SoftDeletes;

    protected $table = 'company_attachments';

    protected $fillable = [
        'clinic_id',
        'company_id',
        'title',
        'attachment',
    ];

    // علاقات اختيارية لو هتستخدمها
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }
}