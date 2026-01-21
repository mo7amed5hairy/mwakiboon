<?php

namespace App\Models\user;

use App\Models\user\ChildExamination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NoseExamination extends Model
{
    use SoftDeletes;

    protected $fillable = ['child_examination_id', 'sneezing', 'itching', 'congestion', 'runny', 'notes'];

    public function childExamination()
    {
        return $this->belongsTo(ChildExamination::class);
    }
}