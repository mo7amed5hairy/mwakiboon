<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

use App\Models\user\Patient;
use App\Models\user\PatientPrescription;
use App\Models\user\PatientPrescriptionItem;

use App\Http\Resources\PatientPrescriptionResource;

class PatientPrescriptionController extends Controller
{
    // public function index(Request $request)
    // {
    //     $clinicId = Auth::user()->clinic_id;

    //     $prescriptions = PatientPrescription::with(['clinic', 'patient', 'items.medicine', 'items.dose', 'patient.doctor'])
    //         ->where('clinic_id', $clinicId)
    //         ->latest()
    //         ->paginate(10);

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم جلب البيانات بنجاح',
    //         'data' => PatientPrescriptionResource::collection($prescriptions->items()),
    //     ]);
    // }
    
    
    public function index(Request $request)
{
    $clinicId = Auth::user()->clinic_id;
    $patientId = $request->input('patient_id');

    $query = PatientPrescription::with([
        'clinic',
        'patient',
        'items.medicine',
        'items.dose',
        'patient.doctor'
    ])->where('clinic_id', $clinicId)
      ->latest();

    // فلترة لو اتبعت patient_id
    if ($patientId) {
        $query->where('patient_id', $patientId);
    }

    $prescriptions = $query->paginate(10);

    return response()->json([
        'status' => true,
        'message' => 'تم جلب البيانات بنجاح',
        // بنرجع الـ collection كاملة علشان الـ pagination
        'data' => PatientPrescriptionResource::collection($prescriptions)
    ]);
}


    // public function store(Request $request)
    // {
    //     try {
    //         $data = $request->validate([
    //             'patient_id' => 'required|exists:patients,id',
    //             'notes' => 'nullable|string',
    //             'items' => 'required|array|min:1',
    //             'items.*.medicine_id' => 'required|exists:medications,id',
    //             'items.*.medication_dose_id' => 'required|exists:medication_doses,id',
    //             'items.*.notes' => 'nullable|string',
    //         ]);

    //         $clinicId = Auth::user()->clinic_id;

    //         // ✅ تأكد من عدم تكرار نفس الدواء بنفس الجرعة داخل نفس الروشتة
    //         $combinationSet = [];

    //         foreach ($data['items'] as $index => $item) {
    //             $key = $item['medicine_id'] . '-' . $item['medication_dose_id'];
    //             if (in_array($key, $combinationSet)) {
    //                 throw ValidationException::withMessages([
    //                     "items.$index" => ['لا يمكن تكرار نفس الدواء بنفس الجرعة داخل نفس الروشتة.'],
    //                 ]);
    //             }
    //             $combinationSet[] = $key;
    //         }

    //         // ✅ إنشاء الروشتة
    //         $prescription = PatientPrescription::create([
    //             'clinic_id' => $clinicId,
    //             'patient_id' => $data['patient_id'],
    //             'notes' => $data['notes'] ?? null,
    //         ]);

    //         // ✅ إنشاء العناصر
    //         foreach ($data['items'] as $item) {
    //             PatientPrescriptionItem::create([
    //                 'patient_prescription_id' => $prescription->id,
    //                 'medicine_id' => $item['medicine_id'],
    //                 'medication_dose_id' => $item['medication_dose_id'],
    //                 'notes' => $item['notes'] ?? null,
    //             ]);
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم إنشاء الروشتة بنجاح',
    //             'data' => new PatientPrescriptionResource(
    //                 $prescription->load('items.medicine', 'items.dose', 'patient', 'clinic')
    //             ),
    //         ], 201);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'خطأ في التحقق من البيانات',
    //             'errors' => $e->errors(),
    //         ], 422));
    //     }
    // }



public function store(Request $request)
{
    try {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medications,id',
            'items.*.medication_dose_id' => 'required|exists:medication_doses,id',
            'items.*.notes' => 'nullable|string',
        ]);

        $clinicId = Auth::user()->clinic_id;

        // 🔍 احضار doctor_id الخاص بالمريض
        $doctorId = Patient::where('id', $data['patient_id'])->value('doctor_id');

