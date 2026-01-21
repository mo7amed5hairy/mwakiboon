<?php

namespace App\Http\Controllers\mobile;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Services\OtpService;
use Illuminate\Support\Facades\Log;



class PatientForgotPasswordController extends Controller
{

    

    public function PatientSendOtp(Request $request, OtpService $otpService)
    {
        try {
    
            $validator = Validator::make($request->all(), [
                'mobile' => 'required|exists:patient_credentials,mobile',
            ], [
                'mobile.required' => 'رقم الهاتف مطلوب',
                'mobile.exists' => 'رقم الهاتف غير مسجل في النظام',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }
    
            // استخدم الخدمة لإرسال الكود
            $otp = $otpService->generateOtp($request->mobile);
    
            return response()->json([
                'status'  => true,
                'message' => 'تم إرسال رمز التحقق إلى رقم الهاتف',
                // 'otp'     => $otp,
            ]);
    
        } catch (\Throwable $e) {
    
            Log::error('OTP Error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
    
            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ داخلي غير متوقع. يرجى المحاولة لاحقًا',
            ], 500);
        }
}





    public function PatientResendOtp(Request $request, OtpService $otpService)
    {
        try {
    
            $validator = Validator::make($request->all(), [
                'mobile' => 'required|exists:patient_credentials,mobile',
            ], [
                'mobile.required' => 'رقم الهاتف مطلوب',
                'mobile.exists' => 'رقم الهاتف غير مسجل في النظام',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }
    
            // check expiration
            if (!$otpService->isExpired($request->mobile)) {
                return response()->json([
                    'status' => false,
                    'message' => 'رمز التحقق مازال صالحًا، يرجى المحاولة بعد انتهاء الوقت',
                ], 400);
            }
    
            // generate new OTP
            $otp = $otpService->generateOtp($request->mobile);
    
            return response()->json([
                'status'  => true,
                'message' => 'تم إرسال رمز تحقق جديد',
                'otp'     => $otp,
            ]);
    
        } catch (\Throwable $e) {
    
            Log::error('OTP Resend Error', [
                'error' => $e->getMessage(),
            ]);
    
            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ داخلي غير متوقع',
            ], 500);
        }
    }



    // 2️⃣ التحقق من الـ OTP
    public function PatientVerifyOtp(Request $request, OtpService $otpService)
    {
        try {
            // ✅ Validation
            $validator = Validator::make($request->all(), [
                'mobile' => 'required|exists:patient_credentials,mobile',
                'otp'    => 'required|digits:4',
            ], [
                'mobile.required' => 'رقم الهاتف مطلوب',
                'mobile.exists'   => 'رقم الهاتف غير مسجل فى النظام',
                'otp.required'    => 'رمز التحقق مطلوب',
                'otp.digits'      => 'رمز التحقق يجب أن يكون مكون من 4 أرقام',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }
    
            // ✅ التحقق من OTP عبر السيرفس
            $isValid = $otpService->verifyOtp(
                $request->mobile,
                $request->otp
            );
    
            if (!$isValid) {
                return response()->json([
                    'status'  => false,
                    'message' => 'رمز التحقق غير صحيح أو منتهى الصلاحية',
                ], 400);
            }
    
            // ✅ جلب المريض
            $patientCredential = \App\Models\PatientCredential::where(
                'mobile',
                $request->mobile
            )->first();
    
            if (!$patientCredential) {
                return response()->json([
                    'status'  => false,
                    'message' => 'المريض غير موجود',
                ], 404);
            }
    
            // ✅ إنشاء توكن
            $token = $patientCredential
                ->createToken('patient_reset_token')
                ->plainTextToken;
    
            return response()->json([
                'status'  => true,
                'message' => 'تم التحقق من رمز OTP بنجاح',
                'token'   => $token,
            ]);
    
        } catch (\Throwable $e) {
            Log::error('Verify OTP Error', [
                'error' => $e->getMessage(),
            ]);
    
            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ غير متوقع',
            ], 500);
        }
    }




    // 3️⃣ تعيين كلمة مرور جديدة
    // public function PatientResetPassword(Request $request)
    // {
    //     try {
    //         $patient = auth('patient')->user();
    
    //         if (!$patient) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'غير مصرح. برجاء تقديم توكن صالح',
    //             ], 401);
    //         }
    
    //         $validator = Validator::make($request->all(), [
    //             'new_password' => 'required|string|min:6|confirmed',
    //         ], [
    //             'new_password.required' => 'كلمة المرور الجديدة مطلوبة',
    //             'new_password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
    //             'new_password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
    //         ]);
    
    //         if ($validator->fails()) {
    //             return response()->json([
    //                 'status' => false,
    //                 'errors' => $validator->errors()
    //             ], 422);
    //         }
    
    //         // ✅ التحقق من وجود OTP تم التحقق منه
    //         $otpRecord = DB::table('patient_password_otps')
    //             ->where('mobile', $patient->mobile)
    //             ->where('is_verified', true)
    //             ->first();
    
    //         if (!$otpRecord) {
    //             return response()->json([
    //                 'status' => false,
    //                 'message' => 'رمز التحقق غير صالح أو لم يتم التحقق منه',
    //             ], 403);
    //         }
    
    //         // ✅ استخدام Transaction لضمان الأمان
    //         DB::transaction(function() use ($patient, $request) {
    //             $patient->password = Hash::make($request->new_password);
    //             $patient->save();
    
    //             // حذف OTP بعد نجاح تغيير الباس
    //             DB::table('patient_password_otps')->where('mobile', $patient->mobile)->delete();
    //         });
    
    //         return response()->json([
    //             'status' => true,
    //             'message' => 'تم تغيير كلمة المرور بنجاح',
    //         ]);
    
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'حدث خطأ غير متوقع',
    //             'error' => $e->getMessage(),
    //         ], 500);
    //     }
    // }
    
    
    
