<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use App\Models\admin\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeAttachment extends Model
{

    use SoftDeletes;
    
    protected $fillable = ['clinic_id', 'employee_id', 'attachment','title',];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    
        // ✅ دالة ترجع رابط الصورة الكامل تلقائيًا
    public function getAttachmentAttribute($value)
    {
        if (!$value) {
            return null;
        }

        // لو القيمة فيها المسار الكامل مسبقاً، نرجعها كما هي
        if (str_starts_with($value, 'http')) {
            return $value;
        }

        // بناء الرابط الكامل
        return "https://clinics.soulnbody.net/mwakibun/storage/" . ltrim($value, '/');
    }
}


