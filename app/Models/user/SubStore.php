<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SubStore extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'employee_id',
        'category_id',
        'store_name',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

          public function category()
    {
        return $this->belongsTo(Category::class);
    }

        public function SubStoreStock()
        {
            return $this->hasMany(SubStoreStock::class);
        }
    }


