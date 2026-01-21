<?php

namespace App\Http\Resources\user;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChildExaminationResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            "id" => $this->id,
            "patient_id" => $this->patient_id,
            "NOTE" => $this->note,
            "created_at" => $this->created_at,
            "precise" => [
                "Delivery" => $this->delivery,
                "CDD" => $this->cdd,
                "CDD_Desc" => $this->cdd_desc,
                "ChilderComplaintMapping" => $this->complaints ? $this->complaints->pluck('id')->toArray() : [],
                "Allergy" => $this->allergies ? $this->allergies->pluck('id')->toArray() : [],
                "MedicationsTaken" => $this->medications ? $this->medications->pluck('id')->toArray() : [],
                "NoseExamination" => [
                    "Sneezing" => optional($this->noseExamination)->sneezing,
                    "Itching" => optional($this->noseExamination)->itching,
                    "Congestion" => optional($this->noseExamination)->congestion,
                    "Runny" => optional($this->noseExamination)->runny,
                    "Notes" => optional($this->noseExamination)->notes,
                ],
                "EarExamination" => [
                    "Normal" => optional($this->earExamination)->normal,
                    "Redness" => optional($this->earExamination)->redness,
                    "Effusion" => optional($this->earExamination)->effusion,
                    "DrumPerforation" => optional($this->earExamination)->drum_perforation,
                    "Notes" => optional($this->earExamination)->notes,
                ],
                "ThroatExamination" => [
                    "TonsilEnlargement" => optional($this->throatExamination)->tonsil_enlargement,
                    "Ulcers" => optional($this->throatExamination)->ulcers,
                    "TonsilPus" => optional($this->throatExamination)->tonsil_pus,
                    "Redness" => optional($this->throatExamination)->redness,
                    "Notes" => optional($this->throatExamination)->notes,
                ],
                "ChildFamilyHistory" => [
                    "ChronicDisease" => optional($this->childFamilyHistory)->chronic_disease,
                    "ChronicDisease_Desc" => optional($this->childFamilyHistory)->chronic_disease_desc,
                    "Allergies" => optional($this->childFamilyHistory)->allergies,
                    "Allergies_Desc" => optional($this->childFamilyHistory)->allergies_desc,
                    "GeneticDiseases" => optional($this->childFamilyHistory)->genetic_diseases,
                    "GeneticDiseases_Desc" => optional($this->childFamilyHistory)->genetic_diseases_desc,
                    "Notes" => optional($this->childFamilyHistory)->notes,
                ],
            ],
            "general" => [
                "HeadSize" => optional($this->generalExamination)->head_size,
                "Weight" => optional($this->generalExamination)->weight,
                "Height" => optional($this->generalExamination)->height,
                "Temperature" => optional($this->generalExamination)->temperature,
                "OxygenSaturation" => optional($this->generalExamination)->oxygen_saturation,
            ]
        ];
    }
}