public function PatientResetPassword(Request $request)
{
    try {
        // ✅ التحقق من التوكن فقط
        $patient = auth('patient')->user();

        if (!$patient) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح. برجاء تقديم توكن صالح',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'new_password' => 'required|string|min:6|confirmed',
        ], [
            'new_password.required' => 'كلمة المرور الجديدة مطلوبة',
            'new_password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
            'new_password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::transaction(function () use ($patient, $request) {
            // ✅ تحديث الباسورد
            $patient->password = Hash::make($request->new_password);
            $patient->save();

            // ✅ حذف كل توكنات reset (اختياري لكن مُستحسن)
            $patient->tokens()->delete();

            // ✅ (اختياري) تنظيف OTPs
            DB::table('patient_password_otps')
                ->where('mobile', $patient->mobile)
                ->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'تم تغيير كلمة المرور بنجاح',
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'status' => false,
            'message' => 'حدث خطأ غير متوقع',
            'error' => $e->getMessage(),
        ], 500);
    }
}





    public function PatientChangePassword(Request $request)
    {
        try {
            // 🔹 التحقق من التوكن واليوزر
            $patient = auth('patient')->user();
    
            if (!$patient) {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح. برجاء تقديم توكن صالح',
                ], 401);
            }
    
            // 🔹 Validation للبيانات
            $validator = Validator::make($request->all(), [
                'old_password' => 'required|string',
                'new_password' => 'required|string|min:6|confirmed',
            ], [
                'old_password.required' => 'كلمة المرور القديمة مطلوبة',
                'new_password.required' => 'كلمة المرور الجديدة مطلوبة',
                'new_password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
                'new_password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
    
            // 🔹 التحقق من كلمة المرور القديمة
            if (!Hash::check($request->old_password, $patient->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'كلمة المرور القديمة غير صحيحة',
                ], 403);
            }
    
            // 🔹 تغيير الباسورد داخل Transaction
            DB::transaction(function() use ($patient, $request) {
                $patient->password = Hash::make($request->new_password);
                $patient->save();
            });
    
            return response()->json([
                'status' => true,
                'message' => 'تم تغيير كلمة المرور بنجاح',
            ]);
    
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


}
