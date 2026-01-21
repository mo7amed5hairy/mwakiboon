<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PatientExamination;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use App\Http\Resources\user\PatientExaminationResource;


class PatientExaminationController extends Controller
{
 public function index(Request $request)
{
    $clinicId = Auth::user()->clinic_id;

    // التحقق من صحة patient_id فقط
    $request->validate([
        'patient_id' => 'required|exists:patients,id',
    ]);

    $examinations = PatientExamination::where('clinic_id', $clinicId)
        ->where('patient_id', $request->patient_id)
        ->get();

    return PatientExaminationResource::collection($examinations);
}


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'allergy' => 'required|string',
            'chiefComplain' => 'required|string',
            'currentMedication' => 'required|string',
            'familyHistory' => 'required|string',
            'medicalHistory' => 'required|string',
            'ophthalmicHx' => 'required|string',
            'other' => 'required|string',
        ], [
            'patient_id.required' => 'رقم المريض مطلوب',
            'patient_id.exists' => 'رقم المريض غير موجود في النظام',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422));
        }

        // ✅ لازم تاخد البيانات بعد التحقق
        $data = $validator->validated();

        $clinicId = Auth::user()->clinic_id;



        $data['clinic_id'] = $clinicId;

        $examination = PatientExamination::create($data);

        return new PatientExaminationResource($examination);
    }

    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $examination = PatientExamination::where('clinic_id', $clinicId)->find($id);

        if (!$examination) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Examination not found for this clinic.'
            ], 404));
        }

        return new PatientExaminationResource($examination);
    }


    public function update(Request $request, $id)
    {
        $examination = PatientExamination::where('clinic_id', Auth::user()->clinic_id)->find($id);

        if (!$examination) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'Examination not found for this clinic.'
            ], 404));
        }

        try {
            $data = $request->validate([
                'allergy' => 'nullable|string',
                'chiefComplain' => 'nullable|string',
                'currentMedication' => 'nullable|string',
                'familyHistory' => 'nullable|string',
                'medicalHistory' => 'nullable|string',
                'ophthalmicHx' => 'nullable|string',
                'other' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        }

        $examination->update($data);

        return new PatientExaminationResource($examination);
    }

    public function destroy($id)
    {
        $examination = PatientExamination::where('clinic_id', Auth::user()->clinic_id)->findOrFail($id);
        $examination->delete();

        return response()->json(['status' => true, 'message' => 'Deleted successfully']);
    }
}
