<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\LaserPlan;
use App\Models\user\LaserSession;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PhysicalTherapySession;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class LaserPlansController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;

        // التحقق من صحة patient_id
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

        $plans = LaserPlan::select(
            'id',
            'patient_id',
            'clinic_id',
            'laser_type_id',
            'laser_treatment_plan_id',
            'frequency',
            'start_date',
            'session_count',
            'notes',
            'diagnosis_id',
            'wavelength',
            'energy_intensity',
            'pulse_width',
            'spot_size',
            'cooling_settings',
            'created_at',
            'updated_at',
            'deleted_at'
        )
            ->where('clinic_id', $clinicId)
            ->where('patient_id', $request->patient_id)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'الخطط العلاجية الخاصة بالمريض',
            'data' => $plans
        ]);
    }



    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'laser_type_id' => 'required|exists:laser_types,id',
                'laser_treatment_plan_id' => 'required|exists:laser_treatment_plans,id',
                'patient_id' => 'required|exists:patients,id',
                'start_date' => 'required|date',
                'frequency' => 'required|in:Daily,Every other day,Twice a week,Three times a week,Once a week',
                'session_count' => 'required|integer|min:1',
                'notes' => 'nullable|string',
                'diagnosis_id' => 'nullable|exists:laser_diagnoses,id',  // لو أضفت diagnosis_id
                'wavelength' => 'nullable|string',
                'energy_intensity' => 'nullable|string',
                'pulse_width' => 'nullable|string',
                'spot_size' => 'nullable|string',
                'cooling_settings' => 'nullable|string',
            ]);


            $clinicId = Auth::user()->clinic_id;

            $plan = LaserPlan::create([
                'laser_type_id' => $data['laser_type_id'],
                'laser_treatment_plan_id' => $data['laser_treatment_plan_id'],
                'patient_id' => $data['patient_id'],
                'clinic_id' => $clinicId,
                'start_date' => $data['start_date'],
                'frequency' => $data['frequency'],
                'session_count' => $data['session_count'],
                'notes' => $data['notes'] ?? null,

                'diagnosis_id' => $data['diagnosis_id'] ?? null,
                'wavelength' => $data['wavelength'] ?? null,
                'energy_intensity' => $data['energy_intensity'] ?? null,
                'pulse_width' => $data['pulse_width'] ?? null,
                'spot_size' => $data['spot_size'] ?? null,
                'cooling_settings' => $data['cooling_settings'] ?? null,
            ]);


            // توليد الجلسات بناءً على التردد
            $sessions = [];
            $start = Carbon::parse($data['start_date']);

            for ($i = 0; $i < $data['session_count']; $i++) {
                $sessions[] = [
                    'plan_id' => $plan->id,
                    'patient_id' => $data['patient_id'], // ✅ إضافة
                    'clinic_id' => $clinicId,            // ✅ إضافة
                    'session_date' => $start->copy(),
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                switch ($data['frequency']) {
                    case 'Daily':
                        $start->addDay();
                        break;
                    case 'Every other day':
                        $start->addDays(2);
                        break;
                    case 'Twice a week':
                        $start->addDays(3); // تقريبي
                        break;
                    case 'Three times a week':
                        $start->addDays(2); // تقريبي
                        break;
                    case 'Once a week':
                        $start->addWeek();
                        break;
                }
            }


            LaserSession::insert($sessions);

            return response()->json([
                'status' => true,
                'message' => 'تم إنشاء خطة العلاج والجلسات بنجاح',
                'data' => $plan->load(['sessions']),
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422));
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل في إنشاء الخطة',
                'error' => $e->getMessage()
            ], 500));
        }
    }


    public function show($id)
    {
        $plan = LaserPlan::with(['laser_types', 'laser_treatment_plan'])->find($id);

        if (!$plan || $plan->clinic_id !== Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'الخطة غير موجودة'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $plan
        ]);
    }


    public function update(Request $request, $id)
    {
        try {
            $plan = LaserPlan::find($id);

            if (!$plan) {
                return response()->json([
                    'status' => false,
                    'message' => 'الخطة غير موجودة'
                ], 404);
            }

            $data = $request->validate([
                'laser_type_id' => 'sometimes|exists:laser_types,id',
                'laser_treatment_plan_id' => 'sometimes|exists:laser_treatment_plans,id',
                'session_count' => 'sometimes|integer|min:1',
                'frequency' => 'sometimes|in:Daily,Every other day,Twice a week,Three times a week,Once a week',
                'start_date' => 'nullable|date',
                'notes' => 'nullable|string',

                'diagnosis_id' => 'nullable|exists:laser_diagnoses,id',
                'wavelength' => 'nullable|string',
                'energy_intensity' => 'nullable|string',
                'pulse_width' => 'nullable|string',
                'spot_size' => 'nullable|string',
                'cooling_settings' => 'nullable|string',
            ]);

            $plan->update($data);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الخطة بنجاح',
                'data' => $plan
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => false,
                'message' => 'خطأ في البيانات المدخلة',
                'errors' => $e->errors()
            ], 422);
        }
    }


    public function destroy($id)
    {
        $plan = LaserPlan::find($id);

        if (!$plan) {
            return response()->json([
                'status' => false,
                'message' => 'الخطة غير موجودة'
            ], 404);
        }

        $plan->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم حذف الخطة بنجاح'
        ]);
    }
}
