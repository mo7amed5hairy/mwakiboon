<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\user\PatientBooking;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PhysicalTherapySession;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PhysicalTherapyBookingController extends Controller
{

    //    public function index()
    // {
    //     $clinicId = Auth::user()->clinic_id;

    //     $sessions = PhysicalTherapySession::with([
    //         'plan.patient:id,patient_name',
    //         'plan.procedure:id,name',
    //         'patientBooking.doctor:id,name',
    //         'patientBooking.bed:id',
    //     ])
    //         ->where('clinic_id', $clinicId)
    //         ->orderBy('session_date', 'asc')
    //         ->get()
    //         ->map(function ($session) {
    //             return [
    //                 'id' => $session->id,
    //                 'session_date' => $session->session_date,
    //                 'time_from' => data_get($session, 'patientBooking.time_from'),
    //                 'time_to' => data_get($session, 'patientBooking.time_to'),
    //                 'status' => $session->status,
    //                 'patient_name' => data_get($session, 'plan.patient.patient_name'),
    //                 'procedure_name' => data_get($session, 'plan.procedure.name'),
    //                 'bed_number' => data_get($session, 'patientBooking.bed.id'),
    //                 'doctor_name' => data_get($session, 'patientBooking.doctor.name'),
    //                 'booking_date' => data_get($session, 'patientBooking.booking_date'),
    //             ];
    //         });

    //     return response()->json([
    //         'status' => true,
    //         'message' => 'تم جلب الجلسات بنجاح',
    //         'data' => $sessions
    //     ]);
    // }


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

        $sessions = PhysicalTherapySession::with([
            'plan.patient:id,patient_name',
            'plan.procedure:id,name',
            'patientBooking.doctor:id,name',
            'patientBooking.bed:id,bed_no,room_id',
            'patientBooking.procedure:id,procedure_name' // أضف هذا السطر
        ])
            ->where('clinic_id', $clinicId)
            ->whereHas('plan', function ($q) use ($request) {
                $q->where('patient_id', $request->patient_id);
            })
            ->orderBy('session_date', 'asc')
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'session_date' => $session->session_date,
                    'time_from' => data_get($session, 'patientBooking.time_from')
                        ? Carbon::parse(data_get($session, 'patientBooking.time_from'))->format('H:i')
                        : null,
                    'time_to' => data_get($session, 'patientBooking.time_to')
                        ? Carbon::parse(data_get($session, 'patientBooking.time_to'))->format('H:i')
                        : null,
                    'status' => $session->status,
                    'patient_name' => data_get($session, 'plan.patient.patient_name'),
                    'procedure_name' => data_get($session, 'patientBooking.procedure.procedure_name'), // من الحجز
                    'procedure_id' => data_get($session, 'patientBooking.procedure.id'), // من الحجز
                    'bed_number' => data_get($session, 'patientBooking.bed.id'),
                    'bed_id' => data_get($session, 'patientBooking.bed.id'),
                    'roomId' => data_get($session, 'patientBooking.bed.room_id'),
                    'doctor_name' => data_get($session, 'patientBooking.doctor.name'),
                    'doctor_id' => data_get($session, 'patientBooking.doctor.id'),
                    'booking_date' => data_get($session, 'patientBooking.booking_date'),
                ];
            });

        return response()->json([
            'status' => true,
            'message' => 'تم جلب الجلسات بنجاح',
            'data' => $sessions
        ]);
    }





    public function scheduleSession(Request $request)
    {

        try {
            $data = $request->validate([
                'procedure_id' => 'required|exists:clinic_procedures,id',
                'session_id' => 'required|exists:physical_therapy_sessions,id',
                'doctor_id' => 'required|exists:employees,id',
                'bed_id' => 'required|exists:beds,id',
                'time_from' => 'required|date_format:H:i',
                'time_to' => 'required|date_format:H:i|after:time_from',
            ]);

            $session = PhysicalTherapySession::findOrFail($data['session_id']);

            if ($session->status !== 'pending') {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الجلسة تم حجزها بالفعل أو مكتملة',
                ], 400);
            }

            $clinicId = Auth::user()->clinic_id;
            $bookingDate = $session->session_date;
            $patientId = $session->plan->patient_id;

            // إنشاء الحجز
            $booking = PatientBooking::create([
                'clinic_id' => $clinicId,
                'patient_id' => $patientId,
                'procedure_id' => $data['procedure_id'],
                'bed_id' => $data['bed_id'],
                'doctor_id' => $data['doctor_id'],
                'booking_date' => $bookingDate,
                'time_from' => $data['time_from'],
                'time_to' => $data['time_to'],
                'status' => 'pending',
            ]);

            // تحديث الجلسة
            $session->update([
                'status' => 'scheduled',
                'patient_booking_id' => $booking->id,
            ]);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديد موعد الجلسة بنجاح',
                'session' => $session->load(['plan', 'plan.patient', 'plan.procedure']),
                'booking' => $booking,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديد موعد الجلسة',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function updateScheduledSession(Request $request, $id)
    {
        try {
            $data = $request->validate([
                'procedure_id' => 'required|exists:clinic_procedures,id',
                'doctor_id' => 'required|exists:employees,id',
                'bed_id' => 'required|exists:beds,id',
                'time_from' => 'required|date_format:H:i',
                'time_to' => 'required|date_format:H:i|after:time_from',
            ]);

            $session = PhysicalTherapySession::with('patientBooking')->findOrFail($id);

            if ($session->status !== 'scheduled') {
                return response()->json([
                    'status' => false,
                    'message' => 'لا يمكن تعديل جلسة غير مجدولة',
                ], 400);
            }

            $clinicId = Auth::user()->clinic_id;
            $bookingDate = $session->session_date;
            $patientId = $session->plan->patient_id;

            $booking = $session->patientBooking;

            if (!$booking) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا يوجد حجز مرتبط بهذه الجلسة',
                ], 404);
            }

            // تحديث بيانات الحجز
            $booking->update([
                'procedure_id' => $data['procedure_id'],
                'bed_id' => $data['bed_id'],
                'doctor_id' => $data['doctor_id'],
                'time_from' => $data['time_from'],
                'time_to' => $data['time_to'],
            ]);

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث بيانات الجلسة بنجاح',
                'session' => $session->load(['plan', 'plan.patient', 'plan.procedure']),
                'booking' => $booking,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل في التحقق من البيانات',
                'errors' => $e->errors(),
            ], 422));
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث بيانات الجلسة',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function destroy($sessionId)
    {
        $session = PhysicalTherapySession::find($sessionId);

        if (!$session) {
            return response()->json([
                'status' => false,
                'message' => 'الجلسة غير موجودة.'
            ], 404);
        }

        // احصل على الحجز المرتبط بالجسلة
        $booking = PatientBooking::find($session->patient_booking_id);

        if ($booking) {
            $booking->status = 'cancelled';
            $booking->save();
            $booking->delete(); // soft delete
        }

        // احذف الجلسة نفسها (soft delete)
        $session->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم إلغاء الجلسة والحجز المرتبط بها بنجاح.'
        ]);
    }
}
