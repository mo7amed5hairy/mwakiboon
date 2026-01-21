<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseReport extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'payment_method_id',
        'expense_item_id',
        'amount',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function expenseItem()
    {
        return $this->belongsTo(ExpenseItem::class);
    }
}