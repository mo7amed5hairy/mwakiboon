<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubStoreStock extends Model
{
    use SoftDeletes;


    public $table = 'sub_store_stock';

    protected $fillable = [
        'clinic_id',
        'sub_store_id',
        'main_store_id',
        'product_code',
        'main_quantity',
        'quantity',
        'selling_price',
        'purchase_price',
        'expiration_date',
        'notes',
    ];


    public function mainStore()
    {
        return $this->belongsTo(MainStore::class, 'main_store_id');
    }

    public function subStore()
    {
        return $this->belongsTo(SubStore::class, 'sub_store_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

        public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

     public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
