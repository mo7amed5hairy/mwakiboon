<?php

namespace App\Http\Controllers\mobile;

use Carbon\Carbon;
use App\Models\User;
use App\Models\user\Appointment;
use App\Models\user\Patient;
use App\Models\user\ClinicLab;
use App\Models\user\MainStore;
use App\Models\user\ClinicTest;
use App\Models\user\SubStoreStock;
use App\Models\user\InsurancePrice;
use App\Models\user\ClinicProcedure;
use App\Models\user\CoverageCategory;
use App\Models\user\DoctorCommition;
use App\Models\admin\ClinicsSpecilization;
use App\Http\Resources\ClinicsSpecilizationResource;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use App\Models\user\SubStore;
use App\Models\admin\Employee;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\admin\MainDepartment;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;


class DoctorsController extends Controller
{





    // public function doctorSpecilizations()
    // {
    //     try {
            
    //         $user = auth('patient')->user();

    //       $clinicId = optional($user->clinic)->id;

    //         if (!$clinicId) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'Clinic not found for this patient'
    //             ], 404);
    //         }



    //         $doctors = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
    //             ->where('is_dr', '1')
    //             ->where('clinic_id', $clinicId)
    //             ->get();

    //         $result = $doctors->map(function ($doctor) {
    //             return [
    //                 'id' => $doctor->id,
    //                 'name' => $doctor->name,
    //                  'specilization_name' => $doctor->MainSpecilization?->specilization_name,
    //             ];
    //         });

    //         return response()->json([
    //             'status' => true,
    //             'data' => $result,
    //         ]);
    //     } catch (\Exception $e) {
    //         throw new HttpResponseException(response()->json([
    //             'error' => 'Failed to fetch doctors.',
    //             'status' => false,
    //             'message' => $e->getMessage()
    //         ], 500));
    //     }
    // }



public function getClinicSpecilizations(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'clinic_id' => 'required|exists:clinics,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first()
                ], 422)
            );
        }

        $clinicId = $request->clinic_id;

        $data = DB::table('main_specilizations')
            ->join(
                'clinics_specilizations',
                'main_specilizations.id',
                '=',
                'clinics_specilizations.main_specilization_id'
            )
            ->where('clinics_specilizations.clinic_id', $clinicId)
            ->whereNull('main_specilizations.deleted_at')
            ->select(
                'main_specilizations.id',
                'main_specilizations.specilization_name'
            )
            ->distinct()
            ->get();

        return response()->json([
            'status' => true,
            'data' => $data
        ]);

    } catch (\Exception $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'حدث خطأ ما فى جلب بيانات تخصصات العيادة',
            'error' => $e->getMessage()
        ], 500));
    }
}




public function doctorSpecilizations(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'clinic_id' => 'required|exists:clinics,id',
            'specilization_id' => 'nullable|exists:main_specilizations,id',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(
                response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first()
                ], 422)
            );
        }

        $clinicId = $request->clinic_id;
        $specilizationId = $request->specilization_id;

        $doctors = Employee::with(['clinic', 'MainDepartment', 'MainSpecilization'])
            ->where('is_dr', '1')
            ->where('clinic_id', $clinicId)

            // ✅ تأكد إن تخصص الدكتور مسموح في العيادة
            ->whereIn('specilazation_id', function ($subQuery) use ($clinicId) {
                $subQuery->select('main_specilization_id')
                    ->from('clinics_specilizations')
                    ->where('clinic_id', $clinicId);
            })

            // ✅ لو التخصص اتبعت
            ->when($specilizationId, function ($query) use ($specilizationId) {
                $query->where('specilazation_id', $specilizationId);
            })

            ->get();

        $result = $doctors->map(function ($doctor) {
            return [
                'id' => $doctor->id,
                'name' => $doctor->name,
                'specilization_name' =>
                    $doctor->MainSpecilization?->specilization_name,
            ];
        });

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);

    } catch (\Exception $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'حدث خطأ ما فى جلب البيانات',
            'error' => $e->getMessage()
        ], 500));
    }
}





