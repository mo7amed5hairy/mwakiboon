<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\user\PhysicalTherapyDiagnosis;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Resources\user\PhysicalTherapyDiagnosisResource;

class PhysicalTherapyDiagnosisController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // تحقق من صحة patient_id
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

        $diagnoses = PhysicalTherapyDiagnosis::with([
            'clinic',
            'patient',
            'painLevelEntry',
            'treatmentPlanEntry'
        ])
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'data' => PhysicalTherapyDiagnosisResource::collection($diagnoses)
        ]);
    }


    public function show($id)
    {
        $diagnosis = PhysicalTherapyDiagnosis::with([
            'clinic',
            'patient',
            'painLevelEntry',
            'treatmentPlanEntry'
        ])->find($id);

        if (!$diagnosis || $diagnosis->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Record not found.'
            ], 404);
        }

        return new PhysicalTherapyDiagnosisResource($diagnosis);
    }




    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|exists:patients,id',
            'physicalParts' => 'nullable|array',
            'DangerOffalling' => 'nullable|string',

            // PainLevel بقت string
            'PainLevel' => 'required|string',

            // Disease بقت foreign key
            'Disease' => 'nullable|exists:physical_therapy_entries,id',

            'TreatmentPlan' => 'required|exists:physical_therapy_entries,id',
        ], [
            'patient_id.required' => 'حقل المريض مطلوب.',
            'patient_id.exists' => 'المريض غير موجود أو رقم التعريف غير صحيح.',

            'PainLevel.required' => 'مستوى الألم مطلوب.',
            'PainLevel.string' => 'مستوى الألم يجب أن يكون نصًا.',

            'Disease.exists' => 'المرض المحدد غير صالح.',

            'TreatmentPlan.required' => 'خطة العلاج مطلوبة.',
            'TreatmentPlan.exists' => 'خطة العلاج غير صالحة.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'فشل التحقق من البيانات',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $data['clinic_id'] = Auth::user()->clinic_id;

        try {
            $diagnosis = PhysicalTherapyDiagnosis::create($data);

            return new PhysicalTherapyDiagnosisResource($diagnosis);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء الحفظ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }






    public function update(Request $request, $id)
    {
        $diagnosis = PhysicalTherapyDiagnosis::findOrFail($id);

        $data = $request->validate([
            'patient_id' => 'sometimes|required|exists:patients,id',
            'physicalParts' => 'nullable|array',
            'DangerOffalling' => 'nullable|string',

            // PainLevel أصبح string
            'PainLevel' => 'sometimes|required|string',

            // Disease أصبحت foreign key
            'Disease' => 'nullable|exists:physical_therapy_entries,id',

            'TreatmentPlan' => 'sometimes|required|exists:physical_therapy_entries,id',
        ]);

        // تأمين clinic_id من التغيير
        $data['clinic_id'] = $diagnosis->clinic_id;

        try {
            $diagnosis->update($data);

            return new PhysicalTherapyDiagnosisResource($diagnosis);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء التحديث',
                'error' => $e->getMessage()
            ], 500);
        }
    }



    public function destroy($id)
    {
        $diagnosis = PhysicalTherapyDiagnosis::findOrFail($id);
        $diagnosis->delete();

        return response()->json(['status' => true, 'message' => 'تم الحذف بنجاح']);
    }
}
