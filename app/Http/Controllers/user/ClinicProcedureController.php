<?php

namespace App\Http\Controllers\user;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\user\ClinicProcedure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Log;

class ClinicProcedureController extends Controller
{
    public function index()
    {
        try {
            $clinicId = Auth::user()->clinic_id;
            $procedures = ClinicProcedure::with('clinicSpecialization')->where('clinic_id', $clinicId)->get();
            return response()->json([
                'status' => true,
                'data' => $procedures->map(function ($procedure) {
                    return [
                        'id' => $procedure->id,
                        'price' => $procedure->price,
                        'procedure_name' => $procedure->procedure_name,
                        'service_type' => $procedure->service_type,
                        'clinic_specialization_id' => $procedure->clinic_specialization_id,
                        'clinic_specialization_name' => optional($procedure->clinicSpecialization)->clinic_specilization_name

                    ];
                })
            ]);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل في جلب البيانات',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }

    // public function store(Request $request)
    // {
    //     try {
    //         $user = Auth::user();

    //         // جلب clinic_id من المستخدم مباشرة
    //         $clinicId = $user->clinic_id;

    //         if (!$clinicId) {
    //             throw new HttpResponseException(response()->json([
    //                 'message' => 'المستخدم غير مرتبط بعيادة.',
    //                 'status' => false,
    //             ], 403));
    //         }

    //         // تحقق البيانات بدون clinic_id
    //         $validated = $request->validate([
    //             'procedure_name' => 'required|string|max:255',
    //             'clinic_specialization_id' => 'required|exists:clinics_specilizations,id',
    //             'service_type' => 'required|in:Various,Disclosure,Consultation',
    //             'price' => 'required|numeric|min:0',
    //         ]);

    //         // نضيف clinic_id من المستخدم
    //         $validated['clinic_id'] = $clinicId;

    //         // تحقق التكرار باستخدام clinic_id من المستخدم
    //         $exists = ClinicProcedure::where('clinic_id', $clinicId)
    //             ->where('procedure_name', $validated['procedure_name'])
    //             ->exists();

    //         if ($exists) {
    //             throw new HttpResponseException(response()->json([
    //                 'message' => 'هذا الإجراء مسجل بالفعل في نفس العيادة',
    //                 'status' => false,
    //             ], 409));
    //         }

    //         $procedure = ClinicProcedure::create($validated);

    //         return response()->json([
    //             'message' => 'تم إضافة الإجراء بنجاح',
    //             'status' => true,
    //             'data' => $procedure,
    //         ], 201);
    //     } catch (ValidationException $e) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => 'خطأ في التحقق من البيانات',
    //             'status' => false,
    //             'errors' => $e->errors(),
    //         ], 422));
    //     } catch (\Throwable $e) {
    //         throw new HttpResponseException(response()->json([
    //             'message' => ' حدث خطأ أثناء الإضافة أو الإجراء موجود بالفعل',
    //             'status' => false,
    //             'error' => $e->getMessage(),
    //         ], 500));
    //     }
    // }



    public function store(Request $request)
    {
        try {
            $user = Auth::user();

            // جلب clinic_id من المستخدم مباشرة
            $clinicId = $user->clinic_id;

            if (!$clinicId) {
                throw new HttpResponseException(response()->json([
                    'message' => 'المستخدم غير مرتبط بعيادة.',
                    'status' => false,
                ], 403));
            }

            // تحقق البيانات بدون clinic_id
            $validated = $request->validate([
                'procedure_name' => 'required|string|max:255',
                'clinic_specialization_id' => 'required|exists:clinics_specilizations,id',
                'service_type' => 'required|in:Various,Disclosure,Consultation',
                'price' => 'required|numeric|min:0',
            ]);

            // نضيف clinic_id من المستخدم
            $validated['clinic_id'] = $clinicId;

            // تحقق التكرار باستخدام clinic_id من المستخدم
            $exists = ClinicProcedure::where('clinic_id', $clinicId)
                ->where('procedure_name', $validated['procedure_name'])
                ->where('clinic_specialization_id', $validated['clinic_specialization_id'])
                ->exists();

            if ($exists) {
                throw new HttpResponseException(response()->json([
                    'message' => 'هذا الإجراء مسجل بالفعل في نفس العيادة',
                    'status' => false,
                ], 409));
            }

            $procedure = ClinicProcedure::create($validated);

            return response()->json([
                'message' => 'تم إضافة الإجراء بنجاح',
                'status' => true,
                'data' => $procedure,
            ], 201);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => ' حدث خطأ أثناء الإضافة أو الإجراء موجود بالفعل',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }

    public function show($id)
    {
        try {
            $procedure = ClinicProcedure::findOrFail($id);

            if ($procedure->clinic_id != Auth::user()->clinic_id) {
                throw new \Exception('الإجراء غير موجود');
            }

            return response()->json($procedure);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'error' => $e->getMessage(),
            ], 404));
        }
    }


    public function update(Request $request, $id)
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

            // التحقق من البيانات بدون clinic_id في الطلب
            $validated = $request->validate([
                'procedure_name' => 'sometimes|string|max:255',
                'clinic_specialization_id' => 'sometimes|exists:clinics_specilizations,id',
                'service_type' => 'sometimes|in:Various,Disclosure,Consultation',
                'price' => 'sometimes|numeric|min:0',
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'خطأ في التحقق من البيانات',
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        }

        try {
            $procedure = ClinicProcedure::findOrFail($id);

            // منع تغيير العيادة في التحديث
            $validated['clinic_id'] = $clinicId;

            // إذا تغير اسم الإجراء، نتحقق من التكرار ضمن نفس العيادة
            // if (isset($validated['procedure_name'])) {
            //     $exists = ClinicProcedure::where('clinic_id', $clinicId)
            //         ->where('procedure_name', $validated['procedure_name'])
            //         ->where('id', '!=', $id)
            //         ->exists();

            //     if ($exists) {
            //         throw new HttpResponseException(response()->json([
            //             'message' => 'هذا الإجراء مسجل بالفعل في نفس العيادة',
            //             'status' => false,
            //         ], 409));
            //     }
            // }

            $procedure->update($validated);

            return response()->json([
                'message' => 'تم التحديث بنجاح',
                'status' => true,
                'data' => $procedure,
            ]);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'فشل في تحديث الإجراء',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }


    public function destroy($id)
    {
        try {
            $procedure = ClinicProcedure::findOrFail($id);
            $procedure->delete();

            return response()->json(['message' => 'تم الحذف بنجاح']);
        } catch (\Throwable $e) {
            throw new HttpResponseException(response()->json([
                'message' => 'حدث خطأ أثناء الحذف',
                'status' => false,
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
