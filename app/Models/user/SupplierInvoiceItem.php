<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SupplierInvoiceItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'supplier_invoice_items';

    protected $fillable = [
        'supplier_invoice_id',
        'category_id',
        'product_status',
        'product_name',
        'product_code',
        'quantity',
        'purchase_price',
        'sale_price',
        'total_purchase_price',
        'min_stock',
        'expiration_date',
    ];

    // لو حابب تربط العنصر بالفاتورة
    public function invoice()
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

       public function category()
    {
        return $this->belongsTo(Category::class);
    }
}