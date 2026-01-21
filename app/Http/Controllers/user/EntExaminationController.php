<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\EntExamination;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\user\EntExaminationResource;
use Illuminate\Http\Exceptions\HttpResponseException;

class EntExaminationController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $data = EntExamination::with('doctor')
            ->where('clinic_id', $clinicId)
            ->latest()->get();

        return response()->json([
            'status' => true,
            'data' => EntExaminationResource::collection($data)
        ]);
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',

                'medicalHistory.chiefComplaint' => 'nullable|string',
                'medicalHistory.historyOfPresentIllness' => 'nullable|string',
                'medicalHistory.pastMedicalHistory' => 'nullable|string',
                'medicalHistory.pastSurgicalHistory' => 'nullable|string',
                'medicalHistory.familyHistory' => 'nullable|string',
                'medicalHistory.socialHistory' => 'nullable|string',
                'medicalHistory.currentMedications' => 'nullable|string',
                'medicalHistory.allergies' => 'nullable|string',

                'reviewOfSystems.painScale' => 'nullable|string',
                'reviewOfSystems.symptomDuration' => 'nullable|string',

                'vitalSigns.temperature' => 'nullable|string',
                'vitalSigns.bloodPressure' => 'nullable|string',
                'vitalSigns.heartRate' => 'nullable|string',
                'vitalSigns.respiratoryRate' => 'nullable|string',

                'earExam.rightEar' => 'nullable|string',
                'earExam.leftEar' => 'nullable|string',
                'earExam.hearingTest' => 'nullable|string',

                'noseExam.externalNose' => 'nullable|string',
                'noseExam.nasalCavity' => 'nullable|string',
                'noseExam.sinuses' => 'nullable|string',

                'throatExam.oralCavity' => 'nullable|string',
                'throatExam.pharynx' => 'nullable|string',
                'throatExam.larynx' => 'nullable|string',
                'throatExam.neck' => 'nullable|string',

                'selectedSymptoms' => 'nullable|array',
                'selectedSymptoms.*' => 'string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctorId = Auth::user()->employee_id;
        $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();

        if (!$isDoctor) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized. Only doctors can perform this action.'
            ], 403);
        }

        $ent = EntExamination::create([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'doctor_id' => $doctorId,
            'ent_data' => [
                'medicalHistory' => $request->medicalHistory,
                'reviewOfSystems' => $request->reviewOfSystems,
                'vitalSigns' => $request->vitalSigns,
                'earExam' => $request->earExam,
                'noseExam' => $request->noseExam,
                'throatExam' => $request->throatExam,
                'selectedSymptoms' => $request->selectedSymptoms,
            ]
        ]);

        return response()->json([
            'status' => true,
            'data' => new EntExaminationResource($ent)
        ]);
    }
    
    
    
    // public function store(Request $request)
    // {
    //     try {
    //         $data = $request->validate([
    //             'patient_id' => 'required|exists:patients,id',
    
    //             'medicalHistory.chiefComplaint' => 'nullable|string',
    //             'medicalHistory.historyOfPresentIllness' => 'nullable|string',
    //             'medicalHistory.pastMedicalHistory' => 'nullable|string',
    //             'medicalHistory.pastSurgicalHistory' => 'nullable|string',
    //             'medicalHistory.familyHistory' => 'nullable|string',
    //             'medicalHistory.socialHistory' => 'nullable|string',
    //             'medicalHistory.currentMedications' => 'nullable|string',
    //             'medicalHistory.allergies' => 'nullable|string',
    
    //             'reviewOfSystems.painScale' => 'nullable|string',
    //             'reviewOfSystems.symptomDuration' => 'nullable|string',
    
    //             'vitalSigns.temperature' => 'nullable|string',
    //             'vitalSigns.bloodPressure' => 'nullable|string',
    //             'vitalSigns.heartRate' => 'nullable|string',
    //             'vitalSigns.respiratoryRate' => 'nullable|string',
    
    //             'earExam.rightEar' => 'nullable|string',
    //             'earExam.leftEar' => 'nullable|string',
    //             'earExam.hearingTest' => 'nullable|string',
    
    //             'noseExam.externalNose' => 'nullable|string',
    //             'noseExam.nasalCavity' => 'nullable|string',
    //             'noseExam.sinuses' => 'nullable|string',
    
    //             'throatExam.oralCavity' => 'nullable|string',
    //             'throatExam.pharynx' => 'nullable|string',
    //             'throatExam.larynx' => 'nullable|string',
    //             'throatExam.neck' => 'nullable|string',
    
    //             'selectedSymptoms' => 'nullable|array',
    //             'selectedSymptoms.*' => 'string',
    //         ]);
    //     } catch (\Illuminate\Validation\ValidationException $e) {
    //         throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
    //             'status' => false,
    //             'errors' => $e->errors()
    //         ], 422));
    //     }
    
    //     $doctorId = Auth::user()->employee_id;
    //     $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();
    
    //     if (!$isDoctor) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Unauthorized. Only doctors can perform this action.'
    //         ], 403);
    //     }
    
    //     $existing = EntExamination::where('clinic_id', Auth::user()->clinic_id)
    //         ->where('patient_id', $request->patient_id)
    //         ->where('doctor_id', $doctorId)
    //         ->first();
    
    //     $oldData = $existing->ent_data ?? [];
    
    //     // function helper تدمج بس القيم غير الـ null
    //     $mergeNonNull = function ($old, $new) {
    //         // اشيل المفاتيح اللى قيمتها null من الجديد
    //         $filtered = array_filter($new ?? [], function ($v) {
    //             return !is_null($v);
    //         });
    //         return array_merge($old ?? [], $filtered);
    //     };
    
    //     $entData = [
    //         'medicalHistory'   => $mergeNonNull($oldData['medicalHistory'] ?? [], $request->input('medicalHistory', [])),
    //         'reviewOfSystems'  => $mergeNonNull($oldData['reviewOfSystems'] ?? [], $request->input('reviewOfSystems', [])),
    //         'vitalSigns'       => $mergeNonNull($oldData['vitalSigns'] ?? [], $request->input('vitalSigns', [])),
    //         'earExam'          => $mergeNonNull($oldData['earExam'] ?? [], $request->input('earExam', [])),
    //         'noseExam'         => $mergeNonNull($oldData['noseExam'] ?? [], $request->input('noseExam', [])),
    //         'throatExam'       => $mergeNonNull($oldData['throatExam'] ?? [], $request->input('throatExam', [])),
    //         // symptoms لو مش مبعوتة ناخد القديمة، لو مبعوتة ناخد الجديدة
    //         'selectedSymptoms' => $request->has('selectedSymptoms')
    //             ? $request->input('selectedSymptoms', [])
    //             : ($oldData['selectedSymptoms'] ?? [])
    //     ];
    
    //     $ent = EntExamination::updateOrCreate(
    //         [
    //             'clinic_id' => Auth::user()->clinic_id,
    //             'patient_id' => $request->patient_id,
    //             'doctor_id' => $doctorId,
    //         ],
    //         [
    //             'ent_data' => $entData
    //         ]
    //     );
    
    //     return response()->json([
    //         'status' => true,
    //         'data' => new EntExaminationResource($ent)
    //     ]);
    // }



    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $record = EntExamination::with('doctor')
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new EntExaminationResource($record)
        ]);
    }

    public function update(Request $request, $id)
    {
        $record = EntExamination::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        try {
            $data = $request->validate([
                'patient_id' => 'required|exists:patients,id',

                'medicalHistory.chiefComplaint' => 'nullable|string',
                'medicalHistory.historyOfPresentIllness' => 'nullable|string',
                'medicalHistory.pastMedicalHistory' => 'nullable|string',
                'medicalHistory.pastSurgicalHistory' => 'nullable|string',
                'medicalHistory.familyHistory' => 'nullable|string',
                'medicalHistory.socialHistory' => 'nullable|string',
                'medicalHistory.currentMedications' => 'nullable|string',
                'medicalHistory.allergies' => 'nullable|string',

                'reviewOfSystems.painScale' => 'nullable|string',
                'reviewOfSystems.symptomDuration' => 'nullable|string',

                'vitalSigns.temperature' => 'nullable|string',
                'vitalSigns.bloodPressure' => 'nullable|string',
                'vitalSigns.heartRate' => 'nullable|string',
                'vitalSigns.respiratoryRate' => 'nullable|string',

                'earExam.rightEar' => 'nullable|string',
                'earExam.leftEar' => 'nullable|string',
                'earExam.hearingTest' => 'nullable|string',

                'noseExam.externalNose' => 'nullable|string',
                'noseExam.nasalCavity' => 'nullable|string',
                'noseExam.sinuses' => 'nullable|string',

                'throatExam.oralCavity' => 'nullable|string',
                'throatExam.pharynx' => 'nullable|string',
                'throatExam.larynx' => 'nullable|string',
                'throatExam.neck' => 'nullable|string',

                'selectedSymptoms' => 'nullable|array',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $doctorId = Auth::user()->employee_id;
        $isDoctor = Employee::where('id', $doctorId)->where('is_dr', '1')->exists();

        if (!$isDoctor) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized. Only doctors can update this record.'
            ], 403);
        }

        $record->update([
            'clinic_id' => Auth::user()->clinic_id,
            'patient_id' => $request->patient_id,
            'doctor_id' => $doctorId,
            'ent_data' => [
                'medicalHistory' => $request->medicalHistory,
                'reviewOfSystems' => $request->reviewOfSystems,
                'vitalSigns' => $request->vitalSigns,
                'earExam' => $request->earExam,
                'noseExam' => $request->noseExam,
                'throatExam' => $request->throatExam,
                'selectedSymptoms' => $request->selectedSymptoms,
            ]
        ]);

        return response()->json([
            'status' => true,
            'data' => new EntExaminationResource($record)
        ]);
    }

    public function destroy($id)
    {
        $record = EntExamination::find($id);

        if (!$record) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        $record->delete();

        return response()->json([
            'status' => true,
            'message' => 'Record deleted successfully.'
        ]);
    }
}