        // 🔒 منع التكرار داخل الروشتة
        $combinationSet = [];

        foreach ($data['items'] as $index => $item) {
            $key = $item['medicine_id'] . '-' . $item['medication_dose_id'];
            if (in_array($key, $combinationSet)) {
                throw ValidationException::withMessages([
                    "items.$index" => ['لا يمكن تكرار نفس الدواء بنفس الجرعة داخل نفس الروشتة.'],
                ]);
            }
            $combinationSet[] = $key;
        }

        // ➕ إنشاء الروشتة
        $prescription = PatientPrescription::create([
            'clinic_id' => $clinicId,
            'patient_id' => $data['patient_id'],
            'doctor_id' => $doctorId, // ← بص هنا
            'notes' => $data['notes'] ?? null,
        ]);

        // ➕ إنشاء العناصر
        foreach ($data['items'] as $item) {
            PatientPrescriptionItem::create([
                'patient_prescription_id' => $prescription->id,
                'medicine_id' => $item['medicine_id'],
                'medication_dose_id' => $item['medication_dose_id'],
                'notes' => $item['notes'] ?? null,
            ]);
        }

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء الروشتة بنجاح',
            'data' => new PatientPrescriptionResource(
                $prescription->load('items.medicine', 'items.dose', 'patient', 'clinic')
            ),
        ], 201);

    } catch (ValidationException $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'خطأ في التحقق من البيانات',
            'errors' => $e->errors(),
        ], 422));
    }
}



    public function update(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'notes' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.medicine_id' => 'required|exists:medications,id',
                'items.*.medication_dose_id' => 'required|exists:medication_doses,id',
                'items.*.notes' => 'nullable|string',
            ]);

            $clinicId = Auth::user()->clinic_id;

            $prescription = PatientPrescription::where('clinic_id', $clinicId)->findOrFail($id);

            // تعديل بيانات الروشتة الأساسية
            $prescription->update([
                'notes' => $data['notes'] ?? null,
            ]);

            // منع التكرار داخل نفس الطلب (request)
            $uniqueCheck = collect($data['items'])->map(function ($item) {
                return $item['medicine_id'] . '-' . $item['medication_dose_id'];
            });

            if ($uniqueCheck->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'items' => ['لا يمكن تكرار نفس الدواء بنفس الجرعة داخل نفس الروشتة.']
                ]);
            }

            // استعلام العناصر الموجودة مسبقًا
            $existingItems = $prescription->items()
                ->get()
                ->map(function ($item) {
                    return $item->medicine_id . '-' . $item->medication_dose_id;
                })
                ->toArray();

            foreach ($data['items'] as $item) {
                $key = $item['medicine_id'] . '-' . $item['medication_dose_id'];

                if (!in_array($key, $existingItems)) {
                    $prescription->items()->create([
                        'medicine_id' => $item['medicine_id'],
                        'medication_dose_id' => $item['medication_dose_id'],
                        'notes' => $item['notes'] ?? null,
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الروشتة بنجاح',
                'data' => new PatientPrescriptionResource(
                    $prescription->load('items.medicine', 'items.dose', 'patient', 'clinic')
                ),
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        }
    }





    public function show($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $prescription = PatientPrescription::with(['clinic', 'patient', 'items.medicine', 'items.dose'])
            ->where('clinic_id', $clinicId)
            ->find($id);

        if (!$prescription) {
            return response()->json([
                'status' => false,
                'message' => 'الروشتة غير موجودة أو لا تنتمي لنفس العيادة',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => new PatientPrescriptionResource($prescription),
        ]);
    }

    public function destroy($id)
    {
        $clinicId = Auth::user()->clinic_id;

        $prescription = PatientPrescription::where('clinic_id', $clinicId)->find($id);

        if (!$prescription) {
            return response()->json([
                'status' => false,
                'message' => 'الروشتة غير موجودة أو لا تنتمي لنفس العيادة',
            ], 404);
        }

        $prescription->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الروشتة بنجاح',
        ]);
    }
}
