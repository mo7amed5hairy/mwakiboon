<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['room_name', 'room_type_id', 'clinic_id', 'beds_no'];

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    // public function beds()
    // {
    //     return $this->hasMany(Bed::class)->select('id', 'bed_no', 'room_id');
    // }
    
    public function beds()
    {
        return $this->hasMany(Bed::class); // أفضل هنا
    }

}