public function getDoctorAvailableSlots(Request $request)
{
    $doctorId = $request->doctor_id;
    $clinicId = $request->clinic_id;
    $date = $request->date ?? Carbon::today()->toDateString();

    if (!$doctorId) {
        return response()->json([
            'status' => false,
            'message' => 'برجاء إدخال رقم الدكتور'
        ], 422);
    }


    // ✅ التأكد من أن الموظف دكتور ويتبع نفس العيادة
    $doctor = Employee::where('id', $doctorId)
        ->where('is_dr', '1')
        ->where('clinic_id', $clinicId)
        ->first();

    if (!$doctor) {
        return response()->json([
            'status' => false,
            'message' => 'الدكتور غير موجود أو غير تابع للعيادة'
        ], 404);
    }

    // ✅ أوقات الدوام
    $dutyStart = $doctor->duty_start_date;
    $dutyEnd   = $doctor->duty_end_date;

    if (!$dutyStart || !$dutyEnd) {
        return response()->json([
            'status' => false,
            'message' => 'لم يتم تحديد مواعيد دوام الدكتور'
        ], 422);
    }

    // ✅ slot interval (افتراضي 30 دقيقة)
    $slotInterval = $doctor->clinic?->slot_interval ?? 30;

    // ✅ المواعيد المحجوزة في نفس اليوم
    // $appointments = Appointment::where('clinic_id', $clinicId)
    //     ->where('doctor_id', $doctorId)
    //     ->where('date', $date)
    //     ->get(['start_time', 'end_time']);
    
    $appointments = Appointment::where('clinic_id', $clinicId)
    ->where('doctor_id', $doctorId)
    ->where('date', $date)
    ->whereIn('status', ['pending', 'confirmed']) // فقط المواعيد الفعلية
    ->get(['start_time', 'end_time']);


    // ✅ بداية ونهاية اليوم
    $start = Carbon::parse($date . ' ' . $dutyStart);
    $end   = Carbon::parse($date . ' ' . $dutyEnd);

    $freeSlots = [];
    $current = clone $start;

    while ($current->lt($end)) {
        $slotEnd = (clone $current)->addMinutes($slotInterval);

        // ❌ نتأكد إن الـ slot مش خارج الدوام
        if ($slotEnd->gt($end)) {
            break;
        }

        // ❌ نتأكد إن مفيش حجز متداخل
        $isBooked = $appointments->contains(function ($a) use ($current, $slotEnd, $date) {
            $aStart = Carbon::parse($date . ' ' . $a->start_time);
            $aEnd   = Carbon::parse($date . ' ' . $a->end_time);

            return $current < $aEnd && $slotEnd > $aStart;
        });

        if (!$isBooked) {
            $freeSlots[] = [
                'start_time' => $current->format('H:i'),
                'end_time'   => $slotEnd->format('H:i'),
            ];
        }

        $current = $slotEnd;
    }

    return response()->json([
        'status' => true,
        'doctor' => [
            'id'   => $doctor->id,
            'name' => $doctor->name,
        ],
        'date' => $date,
        'duty' => [
            'start' => $dutyStart,
            'end'   => $dutyEnd,
        ],
        'slot_interval' => $slotInterval,
        'free_slots' => $freeSlots
    ]);
}



