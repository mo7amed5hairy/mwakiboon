<?php

namespace App\Models;

use App\Models\admin\Clinic;
use App\Models\user\Patient;
use App\Models\user\SubStore;
use App\Models\admin\Employee;
use App\Models\user\MainStore;
use Illuminate\Database\Eloquent\Model;

class StoreItemLog extends Model
{
    protected $fillable = [
        'clinic_id',
        'invoice_no',
        'sub_store_id',
        'patient_id',
        'employee_id',
        'item_code',
        'item_name',
        'item_type',
        'qty',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function mainItem()
    {
        return $this->belongsTo(MainStore::class, 'item_code', 'product_code');
    }

    public function subStore()
    {
        return $this->belongsTo(SubStore::class, 'sub_store_id');
    }
}
