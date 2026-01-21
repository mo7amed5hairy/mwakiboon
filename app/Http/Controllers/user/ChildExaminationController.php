<?php

namespace App\Http\Controllers\user;


use Illuminate\Http\Request;
use App\Models\user\EarExamination;
use App\Http\Controllers\Controller;
use App\Models\user\NoseExamination;
use Illuminate\Support\Facades\Auth;
use App\Models\user\ChildExamination;
use App\Models\user\ThroatExamination;
use App\Models\user\ChildFamilyHistory;
use App\Models\user\GeneralExamination;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\ChildExaminationResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class ChildExaminationController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من patient_id
        try {
            $validated = $request->validate([
                'patient_id' => 'required|exists:patients,id',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'رقم المريض غير صحيح أو غير موجود.',
                'errors' => $e->errors(),
            ], 422));
        }

        $exams = ChildExamination::with([
            'noseExamination',
            'earExamination',
            'throatExamination',
            'childFamilyHistory',
            'generalExamination'
        ])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => ChildExaminationResource::collection($exams),
        ]);
    }


    // public function store(Request $request)
    // {
    //     $data = $request->all();

    //     $validator = Validator::make($data, [
    //         'patient_id' => 'required|exists:patients,id',
    //         'precise.NoseExamination' => 'required|array',
    //         'precise.EarExamination' => 'required|array',
    //         'precise.ThroatExamination' => 'required|array',
    //         'precise.ChildFamilyHistory' => 'required|array',
    //         'general' => 'required|array',

    //         // التحقق من وجود القيم قبل التخزين
    //         'precise.ChilderComplaintMapping' => 'nullable|exists:complaints,id',
    //         'precise.Allergy' => 'nullable|exists:medication_doses,id',
    //         'precise.MedicationsTaken' => 'nullable|exists:medications,id',
    //     ]);

    //     if ($validator->fails()) {
    //         throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    //     }

    //     // ✳️ إنشاء الفحص الرئيسي
    //     $exam = ChildExamination::create([
    //         'note' => $data['NOTE'] ?? null,
    //         'delivery' => $data['precise']['Delivery'] ?? null,
    //         'cdd' => $data['precise']['CDD'] ?? null,
    //         'cdd_desc' => $data['precise']['CDD_Desc'] ?? null,
    //         'clinic_id' => Auth::user()->clinic_id,
    //         'patient_id' => $data['patient_id'],

    //         'ChilderComplaintMapping' => $data['precise']['ChilderComplaintMapping'] ?? null,
    //         'Allergy' => $data['precise']['Allergy'] ?? null,
    //         'MedicationsTaken' => $data['precise']['MedicationsTaken'] ?? null,
    //     ]);

    //     // ✳️ حفظ الفحوصات المرتبطة
    //     NoseExamination::create([
    //         'child_examination_id' => $exam->id,
    //         'sneezing' => $data['precise']['NoseExamination']['Sneezing'] ?? null,
    //         'itching' => $data['precise']['NoseExamination']['Itching'] ?? null,
    //         'congestion' => $data['precise']['NoseExamination']['Congestion'] ?? null,
    //         'runny' => $data['precise']['NoseExamination']['Runny'] ?? null,
    //         'notes' => $data['precise']['NoseExamination']['Notes'] ?? null,
    //     ]);

    //     EarExamination::create([
    //         'child_examination_id' => $exam->id,
    //         'normal' => $data['precise']['EarExamination']['Normal'] ?? null,
    //         'redness' => $data['precise']['EarExamination']['Redness'] ?? null,
    //         'effusion' => $data['precise']['EarExamination']['Effusion'] ?? null,
    //         'drum_perforation' => $data['precise']['EarExamination']['DrumPerforation'] ?? null,
    //         'notes' => $data['precise']['EarExamination']['Notes'] ?? null,
    //     ]);

    //     ThroatExamination::create([
    //         'child_examination_id' => $exam->id,
    //         'tonsil_enlargement' => $data['precise']['ThroatExamination']['TonsilEnlargement'] ?? null,
    //         'ulcers' => $data['precise']['ThroatExamination']['Ulcers'] ?? null,
    //         'tonsil_pus' => $data['precise']['ThroatExamination']['TonsilPus'] ?? null,
    //         'redness' => $data['precise']['ThroatExamination']['Redness'] ?? null,
    //         'notes' => $data['precise']['ThroatExamination']['Notes'] ?? null,
    //     ]);

    //     ChildFamilyHistory::create([
    //         'child_examination_id' => $exam->id,
    //         'chronic_disease' => $data['precise']['ChildFamilyHistory']['ChronicDisease'] ?? null,
    //         'chronic_disease_desc' => $data['precise']['ChildFamilyHistory']['ChronicDisease_Desc'] ?? null,
    //         'allergies' => $data['precise']['ChildFamilyHistory']['Allergies'] ?? null,
    //         'allergies_desc' => $data['precise']['ChildFamilyHistory']['Allergies_Desc'] ?? null,
    //         'genetic_diseases' => $data['precise']['ChildFamilyHistory']['GeneticDiseases'] ?? null,
    //         'genetic_diseases_desc' => $data['precise']['ChildFamilyHistory']['GeneticDiseases_Desc'] ?? null,
    //         'notes' => $data['precise']['ChildFamilyHistory']['Notes'] ?? null,
    //     ]);

    //     GeneralExamination::create([
    //         'child_examination_id' => $exam->id,
    //         'head_size' => $data['general']['HeadSize'] ?? null,
    //         'weight' => $data['general']['Weight'] ?? null,
    //         'height' => $data['general']['Height'] ?? null,
    //         'temperature' => $data['general']['Temperature'] ?? null,
    //         'oxygen_saturation' => $data['general']['OxygenSaturation'] ?? null,
    //     ]);

    //     return new ChildExaminationResource(
    //         $exam->fresh()->load([
    //             'noseExamination',
    //             'earExamination',
    //             'throatExamination',
    //             'childFamilyHistory',
    //             'generalExamination'
    //         ])
    //     );
    // }



    public function store(Request $request)
    {
        $data = $request->all();

      $validator = Validator::make($data, [
            'patient_id' => 'required|exists:patients,id',
            'precise.NoseExamination' => 'required|array',
            'precise.EarExamination' => 'required|array',
            'precise.ThroatExamination' => 'required|array',
            'precise.ChildFamilyHistory' => 'required|array',
            'general' => 'required|array',

            'precise.ChilderComplaintMapping' => 'required|array',
            'precise.ChilderComplaintMapping.*' => 'exists:complaints,id',

            'precise.Allergy' => 'nullable|array',
            'precise.Allergy.*' => 'exists:medication_doses,id',

            'precise.MedicationsTaken' => 'nullable|array',
            'precise.MedicationsTaken.*' => 'exists:medications,id',
        ]);
        
        
        if ($validator->fails()) {
            throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
        }

        // ✳️ إنشاء ChildExamination
        $exam = ChildExamination::create([
            'note' => $data['NOTE'] ?? null,
            'delivery' => $data['precise']['Delivery'] ?? null,
            'cdd' => $data['precise']['CDD'] ?? null,
            'cdd_desc' => $data['precise']['CDD_Desc'] ?? null,
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $data['patient_id'],
        ]);

        // ✳️ حفظ الـ Pivot Tables (لو موجودة)
        if (!empty($data['precise']['ChilderComplaintMapping'])) {
            $exam->complaints()->sync($data['precise']['ChilderComplaintMapping']);
        }

        if (!empty($data['precise']['Allergy'])) {
            $exam->allergies()->sync($data['precise']['Allergy']);
        }

        if (!empty($data['precise']['MedicationsTaken'])) {
            $exam->medications()->sync($data['precise']['MedicationsTaken']);
        }

        // ✳️ حفظ الفحوصات المرتبطة
        NoseExamination::create([
            'child_examination_id' => $exam->id,
            'sneezing' => $data['precise']['NoseExamination']['Sneezing'] ?? null,
            'itching' => $data['precise']['NoseExamination']['Itching'] ?? null,
            'congestion' => $data['precise']['NoseExamination']['Congestion'] ?? null,
            'runny' => $data['precise']['NoseExamination']['Runny'] ?? null,
            'notes' => $data['precise']['NoseExamination']['Notes'] ?? null,
        ]);

        EarExamination::create([
            'child_examination_id' => $exam->id,
            'normal' => $data['precise']['EarExamination']['Normal'] ?? null,
            'redness' => $data['precise']['EarExamination']['Redness'] ?? null,
            'effusion' => $data['precise']['EarExamination']['Effusion'] ?? null,
            'drum_perforation' => $data['precise']['EarExamination']['DrumPerforation'] ?? null,
            'notes' => $data['precise']['EarExamination']['Notes'] ?? null,
        ]);

        ThroatExamination::create([
            'child_examination_id' => $exam->id,
            'tonsil_enlargement' => $data['precise']['ThroatExamination']['TonsilEnlargement'] ?? null,
            'ulcers' => $data['precise']['ThroatExamination']['Ulcers'] ?? null,
            'tonsil_pus' => $data['precise']['ThroatExamination']['TonsilPus'] ?? null,
            'redness' => $data['precise']['ThroatExamination']['Redness'] ?? null,
            'notes' => $data['precise']['ThroatExamination']['Notes'] ?? null,
        ]);

        ChildFamilyHistory::create([
            'child_examination_id' => $exam->id,
            'chronic_disease' => $data['precise']['ChildFamilyHistory']['ChronicDisease'] ?? null,
            'chronic_disease_desc' => $data['precise']['ChildFamilyHistory']['ChronicDisease_Desc'] ?? null,
            'allergies' => $data['precise']['ChildFamilyHistory']['Allergies'] ?? null,
            'allergies_desc' => $data['precise']['ChildFamilyHistory']['Allergies_Desc'] ?? null,
            'genetic_diseases' => $data['precise']['ChildFamilyHistory']['GeneticDiseases'] ?? null,
            'genetic_diseases_desc' => $data['precise']['ChildFamilyHistory']['GeneticDiseases_Desc'] ?? null,
            'notes' => $data['precise']['ChildFamilyHistory']['Notes'] ?? null,
        ]);

        GeneralExamination::create([
            'child_examination_id' => $exam->id,
            'head_size' => $data['general']['HeadSize'] ?? null,
            'weight' => $data['general']['Weight'] ?? null,
            'height' => $data['general']['Height'] ?? null,
            'temperature' => $data['general']['Temperature'] ?? null,
            'oxygen_saturation' => $data['general']['OxygenSaturation'] ?? null,
        ]);

        return response()->json([
            "patient_id" => $exam->patient_id,
            "NOTE" => $exam->note,
            "precise" => [
                "Delivery" => $exam->delivery,
                "CDD" => $exam->cdd,
                "CDD_Desc" => $exam->cdd_desc,
                "ChilderComplaintMapping" => $exam->complaints()->select('complaints.id')->pluck('complaints.id')->toArray(),
                "Allergy" => $exam->allergies()->select('medication_doses.id')->pluck('medication_doses.id')->toArray(),
                "MedicationsTaken" => $exam->medications()->select('medications.id')->pluck('medications.id')->toArray(),
                "NoseExamination" => [
                    "Sneezing" => optional($exam->noseExamination)->sneezing,
                    "Itching" => optional($exam->noseExamination)->itching,
                    "Congestion" => optional($exam->noseExamination)->congestion,
                    "Runny" => optional($exam->noseExamination)->runny,
                    "Notes" => optional($exam->noseExamination)->notes,
                ],
                "EarExamination" => [
                    "Normal" => optional($exam->earExamination)->normal,
                    "Redness" => optional($exam->earExamination)->redness,
                    "Effusion" => optional($exam->earExamination)->effusion,
                    "DrumPerforation" => optional($exam->earExamination)->drum_perforation,
                    "Notes" => optional($exam->earExamination)->notes,
                ],
                "ThroatExamination" => [
                    "TonsilEnlargement" => optional($exam->throatExamination)->tonsil_enlargement,
                    "Ulcers" => optional($exam->throatExamination)->ulcers,
                    "TonsilPus" => optional($exam->throatExamination)->tonsil_pus,
                    "Redness" => optional($exam->throatExamination)->redness,
                    "Notes" => optional($exam->throatExamination)->notes,
                ],
                "ChildFamilyHistory" => [
                    "ChronicDisease" => optional($exam->childFamilyHistory)->chronic_disease,
                    "ChronicDisease_Desc" => optional($exam->childFamilyHistory)->chronic_disease_desc,
                    "Allergies" => optional($exam->childFamilyHistory)->allergies,
                    "Allergies_Desc" => optional($exam->childFamilyHistory)->allergies_desc,
                    "GeneticDiseases" => optional($exam->childFamilyHistory)->genetic_diseases,
                    "GeneticDiseases_Desc" => optional($exam->childFamilyHistory)->genetic_diseases_desc,
                    "Notes" => optional($exam->childFamilyHistory)->notes,
                ],
            ],
            "general" => [
                "HeadSize" => optional($exam->generalExamination)->head_size,
                "Weight" => optional($exam->generalExamination)->weight,
                "Height" => optional($exam->generalExamination)->height,
                "Temperature" => optional($exam->generalExamination)->temperature,
                "OxygenSaturation" => optional($exam->generalExamination)->oxygen_saturation,
            ]
        ]);
    }








    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $exam = ChildExamination::with([
            'noseExamination',
            'earExamination',
            'throatExamination',
            'childFamilyHistory',
            'generalExamination'
        ])
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$exam) {
            return response()->json(['message' => 'Examination not found'], 404);
        }

        return new ChildExaminationResource($exam);
    }


    public function update(Request $request, $id)
    {



        $data = $request->all();

        $validator = Validator::make($data, [
            'patient_id' => 'required|exists:patients,id',
            'precise.NoseExamination' => 'required|array',
            'precise.EarExamination' => 'required|array',
            'precise.ThroatExamination' => 'required|array',
            'precise.ChildFamilyHistory' => 'required|array',
            'general' => 'required|array',

            'precise.ChilderComplaintMapping' => 'nullable|array',
            'precise.ChilderComplaintMapping.*' => 'exists:complaints,id',

            'precise.Allergy' => 'nullable|array',
            'precise.Allergy.*' => 'exists:medication_doses,id',

            'precise.MedicationsTaken' => 'nullable|array',
            'precise.MedicationsTaken.*' => 'exists:medications,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
        }

        // ✳️ التأكد من وجود الفحص
        $exam = ChildExamination::find($id);
        if (!$exam) {
            throw new HttpResponseException(response()->json([
                'message' => 'فحص الطفل غير موجود أو الرقم غير صحيح.',
            ], 404));
        }

        // ✳️ تحديث البيانات الأساسية
        $exam->update([
            'note' => $data['NOTE'] ?? null,
            'delivery' => $data['precise']['Delivery'] ?? null,
            'cdd' => $data['precise']['CDD'] ?? null,
            'cdd_desc' => $data['precise']['CDD_Desc'] ?? null,
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $data['patient_id'],
        ]);

        // ✳️ تحديث العلاقات pivot
        $exam->complaints()->sync($data['precise']['ChilderComplaintMapping'] ?? []);
        $exam->allergies()->sync($data['precise']['Allergy'] ?? []);
        $exam->medications()->sync($data['precise']['MedicationsTaken'] ?? []);

        // ✳️ تحديث Nose
        $exam->noseExamination()->updateOrCreate(
            ['child_examination_id' => $exam->id],
            [
                'sneezing' => $data['precise']['NoseExamination']['Sneezing'] ?? null,
                'itching' => $data['precise']['NoseExamination']['Itching'] ?? null,
                'congestion' => $data['precise']['NoseExamination']['Congestion'] ?? null,
                'runny' => $data['precise']['NoseExamination']['Runny'] ?? null,
                'notes' => $data['precise']['NoseExamination']['Notes'] ?? null,
            ]
        );

        // ✳️ تحديث Ear
        $exam->earExamination()->updateOrCreate(
            ['child_examination_id' => $exam->id],
            [
                'normal' => $data['precise']['EarExamination']['Normal'] ?? null,
                'redness' => $data['precise']['EarExamination']['Redness'] ?? null,
                'effusion' => $data['precise']['EarExamination']['Effusion'] ?? null,
                'drum_perforation' => $data['precise']['EarExamination']['DrumPerforation'] ?? null,
                'notes' => $data['precise']['EarExamination']['Notes'] ?? null,
            ]
        );

        // ✳️ تحديث Throat
        $exam->throatExamination()->updateOrCreate(
            ['child_examination_id' => $exam->id],
            [
                'tonsil_enlargement' => $data['precise']['ThroatExamination']['TonsilEnlargement'] ?? null,
                'ulcers' => $data['precise']['ThroatExamination']['Ulcers'] ?? null,
                'tonsil_pus' => $data['precise']['ThroatExamination']['TonsilPus'] ?? null,
                'redness' => $data['precise']['ThroatExamination']['Redness'] ?? null,
                'notes' => $data['precise']['ThroatExamination']['Notes'] ?? null,
            ]
        );

        // ✳️ تحديث Family History
        $exam->childFamilyHistory()->updateOrCreate(
            ['child_examination_id' => $exam->id],
            [
                'chronic_disease' => $data['precise']['ChildFamilyHistory']['ChronicDisease'] ?? null,
                'chronic_disease_desc' => $data['precise']['ChildFamilyHistory']['ChronicDisease_Desc'] ?? null,
                'allergies' => $data['precise']['ChildFamilyHistory']['Allergies'] ?? null,
                'allergies_desc' => $data['precise']['ChildFamilyHistory']['Allergies_Desc'] ?? null,
                'genetic_diseases' => $data['precise']['ChildFamilyHistory']['GeneticDiseases'] ?? null,
                'genetic_diseases_desc' => $data['precise']['ChildFamilyHistory']['GeneticDiseases_Desc'] ?? null,
                'notes' => $data['precise']['ChildFamilyHistory']['Notes'] ?? null,
            ]
        );

        // ✳️ تحديث General
        $exam->generalExamination()->updateOrCreate(
            ['child_examination_id' => $exam->id],
            [
                'head_size' => $data['general']['HeadSize'] ?? null,
                'weight' => $data['general']['Weight'] ?? null,
                'height' => $data['general']['Height'] ?? null,
                'temperature' => $data['general']['Temperature'] ?? null,
                'oxygen_saturation' => $data['general']['OxygenSaturation'] ?? null,
            ]
        );

        // ✳️ رجّع نفس الشكل المطلوب
        return new ChildExaminationResource(
            $exam->load([
                'noseExamination',
                'earExamination',
                'throatExamination',
                'childFamilyHistory',
                'generalExamination',
                'complaints:id',
                'allergies:id',
                'medications:id'
            ])
        );
    }


    public function destroy($id)
    {
        $exam = ChildExamination::find($id);

        if (!$exam) {
            return response()->json(['message' => 'Examination not found'], 404);
        }

        $exam->delete();

        return response()->json(['message' => 'Examination deleted successfully']);
    }
}