public function getPatientItemsFromToken(Request $request)
{
    $validator = Validator::make($request->all(), [
        'doctor_id' => 'required|exists:employees,id',
    ]);

    if ($validator->fails()) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Validation Error',
            'errors' => $validator->errors()
        ], 422));
    }

        $credential = auth('patient')->user();
        $patient = $credential->patient()->first();
        
        $patient_id = $patient?->id;

    $type = 'procedure'; // النوع ثابت
    $clinic_id = $request->clinic_id;

    $patient = Patient::withTrashed()->find($patient_id);
    if (!$patient) {
        return response()->json([
            'status' => false,
            'message' => 'المريض غير موجود.',
        ], 404);
    }

    if ($patient->trashed()) {
        return response()->json([
            'status' => false,
            'message' => 'المريض تم حذفه.',
        ], 410);
    }

    $paymentMethod = $patient->payment_method;
    $data = [];

    // ===== حالة خاصة: لو مبعوت doctor_id ومع النوع procedure (نفس السلوك القديم) =====
    if ($request->filled('doctor_id') && $type === 'procedure') {
        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->findOrFail($request->doctor_id);

        $doctorSpecId = $doctor->specilazation_id;

        $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
            ->where('main_specilization_id', $doctorSpecId)
            ->first();

        if (!$clinicSpec) {
            return response()->json([
                'status' => true,
                'data' => [],
                'message' => 'لا يوجد تخصص مرتبط بهذا الدكتور في هذه العيادة'
            ]);
        }

        $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
            ->where('clinic_specialization_id', $clinicSpec->id)
            ->get();

        // جلب نسبة التغطية لو الدفع تأمين
        $coveragePercentage = 0;
        if ($paymentMethod === 'insurance' && $patient->coverage_category_id) {
            $coverage = CoverageCategory::find($patient->coverage_category_id);
            $coveragePercentage = $coverage?->coverage_percentage ?? 0;
        }

        $items = $procedures->map(function ($procedure) use ($paymentMethod, $patient, $clinic_id, $coveragePercentage) {
            if ($paymentMethod === 'insurance') {
                $insurancePrice = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'procedure',
                    'item_id' => $procedure->id
                ])->first();

                $basePrice = $insurancePrice?->special_price ?? $procedure->price;
                $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                $patientPayable   = $basePrice - $insuranceCovered;

                return [
                    'id' => $procedure->id,
                    'name' => $procedure->procedure_name,
                    'price' => $patientPayable,
                    'insurance_covered_amount' => $insuranceCovered,
                ];
            } else {
                return [
                    'id' => $procedure->id,
                    'name' => $procedure->procedure_name,
                    'price' => $procedure->price,
                    'insurance_covered_amount' => 0,
                ];
            }
        })->values();

        $data[] = [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'type_id' => 'doctor',
            'items' => $items,
        ];

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    // باقي الدالة كما هي (حالة الكاش والتأمين) مع النوع procedure فقط
    // يمكن إعادة استخدام جميع الكود كما في الدالة الأصلية لكن حذف أي تحقق أو case للأنواع الأخرى

    // ===== حالة الكاش =====
    if ($paymentMethod === 'cash') {
        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->find($request->doctor_id);

        if ($doctor) {
            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                ->where('main_specilization_id', $doctor->specilazation_id)
                ->first();

            if ($clinicSpec) {
                $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                    ->where('clinic_specialization_id', $clinicSpec->id)
                    ->get();

                $items = $procedures->map(function ($procedure) {
                    return [
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $procedure->price
                    ];
                })->values();

                $data[] = [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    'type_id' => 'doctor',
                    'items' => $items,
                ];
            }
        }

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    // ===== حالة التأمين =====
    if ($paymentMethod === 'insurance') {
        $coveragePercentage = 0;
        if ($patient->coverage_category_id) {
            $coveragePercentage = CoverageCategory::where('id', $patient->coverage_category_id)
                ->value('coverage_percentage') ?? 0;
        }

        $doctor = Employee::where('clinic_id', $clinic_id)
            ->where('is_dr', '1')
            ->find($request->doctor_id);

        if ($doctor) {
            $clinicSpec = ClinicsSpecilization::where('clinic_id', $clinic_id)
                ->where('main_specilization_id', $doctor->specilazation_id)
                ->first();

            if ($clinicSpec) {
                $procedures = ClinicProcedure::where('clinic_id', $clinic_id)
                    ->where('clinic_specialization_id', $clinicSpec->id)
                    ->get();

                $insurancePrices = InsurancePrice::where([
                    'clinic_id' => $clinic_id,
                    'company_id' => $patient->insurance_company_id,
                    'item_type' => 'procedure'
                ])->get()->keyBy('item_id');

                $openedInvoice = PatientInvoice::with('items')
                    ->where('clinic_id', $clinic_id)
                    ->where('patient_id', $patient->id)
                    ->where('status', 'opened')
                    ->first();

                $invoiceItems = collect();
                if ($openedInvoice) {
                    $invoiceItems = $openedInvoice->items->where('item_type', 'procedure');
                }

                $items = $procedures->map(function ($procedure) use ($insurancePrices, $invoiceItems, $coveragePercentage) {
                    $matchedInvoiceItem = $invoiceItems->firstWhere('item_id', $procedure->id);

                    $basePrice = $insurancePrices[$procedure->id]->special_price ?? $procedure->price;
                    $insuranceCovered = ($basePrice * $coveragePercentage) / 100;
                    $patientPayable   = $basePrice - $insuranceCovered;

                    return [
                        'id' => $procedure->id,
                        'name' => $procedure->procedure_name,
                        'price' => $patientPayable,
                        'insurance_covered_amount' => $insuranceCovered,
                        'source_id' => $matchedInvoiceItem?->source_id ?? null,
                    ];
                })->values();

                $data[] = [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    'type_id' => 'doctor',
                    'items' => $items,
                ];
            }
        }

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    return response()->json([
        'status' => true,
        'data' => $data,
    ]);
}







// public function takeAppointment(Request $request)
// {
//     $user = auth('patient')->user(); // المريض من التوكن
//     if (!$user) {
//         return response()->json([
//             'status' => false,
//             'message' => 'المريض غير مصرح له أو غير مسجل الدخول.',
//         ], JsonResponse::HTTP_UNAUTHORIZED);
//     }

//     $validator = Validator::make($request->all(), [
//         'procedure_id'  => 'required|exists:clinic_procedures,id',
//         'doctor_id'     => 'required|exists:employees,id',
//         'duration'      => 'required|integer|min:1',
//         'date'          => 'required|date',
//         'start_time'    => 'required|date_format:H:i',
//         'notes'         => 'nullable|string',
//     ]);

//     if ($validator->fails()) {
//         return response()->json([
//             'status'  => false,
//             'message' => 'Validation Error',
//             'errors'  => $validator->errors()
//         ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
//     }

//     $data = $validator->validated();
//     $clinic_id = $user->clinic->id;

//     // تحقق أن التاريخ ليس قديماً
//     if (Carbon::parse($data['date'])->isBefore(Carbon::today())) {
//         return response()->json([
//             'status' => false,
//             'message' => 'لا يمكن حجز موعد بتاريخ قديم.',
//         ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
//     }

//     // تحقق إن الدكتور موجود ومسجل كدكتور وجلب التخصص
//     $doctor = Employee::with('apiMainSpecilization')
//         ->where('id', $data['doctor_id'])
//         ->where('is_dr', '1')
//         ->first();

//     if (!$doctor) {
//         return response()->json([
//             'status' => false,
//             'message' => 'الدكتور غير موجود أو غير مسجل كدكتور.',
//         ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
//     }

//     // تحقق من تطابق العيادات
//     if ($doctor->clinic_id != $clinic_id) {
//         return response()->json([
//             'status' => false,
//             'message' => 'رقم عيادة الدكتور لا يطابق رقم عيادة المستخدم.',
//         ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
//     }

//     $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
//     $endTime = $startTime->copy()->addMinutes($data['duration']);

//     // تضارب الدكتور
//     $doctorConflict = Appointment::where('clinic_id', $clinic_id)
//         ->where('doctor_id', $data['doctor_id'])
//         ->where('date', $data['date'])
//         ->whereNotIn('status', ['cancelled', 'completed'])
//         ->where(function ($query) use ($startTime, $endTime) {
//             $query->where('start_time', '<', $endTime->format('H:i:s'))
//                   ->where('end_time', '>', $startTime->format('H:i:s'));
//         })->exists();

//     if ($doctorConflict) {
//         return response()->json([
//             'status' => false,
//             'message' => 'يوجد موعد آخر لهذا الدكتور في هذا الوقت.',
//         ], JsonResponse::HTTP_CONFLICT);
//     }

//     // تضارب المريض
//     $patientConflict = Appointment::where('clinic_id', $clinic_id)
//         ->where('patient_id', $user->patient->id)
//         ->where('date', $data['date'])
//         ->whereNotIn('status', ['cancelled', 'completed'])
//         ->where(function ($query) use ($startTime, $endTime) {
//             $query->where('start_time', '<', $endTime->format('H:i:s'))
//                   ->where('end_time', '>', $startTime->format('H:i:s'));
//         })->exists();

//     if ($patientConflict) {
//         return response()->json([
//             'status' => false,
//             'message' => 'المريض لديه موعد آخر في هذا الوقت.',
//         ], JsonResponse::HTTP_CONFLICT);
//     }

//     // حفظ البيانات
//     $appointment = Appointment::create([
//         'clinic_id'     => $clinic_id,
//         'patient_id'    => $user->patient->id,
//         'procedure_id'  => $data['procedure_id'],
//         'doctor_id'     => $data['doctor_id'],
//         'duration'      => $data['duration'],
//         'date'          => $data['date'],
//         'start_time'    => $data['start_time'],
//         'end_time'      => $endTime->format('H:i'),
//         'status'        => 'pending',
//         'notes'         => $data['notes'] ?? null,
//     ]);

//     // إعداد البيانات للـ response بدون الحاجة لتعديل الجدول
//     $responseData = [
//         // 'id' => $appointment->id,
//         // 'clinic_id' => $appointment->clinic_id,
//         // 'patient_id' => $appointment->patient_id,
//         // 'procedure_id' => $appointment->procedure_id,
//         // 'doctor_id' => $appointment->doctor_id,
//         'doctor_name' => $doctor->name,
//         'doctor_specialization' => $doctor->apiMainSpecilization->specilization_name ?? null,
//         'duration' => $appointment->duration,
//         'date' => $appointment->date,
//         'start_time' => $appointment->start_time,
//         'end_time' => $appointment->end_time,
//         'status' => $appointment->status,
//         // 'notes' => $appointment->notes,
//         // 'created_at' => $appointment->created_at,
//         // 'updated_at' => $appointment->updated_at,
//     ];


//     return response()->json([
//         'status' => true,
//         'message' => 'تم إنشاء الموعد بنجاح',
//         'appointment' => $responseData
//     ]);
// }









public function takeAppointment(Request $request)
{
    $user = auth('patient')->user(); // المريض من التوكن
    if (!$user) {
        return response()->json([
            'status' => false,
            'message' => 'المريض غير مصرح له أو غير مسجل الدخول.',
        ], JsonResponse::HTTP_UNAUTHORIZED);
    }

    // ✅ تحقق من وجود علاقة المريض بالعيادة
    $clinicPatient = $user->clinicRelation; // استخدم نفس المنهجية
    if (!$clinicPatient) {
        return response()->json([
            'status' => false,
            'message' => 'المريض غير مرتبط بأي عيادة.',
        ], JsonResponse::HTTP_UNAUTHORIZED);
    }

    $validator = Validator::make($request->all(), [
        'procedure_id'  => 'required|exists:clinic_procedures,id',
        'doctor_id'     => 'required|exists:employees,id',
        'duration'      => 'required|integer|min:1',
        'date'          => 'required|date',
        'start_time'    => 'required|date_format:H:i',
        'notes'         => 'nullable|string',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => false,
            'message' => 'Validation Error',
            'errors'  => $validator->errors()
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    $data = $validator->validated();
    $clinic_id = $clinicPatient->clinic_id; // بدل $user->clinic->id
    $patient_id = $clinicPatient->patient_id; // بدل $user->patient->id

    // تحقق أن التاريخ ليس قديماً
    if (Carbon::parse($data['date'])->isBefore(Carbon::today())) {
        return response()->json([
            'status' => false,
            'message' => 'لا يمكن حجز موعد بتاريخ قديم.',
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    // تحقق إن الدكتور موجود ومسجل كدكتور وجلب التخصص
    $doctor = Employee::with('apiMainSpecilization')
        ->where('id', $data['doctor_id'])
        ->where('is_dr', '1')
        ->first();

    if (!$doctor) {
        return response()->json([
            'status' => false,
            'message' => 'الدكتور غير موجود أو غير مسجل كدكتور.',
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    // تحقق من تطابق العيادات
    if ($doctor->clinic_id != $clinic_id) {
        return response()->json([
            'status' => false,
            'message' => 'رقم عيادة الدكتور لا يطابق رقم عيادة المستخدم.',
        ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    }

    $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
    $endTime = $startTime->copy()->addMinutes($data['duration']);

    // تضارب الدكتور
    $doctorConflict = Appointment::where('clinic_id', $clinic_id)
        ->where('doctor_id', $data['doctor_id'])
        ->where('date', $data['date'])
        ->whereNotIn('status', ['cancelled', 'completed'])
        ->where(function ($query) use ($startTime, $endTime) {
            $query->where('start_time', '<', $endTime->format('H:i:s'))
                  ->where('end_time', '>', $startTime->format('H:i:s'));
        })->exists();

    if ($doctorConflict) {
        return response()->json([
            'status' => false,
            'message' => 'يوجد موعد آخر لهذا الدكتور في هذا الوقت.',
        ], JsonResponse::HTTP_CONFLICT);
    }

    // تضارب المريض
    $patientConflict = Appointment::where('clinic_id', $clinic_id)
        ->where('patient_id', $patient_id)
        ->where('date', $data['date'])
        ->whereNotIn('status', ['cancelled', 'completed'])
        ->where(function ($query) use ($startTime, $endTime) {
            $query->where('start_time', '<', $endTime->format('H:i:s'))
                  ->where('end_time', '>', $startTime->format('H:i:s'));
        })->exists();

    if ($patientConflict) {
        return response()->json([
            'status' => false,
            'message' => 'المريض لديه موعد آخر في هذا الوقت.',
        ], JsonResponse::HTTP_CONFLICT);
    }

    // حفظ البيانات
    $appointment = Appointment::create([
        'clinic_id'     => $clinic_id,
        'patient_id'    => $patient_id,
        'procedure_id'  => $data['procedure_id'],
        'doctor_id'     => $data['doctor_id'],
        'duration'      => $data['duration'],
        'date'          => $data['date'],
        'start_time'    => $data['start_time'],
        'end_time'      => $endTime->format('H:i'),
        'status'        => 'pending',
        'notes'         => $data['notes'] ?? null,
    ]);

    // إعداد البيانات للـ response بدون الحاجة لتعديل الجدول
    $responseData = [
        // 'id' => $appointment->id,
        // 'clinic_id' => $appointment->clinic_id,
        // 'patient_id' => $appointment->patient_id,
        // 'procedure_id' => $appointment->procedure_id,
        // 'doctor_id' => $appointment->doctor_id,
        'doctor_name' => $doctor->name,
        'doctor_specialization' => $doctor->apiMainSpecilization->specilization_name ?? null,
        'duration' => $appointment->duration,
        'date' => $appointment->date,
        'start_time' => $appointment->start_time,
        'end_time' => $appointment->end_time,
        'status' => $appointment->status,
        // 'notes' => $appointment->notes,
        // 'created_at' => $appointment->created_at,
        // 'updated_at' => $appointment->updated_at,
    ];


    return response()->json([
        'status' => true,
        'message' => 'تم إنشاء الموعد بنجاح',
        'appointment' => $responseData
    ]);
}



}
