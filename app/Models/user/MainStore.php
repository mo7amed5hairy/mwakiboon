<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MainStore extends Model
{
    use HasFactory;

    protected $table = 'main_store';

    protected $fillable = [
        'clinic_id',
        'category_id',
        'product_name',
        'product_code',
        'main_quantity',
        'quantity',
        'purchase_price',
        'sale_price',
        'total_purchase_price',
        'min_stock',
        'expiration_date',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}


