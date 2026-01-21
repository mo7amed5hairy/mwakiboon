<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InsuranceIncome extends Model
{
    use SoftDeletes;

    protected $table = 'insurance_income';

    protected $fillable = [
        'clinic_id',
        'company_id',
        'claim_id',
        'amount_received',
        'received_date',
        'reference_number',
        'payment_method',
        'supplier_name',   // ✅ جديد
        'receiver_name'    // ✅ جديد
    ];


    // علاقات
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function company()
    {
        return $this->belongsTo(InsuranceCompany::class);
    }

    public function claim()
    {
        return $this->belongsTo(InsuranceClaim::class);
    }

    public function payment_method()
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method');
    }
}
