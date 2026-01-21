<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Helpers\PriceHelper;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use Illuminate\Validation\Rule;
use App\Models\user\Appointment;
use App\Models\user\InsurancePrice;
use App\Events\PatientCheckedIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class AppointmentController extends Controller
{




// public function index(Request $request)
// {
//     $doctorId = $request->input('doctor_id');
//     $startDate = $request->input('start_date'); // التاريخ المرسل من الفرونت

//     if (!$doctorId) {
//         return response()->json([
//             'status' => false,
//             'message' => 'برجاء إدخال رقم الدكتور',
//         ], 422);
//     }

//     $clinicId = Auth::user()->clinic_id;

//     // التحقق من وجود الدكتور في نفس العيادة
//     $doctor = Employee::where('id', $doctorId)
//         ->where('clinic_id', $clinicId)
//         ->where('is_dr', '1')
//         ->first();

//     if (!$doctor) {
//         return response()->json([
//             'status' => false,
//             'message' => 'رقم الدكتور غير صحيح أو لا ينتمي لنفس العيادة',
//         ], 404);
//     }

//     // تحديد تاريخ البداية والنهاية (7 أيام)
//     $startDate = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::today();
//     $endDate = (clone $startDate)->addDays(6)->endOfDay(); // 7 أيام بالضبط

//     // استعلام المواعيد بعد التأكد من الدكتور والفترة الزمنية
//     $appointments = Appointment::with(['clinic', 'patient', 'procedure', 'doctor'])
//         ->where('doctor_id', $doctorId)
//         ->where('clinic_id', $clinicId)
//         ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
//         ->get();

//     // جلب بيانات الدوام من جدول الموظف (الدكتور)
//     $dutyStart = $doctor->duty_start_date;
//     $dutyEnd = $doctor->duty_end_date;

//     $startParts = $dutyStart ? explode(':', $dutyStart) : [null, null, null];
//     $endParts = $dutyEnd ? explode(':', $dutyEnd) : [null, null, null];

//     $slotInterval = $doctor->clinic?->slot_interval;

//     return response()->json([
//         'status' => true,
//         'duty_start_date' => $dutyStart,
//         'duty_end_date' => $dutyEnd,
//         'duty_start_hour' => $startParts[0],
//         'duty_start_minute' => $startParts[1],
//         'duty_end_hour' => $endParts[0],
//         'duty_end_minute' => $endParts[1],
//         'slot_interval' => $slotInterval,
//         'data' => $appointments->map(function ($a) use ($clinicId) {
//             $procedurePrice = $a->procedure?->price ?? 0;

//             if ($a->patient?->payment_method === 'insurance' && $a->procedure) {
//                 $insurancePrice = InsurancePrice::where([
//                     'clinic_id' => $clinicId,
//                     'company_id' => $a->patient->insurance_company_id,
//                     'item_type' => 'procedure',
//                     'item_id' => $a->procedure->id
//                 ])->first();

//                 $procedurePrice = $insurancePrice->special_price ?? $procedurePrice;
//             }

//             return [
//                 'id' => $a->id,
//                 'clinic' => $a->clinic?->clinic_name,
//                 'patient' => $a->patient?->patient_name,
//                 'doctor' => $a->doctor?->name,
//                 'procedure' => $a->procedure?->procedure_name,
//                 'procedure_price' => $procedurePrice,
//                 'duration' => $a->duration,
//                 'date' => $a->date,
//                 'start_time' => $a->start_time,
//                 'end_time' => $a->end_time,
//                 'status' => $a->status,
//                 'notes' => $a->notes,
//                 'created_at' => $a->created_at,
//             ];
//         }),
//     ]);
// }




public function index(Request $request)
{
    $doctorId = $request->input('doctor_id');
    $date = $request->input('start_date'); // التاريخ المرسل من الفرونت

    if (!$doctorId) {
        return response()->json([
            'status' => false,
            'message' => 'برجاء إدخال رقم الدكتور',
        ], 422);
    }

    if (!$date) {
        $date = Carbon::today()->toDateString();
    }

    $clinicId = Auth::user()->clinic_id;

    $doctor = Employee::where('id', $doctorId)
        ->where('clinic_id', $clinicId)
        ->where('is_dr', '1')
        ->first();

    if (!$doctor) {
        return response()->json([
            'status' => false,
            'message' => 'رقم الدكتور غير صحيح أو لا ينتمي لنفس العيادة',
        ], 404);
    }

    // استعلام المواعيد لهذا التاريخ فقط
    // $appointments = Appointment::with(['clinic', 'patient', 'procedure', 'doctor'])
    //     ->where('doctor_id', $doctorId)
    //     ->where('clinic_id', $clinicId)
    //     ->where('date', $date)
    //     ->get();
    
    
    $appointments = Appointment::with(['clinic', 'patient', 'procedure', 'doctor'])
        ->where('doctor_id', $doctorId)
        ->where('clinic_id', $clinicId)
        ->whereDate('date', '>=', Carbon::today()) // كل المواعيد من اليوم فصاعدًا
        ->get();


    $dutyStart = $doctor->duty_start_date;
    $dutyEnd = $doctor->duty_end_date;

    $startParts = $dutyStart ? explode(':', $dutyStart) : [null, null, null];
    $endParts = $dutyEnd ? explode(':', $dutyEnd) : [null, null, null];

    $slotInterval = $doctor->clinic?->slot_interval ?? 30;

    // ===== حساب المواعيد الفاضية للتاريخ المرسل فقط =====
    $slots = [];
    $start = Carbon::parse($date . ' ' . $dutyStart);
    $end = Carbon::parse($date . ' ' . $dutyEnd);
    $current = clone $start;

    while ($current->lt($end)) {
        $slotEnd = (clone $current)->addMinutes($slotInterval);

        // استثناء المواعيد الموجودة
        $overlap = $appointments->first(function ($a) use ($current, $slotEnd) {
            $aStart = Carbon::parse($a->date . ' ' . $a->start_time);
            $aEnd = Carbon::parse($a->date . ' ' . $a->end_time);
            return $current < $aEnd && $slotEnd > $aStart;
        });

        if (!$overlap) {
            $slots[] = [
                'start_time' => $current->format('H:i:s'),
                'end_time' => $slotEnd->format('H:i:s'),
            ];
        }

        $current = $slotEnd;
    }

    return response()->json([
        'status' => true,
        'duty_start_date' => $dutyStart,
        'duty_end_date' => $dutyEnd,
        'duty_start_hour' => $startParts[0],
        'duty_start_minute' => $startParts[1],
        'duty_end_hour' => $endParts[0],
        'duty_end_minute' => $endParts[1],
        'slot_interval' => $slotInterval,
        'data' => $appointments->map(function ($a) use ($clinicId) {
            $procedurePrice = $a->procedure?->price ?? 0;

            if ($a->patient?->payment_method === 'insurance' && $a->procedure) {
                $insurancePrice = InsurancePrice::where([
                    'clinic_id' => $clinicId,
                    'company_id' => $a->patient->insurance_company_id,
                    'item_type' => 'procedure',
                    'item_id' => $a->procedure->id
                ])->first();

                $procedurePrice = $insurancePrice->special_price ?? $procedurePrice;
            }

            return [
                'id' => $a->id,
                'clinic' => $a->clinic?->clinic_name,
                'patient' => $a->patient?->patient_name,
                'doctor' => $a->doctor?->name,
                'procedure' => $a->procedure?->procedure_name,
                'procedure_price' => $procedurePrice,
                'duration' => $a->duration,
                'date' => $a->date,
                'start_time' => $a->start_time,
                'end_time' => $a->end_time,
                'status' => $a->status,
                'notes' => $a->notes,
                'created_at' => $a->created_at,
            ];
        }),
        'free_slots' => $slots, // فقط slots الفاضية بعد استثناء المواعيد
    ]);
}












    public function store(Request $request)
    {
         
        
        $validator = Validator::make($request->all(), [
            'patient_id'    => 'required|exists:patients,id',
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
        $clinic_id = Auth::user()->clinic_id;

        // تحقق إن الدكتور موجود ومسجل كدكتور
        $doctor = Employee::where('id', $data['doctor_id'])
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
        $data['end_time'] = $endTime->format('H:i'); // تسيبه كده زي ما هو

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
            ->where('patient_id', $data['patient_id'])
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
            'patient_id'    => $data['patient_id'],
            'procedure_id'  => $data['procedure_id'],
            'doctor_id'     => $data['doctor_id'],
            'duration'      => $data['duration'],
            'date'          => $data['date'],
            'start_time'    => $data['start_time'],
            'end_time'      => $data['end_time'],
            'status'        => 'pending',
            'notes'         => $data['notes'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء الموعد بنجاح',
            'appointment' => $appointment
        ]);
    }



    // public function update(Request $request, $id)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'status' => [
    //             'required',
    //             Rule::in(['pending', 'cancelled', 'check-in', 'completed']),
    //         ],
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Validation errors',
    //             'errors' => $validator->errors()
    //         ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
    //     }

    //     $appointment = Appointment::find($id);

    //     if (!$appointment) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Appointment not found'
    //         ], 404);
    //     }

    //     // ✅ لو المستخدم بيطلب يعمل check-in
    //     if ($request->status === 'check-in') {
    //         // 1️⃣ تحقق إن التاريخ هو تاريخ اليوم فقط
    //         $today = now()->format('Y-m-d');
    //         if ($appointment->date !== $today) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'لا يمكن تسجيل الدخول إلا في تاريخ الموعد الحالي فقط',
    //             ], 400);
    //         }

    //         // 2️⃣ تحقق إن مفيش مريض تاني بالفعل في حالة check-in في نفس العيادة
    //         $existingCheckin = Appointment::where('clinic_id', $appointment->clinic_id)
    //             ->where('status', 'check-in')
    //             ->where('id', '!=', $appointment->id) // استثناء نفس الموعد الحالي
    //             ->first();

    //         if ($existingCheckin) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'يوجد مريض آخر تم تسجيل دخوله بالفعل، لا يمكن تسجيل مريض آخر الآن.',
    //             ], 400);
    //         }
    //     }

    //     // ✅ لو الحالة cancelled احذف الموعد نهائيًا
    //     if ($request->status === 'cancelled') {
    //         $appointment->forceDelete();

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم إلغاء وحذف الموعد نهائيًا',
    //         ]);
    //     }

    //     // ✅ تنفيذ السعر لو check-in أو completed
    //     if (in_array($request->status, ['check-in', 'completed'])) {
    //         Log::info('Procedure ID for appointment:', [
    //             'id' => $appointment->id,
    //             'procedure_id' => $appointment->procedure_id
    //         ]);

    //         try {
    //             $priceHelper = new PriceHelper();
    //             $priceHelper->getPrice(
    //                 $appointment->patient_id,
    //                 $appointment->clinic_id,
    //                 $appointment->procedure_id,
    //                 'procedure',
    //                 $appointment->doctor_id
    //             );
    //         } catch (\Exception $e) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'حدث خطأ ما أثناء استخراج السعر',
    //                 'error' => $e->getMessage(),
    //             ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    //         }
    //     }

    //     $appointment->status = $request->status;
    //     $appointment->save();

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم تحديث حالة الموعد بنجاح',
    //         'data' => $appointment
    //     ]);
    // }


    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => [
                'required',
                Rule::in(['pending', 'cancelled', 'check-in', 'completed']),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json([
                'status' => false,
                'message' => 'Appointment not found'
            ], 404);
        }

        // ✅ لو المستخدم بيطلب يعمل check-in
        if ($request->status === 'check-in') {
            $today = now()->format('Y-m-d');
            if ($appointment->date !== $today) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا يمكن تسجيل الدخول إلا في تاريخ الموعد الحالي فقط',
                ], 400);
            }

            // تحقق من عدم وجود check-in لنفس الدكتور في نفس التاريخ
            $existingCheckin = Appointment::where('clinic_id', $appointment->clinic_id)
                ->where('doctor_id', $appointment->doctor_id)
                ->where('date', $today)
                ->where('status', 'check-in')
                ->where('id', '!=', $appointment->id)
                ->first();

            if ($existingCheckin) {
                return response()->json([
                    'status' => false,
                    'message' => 'يوجد مريض آخر مسجل دخوله لهذا الطبيب  لا يمكن تسجيل دخول مريض آخر الآن.',
                ], 400);
            }
        }


        // ✅ لو الحالة cancelled احذف الموعد نهائيًا
        if ($request->status === 'cancelled') {
            $appointment->forceDelete();

            return response()->json([
                'status' => true,
                'message' => 'تم إلغاء وحذف الموعد نهائيًا',
            ]);
        }

        // ✅ تنفيذ السعر لو check-in أو completed
        if (in_array($request->status, ['check-in'])) {
            Log::info('Procedure ID for appointment:', [
                'id' => $appointment->id,
                'procedure_id' => $appointment->procedure_id
            ]);

            try {
                $priceHelper = new PriceHelper();
                $priceHelper->getPrice(
                    $appointment->patient_id,
                    $appointment->clinic_id,
                    $appointment->procedure_id,
                    'procedure',
                    $appointment->doctor_id
                );
            } catch (\Exception $e) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ ما أثناء استخراج السعر',
                    'error' => $e->getMessage(),
                ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        $appointment->status = $request->status;
        $appointment->save();
        
        // ✅ الإيفنت يتضرب فقط في حالة check-in
        if ($request->status === 'check-in') {
            try {
                $doctorName = $appointment->doctor->name ?? 'غير محدد';
        
                event(new PatientCheckedIn($appointment->doctor_id, [
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $appointment->doctor_id,
                    'doctor_name' => $doctorName,
                ]));
            } catch (\Throwable $e) {
                Log::error('Pusher event failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'تم تحديث حالة الموعد بنجاح',
            'data' => $appointment
        ]);
    }






    public function show($id)
    {
        $appointment = Appointment::with(['clinic', 'patient', 'procedure', 'doctor'])->find($id);
    
        if (!$appointment) {
            return response()->json([
                'status' => false,
                'message' => 'Appointment not found',
            ], 404);
        }
    
        // التحقق من العيادة
        if ($appointment->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Appointment not found',
            ], 404);
        }
    
        $clinicId = Auth::user()->clinic_id;
    
        // سعر الإجراء
        $procedurePrice = $appointment->procedure?->price ?? 0;
    
        if ($appointment->patient?->payment_method === 'insurance' && $appointment->procedure) {
            $insurancePrice = \App\Models\InsurancePrice::where([
                'clinic_id' => $clinicId,
                'company_id' => $appointment->patient->insurance_company_id,
                'item_type' => 'procedure',
                'item_id' => $appointment->procedure->id
            ])->first();
    
            $procedurePrice = $insurancePrice->special_price ?? $procedurePrice;
        }
    
        // الحصول على بيانات الدوام للطبيب
        $dutyStart = $appointment->doctor?->duty_start_date;
        $dutyEnd = $appointment->doctor?->duty_end_date;
    
        $startParts = $dutyStart ? explode(':', $dutyStart) : [null, null, null];
        $endParts = $dutyEnd ? explode(':', $dutyEnd) : [null, null, null];
    
        return response()->json([
            'status' => true,
    
            // duty times (خارج الـ data)
            'duty_start_date' => $dutyStart,
            'duty_end_date' => $dutyEnd,
            'duty_start_hour' => $startParts[0],
            'duty_start_minute' => $startParts[1],
            'duty_end_hour' => $endParts[0],
            'duty_end_minute' => $endParts[1],
            'slot_interval' => $appointment->clinic?->slot_interval,
    
            // البيانات الأساسية داخل data
            'data' => [
                'id' => $appointment->id,
                'clinic' => $appointment->clinic?->clinic_name,
                'patient' => $appointment->patient?->patient_name,
                'doctor' => $appointment->doctor?->name,
                'procedure' => $appointment->procedure?->procedure_name,
                'procedure_price' => $procedurePrice,
                'duration' => $appointment->duration,
                'date' => $appointment->date,
                'start_time' => $appointment->start_time,
                'end_time' => $appointment->end_time,
                'status' => $appointment->status,
                'notes' => $appointment->notes,
                'created_at' => $appointment->created_at,
            ]
        ]);
    }



    public function destroy($id)
    {
        $appointment = Appointment::find($id);

        if (!$appointment) {
            return response()->json([
                'status' => false,
                'message' => 'Appointment not found',
            ], 404);
        }

        $appointment->delete();

        return response()->json([
            'status' => true,
            'message' => 'Appointment deleted successfully',
        ]);
    }
}
