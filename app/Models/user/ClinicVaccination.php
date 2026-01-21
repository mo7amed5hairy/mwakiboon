<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicVaccination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'clinic_id',
        'vaccine_name',
        'scheduled_age',
    ];

    // app/Models/ClinicVaccination.php

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
