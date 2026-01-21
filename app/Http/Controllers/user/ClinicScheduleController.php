<?php

namespace App\Http\Controllers\user;


use Illuminate\Http\Request;
use App\Models\user\ClinicSchedule;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;

class ClinicScheduleController extends Controller
{
    public function index()
    {
        $clinicId = Auth::user()->clinic_id;

        $ClinicSchedule = ClinicSchedule::with('clinic:id,clinic_name')
            ->where('clinic_id', $clinicId)
            ->get();

        $result = $ClinicSchedule->map(function ($item) {
            return [
                'id' => $item->id,
                'clinic_name' => $item->clinic->clinic_name,
                'day' => $item->day,
                'work_status' => $item->work_status,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ];
        });

        return response()->json($result, 200);
    }





    public function store(Request $request)
    {
        try {
            $user = Auth::user();
            $clinicId = $user->clinic_id;

            if (!$clinicId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                    'status' => false,
                ], 403));
            }

            $data = $request->validate([
                'day' => 'required|string',
                'work_status' => 'in:on-duty,off-duty',
            ]);

            // إضافة clinic_id من المستخدم مباشرة
            $data['clinic_id'] = $clinicId;

            // تحقق من وجود جدول لنفس اليوم والعيادة
            $exists = ClinicSchedule::where('clinic_id', $clinicId)
                ->where('day', $data['day'])
                ->exists();

            if ($exists) {
                throw new HttpResponseException(response()->json([
                    'message' => 'تم بالفعل إضافة جدول لهذا اليوم في نفس العيادة.',
                    'status' => false,
                ], 409));
            }

            $schedule = ClinicSchedule::create($data);
            $schedule->load('clinic');

            return response()->json([
                'message' => 'تم إنشاء الجدول بنجاح',
                'status' => true,
                'data' => [
                    'id' => $schedule->id,
                    'day' => $schedule->day,
                    'work_status' => $schedule->work_status,
                    'clinic_name' => $schedule->clinic->clinic_name ?? null,
                    'created_at' => $schedule->created_at,
                    'updated_at' => $schedule->updated_at,
                ],
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في البيانات المدخلة',
                'status' => false,
                'errors' => $e->errors()
            ], 422));
        } catch (QueryException $e) {
            if ($e->getCode() == 23000) {
                throw new HttpResponseException(response()->json([
                    'message' => 'تم بالفعل إضافة جدول لهذا اليوم في نفس العيادة.',
                    'status' => false,
                ], 409));
            }
            throw new HttpResponseException(response()->json([
                'message' => 'فشل في إنشاء بيانات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل في إنشاء بيانات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }





    public function show($id)
    {
        $clinicSchedule = ClinicSchedule::with('clinic:id,clinic_name')->find($id);

        if (
            !$clinicSchedule ||
            $clinicSchedule->clinic_id != Auth::user()->clinic_id
        ) {
            return response()->json([
                'message' => 'لم يتم العثور على بيانات',
                'status' => false
            ], 404);
        }

        $result = [
            'id' => $clinicSchedule->id,
            'clinic_name' => $clinicSchedule->clinic->clinic_name ?? null,
            'day' => $clinicSchedule->day,
            'work_status' => $clinicSchedule->work_status,
            'created_at' => $clinicSchedule->created_at,
            'updated_at' => $clinicSchedule->updated_at,
        ];

        return response()->json($result, 200);
    }



    public function update(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $userClinicId = $user->clinic_id;

            if (!$userClinicId) {
                return response()->json([
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                    'status' => false,
                ], 403);
            }

            $schedule = ClinicSchedule::find($id);
            if (!$schedule) {
                return response()->json([
                    'message' => 'بيانات غير موجودة',
                    'status' => false,
                ], 404);
            }

            if ($schedule->clinic_id != $userClinicId) {
                return response()->json([
                    'message' => 'غير مصرح لك بتعديل هذا الجدول',
                    'status' => false,
                ], 403);
            }

            $data = $request->validate([
                'day' => 'sometimes|string',
                'work_status' => 'sometimes|in:on-duty,off-duty',
            ]);

            $clinicId = $userClinicId;
            $day = $data['day'] ?? $schedule->day;

            if ($day !== $schedule->day) {
                $exists = ClinicSchedule::where('clinic_id', $clinicId)
                    ->where('day', $day)
                    ->where('id', '!=', $schedule->id)
                    ->exists();

                if ($exists) {
                    return response()->json([
                        'message' => 'تم بالفعل إضافة جدول لهذا اليوم في نفس العيادة.',
                        'status' => false,
                    ], 409);
                }
            }

            $data['clinic_id'] = $clinicId;

            // Log contents before updating
            Log::info('Update payload:', $data);
            Log::info('Schedule before update:', $schedule->toArray());

            // حاول نطبع return لو حصل error هنا
            $schedule->update($data);

            $schedule->load('clinic');

            return response()->json([
                'message' => 'تم التحديث بنجاح',
                'status' => true,
                'data' => [
                    'id' => $schedule->id,
                    'day' => $schedule->day,
                    'work_status' => $schedule->work_status,
                    'clinic_name' => $schedule->clinic->clinic_name ?? null,
                    'created_at' => $schedule->created_at,
                    'updated_at' => $schedule->updated_at,
                ]
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Schedule update error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'فشل في تحديث البيانات',
                'status' => false,
                'error' => $e->getMessage(), // مؤقتاً نعرضها في الـ response
            ], 500);
        }
    }






    public function destroy($id)
    {
        $schedule = ClinicSchedule::find($id);
        if (!$schedule) {
            throw new HttpResponseException(response()->json([
                'message' => 'بيانات غير موجودة',
                'status' => false
            ], 404));
        }

        try {
            $schedule->delete();
            return response()->json(['message' => 'تم الحذف بنجاح'], 200);
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل في حذف بيانات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
