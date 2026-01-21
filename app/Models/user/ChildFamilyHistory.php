<?php

namespace App\Models\user;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildFamilyHistory extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'child_examination_id',
        'chronic_disease',
        'chronic_disease_desc',
        'allergies',
        'allergies_desc',
        'genetic_diseases',
        'genetic_diseases_desc',
        'notes',
    ];

    public function childExamination()
    {
        return $this->belongsTo(ChildExamination::class);
    }
}