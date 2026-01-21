<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SupplierInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'invoice_no',
        'clinic_id',
        'invoice_total_price',
        'supplier_id'
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }


    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function supplier_invoice_items()
    {
        return $this->hasMany(SupplierInvoiceItem::class, 'supplier_invoice_id');
    }


    public function payments()
    {
        return $this->hasMany(SupplierInvoicePayment::class, 'invoice_id');
    }
    
}
