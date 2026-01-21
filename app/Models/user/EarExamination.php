<?php

namespace App\Models\user;

use App\Models\user\ChildExamination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EarExamination extends Model
{
    use SoftDeletes;

    protected $fillable = ['child_examination_id', 'normal', 'redness', 'effusion', 'drum_perforation', 'notes'];

    public function childExamination()
    {
        return $this->belongsTo(ChildExamination::class);
    }
}