<?php

namespace App\Models\user;

use App\Models\user\Room;
use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bed extends Model
{
    use SoftDeletes;

    protected $fillable = ['clinic_id', 'room_id', 'bed_no'];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}