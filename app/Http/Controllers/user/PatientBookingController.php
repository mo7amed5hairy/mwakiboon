<?php

namespace App\Http\Controllers\user;

use Carbon\Carbon;
use App\Models\user\Bed;
use App\Helpers\PriceHelper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use App\Models\user\PatientBooking;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use Illuminate\Support\Facades\Auth;
use App\Models\user\PhysicalTherapySession;
use App\Http\Resources\PatientBookingResource;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class PatientBookingController extends Controller
{


    public function index(Request $request)
    {
        $clinicId = Auth::user()->clinic_id;
        $bed_id = $request->bed_id;
        $date = $request->date ?? Carbon::today()->toDateString();

        // التحقق من السرير
        if ($bed_id) {
            $bed = Bed::find($bed_id);

            if (!$bed) {
                throw new HttpResponseException(response()->json([
                    'status' => 0,
                    'message' => 'السرير غير موجود.',
                ], 404));
            }

            if ($bed->clinic_id != $clinicId) {
                throw new HttpResponseException(response()->json([
                    'status' => 0,
                    'message' => 'السرير لا يتبع العيادة الحالية.',
                ], 403));
            }
        }

        $bookings = PatientBooking::whereDate('booking_date', $date)
            ->when($bed_id, function ($query) use ($bed_id) {
                $query->where('bed_id', $bed_id);
            })
            ->where('clinic_id', $clinicId) // تأكيد أن الحجز نفسه يتبع العيادة
            ->get();

        return PatientBookingResource::collection($bookings);
    }



    
    public function store(Request $request)
{
    try {
        $data = $request->validate([
            'bed_id'        => 'required|exists:beds,id',
            'patient_id'    => 'required|exists:patients,id',
            'procedure_id'  => 'required|exists:clinic_procedures,id',
            'booking_date'  => 'required|date',
            'time_from'     => 'required|date_format:H:i',
            'time_to'       => 'required|date_format:H:i|after:time_from',
            'doctor_id'     => [
                'required',
                Rule::exists('employees', 'id')->where(function ($query) {
                    $query->where('is_dr', '1');
                }),
            ],
        ]);

  
 

        // Get clinic_id and room_id from bed
        $bed = Bed::findOrFail($data['bed_id']);
        $data['clinic_id'] = $bed->clinic_id;
        $data['room_id']   = $bed->room_id;

        // Check for overlapping booking
        $overlapping = PatientBooking::where('bed_id', $data['bed_id'])
            ->where('booking_date', $data['booking_date'])
            ->whereIn('status', ['pending', 'check-in'])
            ->where(function ($query) use ($data) {
                $query->where('time_from', '<', $data['time_to'])
                    ->where('time_to', '>', $data['time_from']);
            })
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'bed_id' => ['This bed is already booked at the selected Date and time.']
            ]);
        }

        $booking = PatientBooking::create($data);

        return new PatientBookingResource($booking);
    } catch (ValidationException $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => $e->getMessage(),
            'errors' => $e->errors(),
        ], 422));
    } catch (\Exception $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'Failed to create patient booking',
            'error' => $e->getMessage(),
        ], 500));
    }
}



    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $booking = PatientBooking::find($id);

        if (!$booking || $booking->clinic_id != Auth::user()->clinic_id) {
            return response()->json([
                'status' => false,
                'message' => 'Patient booking not found',
            ], 404);
        }

        return new PatientBookingResource($booking);
    }


    /**
     * Update the specified resource in storage.
     */
    // public function update(Request $request, $id)
    // {
    //     try {
    //         $request->validate([
    //             'status' => ['required', Rule::in(['pending', 'check-in', 'check-out', 'completed'])],
    //         ]);

    //         $booking = PatientBooking::find($id);

    //         if (!$booking) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'رقم الحجز غير صحيح أو غير موجود.',
    //             ], 404);
    //         }

    //         // التحقق من التعارض في حالة check-in فقط
    //         if ($request->status === 'check-in') {
    //             $conflict = PatientBooking::where('id', '!=', $booking->id)
    //                 ->where('bed_id', $booking->bed_id)
    //                 ->where('booking_date', $booking->booking_date)
    //                 ->where('status', 'check-in')
    //                 ->exists();

    //             if ($conflict) {
    //                 throw ValidationException::withMessages([
    //                     'status' => ['السرير مشغول حاليًا بحجز آخر في نفس التاريخ.']
    //                 ]);
    //             }
    //         }

    //         // حفظ التحديث
    //         $booking->status = $request->status;
    //         $booking->save();

    //         // لو الحالة بعد التحديث بقت check-in، نفذ السعر
    //         if ($booking->status === 'check-in') {
    //             try {
    //                 $priceHelper = new PriceHelper();
    //                 $priceHelper->getPrice(
    //                     $booking->patient_id,
    //                     $booking->clinic_id,
    //                     $booking->procedure_id,
    //                     'procedure'
    //                 );
    //             } catch (\Exception $e) {
    //                 return response()->json([
    //                     'status' => false,
    //                     'message' => 'تم تحديث الحالة، ولكن حدث خطأ أثناء استخراج السعر',
    //                     'error' => $e->getMessage(),
    //                 ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
    //             }
    //         }

    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم تحديث حالة الحجز بنجاح.',
    //             'data' => new PatientBookingResource($booking)
    //         ]);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => $e->getMessage(),
    //             'errors' => $e->errors(),
    //         ], 422));
    //     } catch (\Exception $e) {
    //         throw new HttpResponseException(response()->json([
    //             'status' => false,
    //             'message' => 'فشل في تحديث حالة الحجز',
    //             'error' => $e->getMessage(),
    //         ], 500));
    //     }
    // }


    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => ['required', Rule::in(['pending', 'check-in', 'check-out', 'completed', 'cancelled'])],
            ]);

            $booking = PatientBooking::find($id);

            if (!$booking) {
                return response()->json([
                    'status' => false,
                    'message' => 'رقم الحجز غير صحيح أو غير موجود.',
                ], 404);
            }

            // لو الحالة cancelled احذف الحجز حذف نهائي
            if ($request->status === 'cancelled') {
                $booking->forceDelete();

                return response()->json([
                    'status' => true,
                    'message' => 'تم إلغاء الحجز وحذفه نهائيًا.',
                ]);
            }

            // تحقق من تعارض السرير مع حجز آخر في نفس التاريخ
            if ($request->status === 'check-in') {
                
                
                   // ✅ تحقق من أن التاريخ يساوي تاريخ اليوم فقط
                      if ($booking->booking_date !== now()->toDateString()) {
                    return response()->json([
                        'status' => false,
                        'message' => 'لا يمكن تسجيل الدخول إلا في تاريخ اليوم فقط.'
                    ], 422);
                }



                $conflict = PatientBooking::where('id', '!=', $booking->id)
                    ->where('bed_id', $booking->bed_id)
                    ->where('booking_date', $booking->booking_date)
                    ->where('status', 'check-in')
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'status' => ['السرير مشغول حاليًا بحجز آخر في نفس التاريخ.']
                    ]);
                }
            }

            // تحديث حالة الحجز
            $booking->status = $request->status;
            $booking->save();

            // لو check-out → حدث الجلسة المرتبطة
            if ($booking->status === 'check-out') {
                $session = PhysicalTherapySession::where('patient_booking_id', $booking->id)->first();
                if ($session) {
                    $session->status = 'complete';
                    $session->save();
                }
            }

            // لو check-in → نفذ السعر فقط لو الإجراء يخص نفس العيادة
            if ($booking->status === 'check-in') {
                $procedureExists = ClinicProcedure::where('id', $booking->procedure_id)
                    ->where('clinic_id', $booking->clinic_id)
                    ->exists();

                if (!$procedureExists) {
                    return response()->json([
                        'status' => false,
                        'message' => 'الإجراء لا يخص هذه العيادة.',
                    ], 404);
                }

                try {
                    $priceHelper = new PriceHelper();
                    $priceHelper->getPrice(
                        $booking->patient_id,
                        $booking->clinic_id,
                        $booking->procedure_id,
                        'procedure',
                        $booking->doctor_id
                    );
                } catch (\Exception $e) {
                    return response()->json([
                        'status' => false,
                        'message' => 'تم تحديث الحالة، ولكن حدث خطأ أثناء استخراج السعر',
                        'error' => $e->getMessage(),
                    ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث حالة الحجز بنجاح.',
                'data' => new PatientBookingResource($booking)
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422));
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'فشل في تحديث حالة الحجز',
                'error' => $e->getMessage(),
            ], 500));
        }
    }






    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $booking = PatientBooking::findOrFail($id);
        $booking->delete();
        return response()->json(['message' => 'Booking deleted successfully.']);
    }
}
