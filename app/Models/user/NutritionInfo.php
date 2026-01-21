<?php

namespace App\Models\user;

use App\Models\admin\Clinic;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class NutritionInfo extends Model
{
    use SoftDeletes;

    protected $table = 'nutrition_info';

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'currentDietType',
        'foodPreferences',
        'foodDislikes',
        'mealTiming',
        'eatingOutFrequency',
        'cookingSkills',
        'supplements',
        'previousDiets',
    ];

    protected $casts = [
        'foodPreferences' => 'array',
        'foodDislikes' => 'array',
        'supplements' => 'array',
        'previousDiets' => 'array',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function dietType()
    {
        return $this->belongsTo(DietType::class, 'currentDietType');
    }
}