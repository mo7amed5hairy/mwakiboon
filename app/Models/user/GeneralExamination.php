<?php

namespace App\Models\user;

use App\Models\user\ChildExamination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeneralExamination extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'child_examination_id',
        'head_size',
        'weight',
        'height',
        'temperature',
        'oxygen_saturation',
    ];

    public function childExamination()
    {
        return $this->belongsTo(ChildExamination::class);
    }
}