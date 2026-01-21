<?php

namespace App\Http\Controllers\mobile;

use Carbon\Carbon;
use App\Helpers\PriceHelper;
use Illuminate\Http\Request;
use App\Models\admin\Employee;
use App\Models\user\Patient;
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
use App\Notifications\PatientAppointmentNotifications;
use DB;

class PatientAllAppointmentsController extends Controller
{



public function getPatientTotalAppointments(Request $request)
{
    $patientCredential = auth('patient')->user();

    if (!$patientCredential) {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول، برجاء تسجيل الدخول أولاً',
        ], 401);
    }

    $clinicPatient = $patientCredential->clinicRelation;

    if (!$clinicPatient) {
        return response()->json([
            'status' => false,
            'message' => 'لا توجد علاقة مع المريض.',
        ], 404);
    }

    $patientId = $clinicPatient->patient_id;
    // $clinicId  = $clinicPatient->clinic_id;
    $clinicId  = $request->clinic_id;

    // جلب المواعيد مع الطبيب وتخصصه والإجراء
    $appointments = Appointment::with(['doctor', 'doctor.apiMainSpecilization', 'procedure'])
        ->where('clinic_id', $clinicId)
        ->where('patient_id', $patientId)
        ->orderBy('date')
        ->orderBy('start_time')
        ->get();

    $now = Carbon::now();
    $formattedAppointments = $appointments->map(function($a) use ($now) {
        $appointmentDate = Carbon::parse($a->date . ' ' . $a->start_time);
        $diffString = '';

        if ($appointmentDate->gt($now)) {
            $diff = $now->diff($appointmentDate);

            if ($diff->d > 0) {
                $diffString = "بعد {$diff->d} يوم";
                if ($diff->h > 0) $diffString .= " و {$diff->h} ساعة";
            } elseif ($diff->h > 0) {
                $diffString = "بعد {$diff->h} ساعة و {$diff->i} دقيقة";
            } else {
                $diffString = "بعد {$diff->i} دقيقة";
            }
        } else {
            $diffString = "الموعد مضى";
        }

        $hour = Carbon::parse($a->start_time)->format('H');
        $am_pm = $hour < 12 ? 'AM' : 'PM';

        return [
            'doctor_name' => $a->doctor?->name,
            'doctor_specialization' => $a->doctor?->apiMainSpecilization?->specilization_name,
            'appointment_date' => $a->date,
            'day_of_week' => Carbon::parse($a->date)->locale('ar')->dayName,
            'time' => $a->start_time,
            'am_pm' => $am_pm,
            'procedure_name' => $a->procedure?->procedure_name,
            'time_until' => $diffString,
            'status' => $a->status,
        ];
    });

    return response()->json([
        'status' => true,
        'appointments' => $formattedAppointments,
    ]);
}




// public function getUpcomingAppointments(Request $request)
// {
//     $credential = auth('patient')->user();

//     if (!$credential) {
//         return response()->json([
//             'status' => false,
//             'message' => 'غير مصرح لك بالوصول',
//         ], 401);
//     }

//     $clinicPatient = DB::table('clinic_patient_credentials')
//         ->where('credential_id', $credential->id)
//         ->first();

//     if (!$clinicPatient) {
//         return response()->json([
//             'status' => false,
//             'message' => 'لا يوجد مريض مرتبط بهذا الحساب',
//         ], 404);
//     }

//     $appointments = Appointment::with(['doctor','clinic'])
//         ->where('patient_id', $clinicPatient->patient_id)
//         ->whereDate('date', '>=', now()->toDateString())
//         ->where('status', '!=', 'completed')
//         ->get();

//     if ($appointments->isEmpty()) {
//         return response()->json([
//             'status' => true,
//             'data' => [],
//         ]);
//     }

//     // نجهز مصفوفة المواعيد
//     $data = $appointments->map(fn ($a) => [
//         'appointment_id' => $a->id,
//         'date' => $a->date,
//         'start_time' => $a->start_time,
//         'doctor_name' => $a->doctor?->name,
//         'clinic_name' => $a->clinic?->clinic_name,
//         'notification_id' => null, // هنعبيها بعدين
//     ])->toArray();

//     // جلب جميع الإشعارات السابقة لنفس النوع كـ Collection
//     $notifications = $credential->notifications()
//         ->where('type', PatientAppointmentNotifications::class)
//         ->get();

//     // عمل اشعارات جديدة فقط للمواعيد اللي لم تُرسل لها إشعار
//     foreach ($data as $key => $appointment) {
//         $alreadyNotified = $notifications->first(fn($n) => 
//             isset($n->data['appointments'][0]['appointment_id']) &&
//             $n->data['appointments'][0]['appointment_id'] == $appointment['appointment_id']
//         );

//         if (!$alreadyNotified) {
//             $credential->notify(new PatientAppointmentNotifications([$appointment]));
//         }
//     }

//     // بعد إرسال الإشعارات، نرجع الـ notification_id لكل موعد
//     $allNotifications = $credential->notifications()
//         ->where('type', PatientAppointmentNotifications::class)
//         ->get() // تحولها لـ Collection
//         ->sortByDesc('created_at'); // دلوقتي ممكن تستخدم sortByDesc

//     foreach ($data as $key => $appointment) {
//         $notif = $allNotifications->first(fn($n) => 
//             isset($n->data['appointments'][0]['appointment_id']) &&
//             $n->data['appointments'][0]['appointment_id'] == $appointment['appointment_id']
//         );

//         if ($notif) {
//             $data[$key]['notification_id'] = $notif->id;
//         }
//     }

//     return response()->json([
//         'status' => true,
//         'data' => $data,
//         'unread_notifications_count' => $credential->unreadNotifications()->count(),
//     ]);
// }



public function getUpcomingAppointments(Request $request)
{
    $credential = auth('patient')->user();

    if (!$credential) {
        return response()->json([
            'status' => false,
            'message' => 'غير مصرح لك بالوصول',
        ], 401);
    }

    // جلب جميع الإشعارات غير المقروءة لنوع المواعيد
    $notifications = $credential->notifications()
        ->where('type', PatientAppointmentNotifications::class)
        ->get()
        ->sortByDesc('created_at');
        
     $notifications_unread_count = $credential->notifications()
        ->where('type', PatientAppointmentNotifications::class)
        ->whereNull('read_at') // بس اللي مش مقروءة
        ->get()
        ->sortByDesc('created_at');

    if ($notifications->isEmpty()) {
        return response()->json([
            'status' => true,
            'data' => [],
            'unread_notifications_count' => 0,
        ]);
    }

    // تجهيز البيانات من جدول الإشعارات مباشرة
    $data = [];
    foreach ($notifications as $notif) {
        if (!empty($notif->data['appointments'])) {
            foreach ($notif->data['appointments'] as $appointment) {
                    $data[] = [
                'appointment_id' => $appointment['appointment_id'] ?? null,
                'date' => $appointment['date'] ?? null,
                'start_time' => $appointment['start_time'] ?? null,
                'doctor_name' => $appointment['doctor_name'] ?? null,
                'clinic_name' => $appointment['clinic_name'] ?? null,
                'notification_id' => $notif->id,
                'is_read' => $notif->read_at !== null, // boolean
            ];

            }
        }
    }

    return response()->json([
        'status' => true,
        'data' => $data,
        'unread_notifications_count' => $notifications_unread_count->count(),
    ]);
}






}
