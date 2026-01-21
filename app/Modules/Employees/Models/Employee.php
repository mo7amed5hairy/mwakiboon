<?php

namespace App\Modules\Employees\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employees';

    protected $fillable = [
        'user_id',
        'clinic_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'is_doctor',
        'is_admin',
        'specialization_id',
        'department_id',
        'hire_date',
        'salary',
        'profile_image',
    ];

    protected $casts = [
        'is_doctor' => 'boolean',
        'is_admin' => 'boolean',
        'hire_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function clinic()
    {
        return $this->belongsTo(\App\Models\admin\Clinic::class);
    }

    public function attachments()
    {
        return $this->hasMany(EmployeeAttachment::class);
    }

    public function mainPermissions()
    {
        return $this->hasMany(EmployeeMainPermission::class);
    }

    public function salary()
    {
        return $this->hasOne(EmployeeSalary::class);
    }

    // Scopes
    public function scopeDoctors($query)
    {
        return $query->where('is_doctor', true);
    }

    public function scopeNonDoctors($query)
    {
        return $query->where('is_doctor', false);
    }

    public function scopeByClinic($query, $clinicId)
    {
        return $query->where('clinic_id', $clinicId);
    }

    // Accessors & Mutators
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
