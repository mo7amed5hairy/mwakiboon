<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Models\user\LaserDiagnosis;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\user\PhysicalTherapyDiagnosis;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Resources\user\PhysicalTherapyDiagnosisResource;



class LaserDiagnosisController extends Controller
{


public function index(Request $request)
{
    $clinicId = Auth::user()->clinic_id;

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

    $diagnoses = LaserDiagnosis::where('clinic_id', $clinicId)
        ->where('patient_id', $request->patient_id)
        ->latest()
        ->get();

    if ($diagnoses->isEmpty()) {
        return response()->json([
            'status' => false,
            'message' => 'لا يوجد تشخيص لهذا المريض.',
            'data' => [],
        ], 200);
    }

    // تفكيك البيانات
    $formattedDiagnoses = $diagnoses->map(function ($diagnosis) {
        return array_merge([
            'id' => $diagnosis->id,
            'clinic_id' => $diagnosis->clinic_id,
            'patient_id' => $diagnosis->patient_id,
            'created_at' => $diagnosis->created_at,
            'updated_at' => $diagnosis->updated_at,
        ], $diagnosis->diagnosis_data ?? []);
    });

    return response()->json([
        'status' => true,
        'message' => 'تم جلب التشخيصات بنجاح',
        'data' => $formattedDiagnoses,
    ]);
}

    
    
    // ✅ Store (Create)
public function store(Request $request)
{
    try {
        // ✅ التحقق من صحة البيانات
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
        ]);

        // ✅ إضافة clinic_id تلقائياً من المستخدم الحالي
        $data['clinic_id'] = Auth::user()->clinic_id;

        // ✅ إنشاء التشخيص
        $diagnosis = LaserDiagnosis::create([
            'clinic_id' => $data['clinic_id'],
            'patient_id' => $data['patient_id'],
            'diagnosis_data' => $request->all(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم حفظ التشخيص بنجاح',
            'data' => $diagnosis,
        ], 201);

    } catch (ValidationException $e) {
        // ✅ لو البيانات غير صحيحة (مثلاً رقم مريض مش موجود)
        return response()->json([
            'status' => false,
            'message' => 'خطأ في البيانات المدخلة',
            'errors' => $e->errors(),
        ], 422);

    } catch (\Exception $e) {
        // ✅ أي خطأ عام تاني (احتياطي)
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ غير متوقع',
            'error' => $e->getMessage(),
        ], 500);
    }
}


    // ✅ Show (single record)
    public function show($id)
    {
        $diagnosis = LaserDiagnosis::findOrFail($id);

        return response()->json($diagnosis->diagnosis_data);
    }

    // ✅ Update
    public function update(Request $request, $id)
    {
        $diagnosis = LaserDiagnosis::findOrFail($id);

        $diagnosis->update([
            'diagnosis_data' => $request->all(),
        ]);

        return response()->json($diagnosis->diagnosis_data);
    }

    // ✅ Delete (Soft Delete)
    public function destroy($id)
    {
        $diagnosis = LaserDiagnosis::findOrFail($id);
        $diagnosis->delete();

        return response()->json(['message' => 'Diagnosis soft deleted.']);
    }

    // ✅ Index (All active records)


    // ✅ Optional: Show soft-deleted if needed
    public function trashed()
    {
        return response()->json(
            LaserDiagnosis::onlyTrashed()->get()->pluck('diagnosis_data')
        );
    }
}
