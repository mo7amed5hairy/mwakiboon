<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'supplier_name',
        'representative_name',
        'primary_phone',
        'secondary_phone',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function invoices()
    {
        return $this->hasMany(SupplierInvoice::class);
    }
}


