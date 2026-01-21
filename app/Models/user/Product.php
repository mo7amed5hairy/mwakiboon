<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;


class Product extends Model
{
    use HasFactory;
    use SoftDeletes;


    // Fillable fields for mass assignment
    protected $fillable = [
        'name',
        'code',
        'description',
        'purchase_price',
        'sale_price',
        'category_id',
    ];

    protected $dates = ['deleted_at']; // To handle soft delete date


        public function category()
    {
        return $this->belongsTo(Category::class);
    }


    // Optionally, if a product has related return items or invoices
    // public function returnItems()
    // {
    //     return $this->hasMany(ReturnItem::class);
    // }

    // // If a product is related to invoice items (if you need this relationship)
    // public function invoiceItems()
    // {
    //     return $this->hasMany(InvoiceItem::class);
    // }

    //     public function productStores()
    // {
    //     return $this->hasMany(ProductStore::class);
    // }


    //     public function measureUnit()
    // {
    //     return $this->belongsTo(MeasureUnit::class, 'measure_unit_id');
    // }

    // Optionally, you could add custom methods related to the product if needed
}