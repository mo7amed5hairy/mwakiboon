<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PregnancyFollowupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'MedicalRecommendation' => $this->case_data['MedicalRecommendation'] ?? null,
            'pregnancy_followups' => $this->case_data['pregnancy_followups'] ?? [],
            'ectopic_pregnancy_exams' => $this->case_data['ectopic_pregnancy_exams'] ?? [],
            'pregnancy_required_tests' => $this->case_data['pregnancy_required_tests'] ?? [],
            'doctor_name' => $this->doctor?->name,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
