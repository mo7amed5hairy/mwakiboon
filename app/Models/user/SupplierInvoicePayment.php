<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierInvoicePayment extends Model
{

    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'invoice_id',
        'supplier_id',
        'payment_method',
        'Check_no',
        'paid_amount',
        'remaining_amount',
        'payment_status',
        'recipient_name',
    ];

    // العلاقات لو محتاجها
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function invoice()
    {
        return $this->belongsTo(SupplierInvoice::class, 'invoice_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
