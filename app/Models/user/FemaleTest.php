<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FemaleTest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'test_type', 'clinic_id'];

    public function clinic()
{
    return $this->belongsTo(Clinic::class);
}

}
