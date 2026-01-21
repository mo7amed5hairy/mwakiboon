<?php

namespace App\Models\user;

use App\Models\user\ChildExamination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ThroatExamination extends Model
{
    use SoftDeletes;

    protected $fillable = ['child_examination_id', 'tonsil_enlargement', 'ulcers', 'tonsil_pus', 'redness', 'notes'];

    public function childExamination()
    {
        return $this->belongsTo(ChildExamination::class);
    }
}