<?php

namespace App\Http\Controllers\auth;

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

use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;


use App\Services\ZohoMailService;


class ForgotPasswordController extends Controller
{


//   public function sendOtp(Request $request)
//     {
//         try {
//             $validator = Validator::make($request->all(), [
//                 'email' => 'required|email|exists:users,email',
//             ], [
//                 'email.required' => 'البريد الإلكترونى مطلوب',
//                 'email.email' => 'صيغة البريد الإلكترونى غير صحيحة',
//                 'email.exists' => 'هذا البريد غير مسجل فى النظام',
//             ]);

//             if ($validator->fails()) {
//                 throw new HttpResponseException(response()->json([
//                     'status' => false,
//                     'errors' => $validator->errors(),
//                 ], 422));
//             }

//             // توليد OTP عشوائي
//             $otp = rand(1000, 9999);

//             // حفظه فى جدول password_otps
//             DB::table('password_otps')->updateOrInsert(
//                 ['email' => $request->email],
//                 [
//                     'otp' => $otp,
//                     'expires_at' => Carbon::now()->addMinutes(2),
//                     'created_at' => now(),
//                 ]
//             );

//             // هنا المفروض تبعته على الإيميل (تجريبياً نرجعه فى response)
//         //   Mail::to($request->email)->send(new OtpMail($otp));
            
            

//             return response()->json([
//                 'status' => true,
//                 'message' => 'تم إرسال رمز التحقق إلى البريد الإلكتروني',
//                 'otp' => $otp // ⛔ مؤقت للتجربة فقط
//             ]);
//         } catch (HttpResponseException $e) {
//             throw $e;
//         } catch (\Exception $e) {
//             throw new HttpResponseException(response()->json([
//                 'status' => false,
//                 'message' => 'حدث خطأ غير متوقع',
//                 'error' => $e->getMessage(),
//             ], 500));
//         }
//     }




// public function sendOtp(Request $request, ZohoMailService $zoho)
// {
//     try {
//         $validator = Validator::make($request->all(), [
//             'email' => 'required|email|exists:users,email',
//         ], [
//             'email.required' => 'البريد الإلكترونى مطلوب',
//             'email.email' => 'صيغة البريد الإلكترونى غير صحيحة',
//             'email.exists' => 'هذا البريد غير مسجل فى النظام',
//         ]);

//         if ($validator->fails()) {
//             throw new HttpResponseException(response()->json([
//                 'status' => false,
//                 'errors' => $validator->errors(),
//             ], 422));
//         }

//         // 🧹 تنظيف البريد الإلكتروني
//         $email = strtolower(trim($request->email));
//         $email = filter_var($email, FILTER_SANITIZE_EMAIL);

//         // 🔢 توليد OTP
//         $otp = rand(1000, 9999);

//         // 💾 حفظه في جدول password_otps
//         DB::table('password_otps')->updateOrInsert(
//             ['email' => $email],
//             [
//                 'otp' => $otp,
//                 'expires_at' => Carbon::now()->addMinutes(2),
//                 'created_at' => now(),
//             ]
//         );

//         // 📨 HTML الخاصة بالرسالة
//         $htmlContent = view('emails.otp', ['otp' => $otp])->render();

//         // 🚀 إرسال البريد عبر ZohoMailService
//         $response = $zoho->sendMail(
//             $email,
//             'رمز التحقق الخاص بك',
//             $htmlContent
//         );

//         if ($response->successful()) {
//             return response()->json([
//                 'status' => true,
//                 'message' => 'تم إرسال رمز التحقق إلى البريد الإلكتروني',
//             ]);
//         }

//         return response()->json([
//             'status' => false,
//             'message' => 'فشل إرسال البريد',
//             'error' => $response->json(),
//         ], 500);

//     } catch (HttpResponseException $e) {
//         throw $e;

//     } catch (\Exception $e) {
//         throw new HttpResponseException(response()->json([
//             'status' => false,
//             'message' => 'حدث خطأ غير متوقع',
//             'error' => $e->getMessage(),
//         ], 500));
//     }
// }




public function sendOtp(Request $request, ZohoMailService $zoho)
{
    try {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'البريد الإلكترونى مطلوب',
            'email.email' => 'صيغة البريد الإلكترونى غير صحيحة',
            'email.exists' => 'هذا البريد غير مسجل فى النظام',
        ]);

        if ($validator->fails()) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $validator->errors(),
            ], 422));
        }

        $email = strtolower(trim($request->email));
        $email = filter_var($email, FILTER_SANITIZE_EMAIL);

        $otp = rand(1000, 9999);

        DB::table('password_otps')->updateOrInsert(
            ['email' => $email],
            [
                'otp' => $otp,
                'expires_at' => Carbon::now()->addMinutes(2),
                'created_at' => now(),
            ]
        );

        $htmlContent = view('emails.otp', ['otp' => $otp])->render();

        $response = $zoho->sendMail(
            $email,
            'رمز التحقق الخاص بك',
            $htmlContent
        );

        // ✅ إخفاء data من الاستجابة
        $cleanResponse = [
            'status' => $response['status'] ?? null,
            'messageId' => $response['data']['messageId'] ?? null,
        ];

        return response()->json([
            'status' => true,
            'message' => 'تم إرسال رمز التحقق إلى البريد الإلكتروني',
            'response' => $cleanResponse
        ]);

    } catch (HttpResponseException $e) {
        throw $e;

    } catch (\Exception $e) {
        throw new HttpResponseException(response()->json([
            'status' => false,
            'message' => 'حدث خطأ غير متوقع',
            'error' => $e->getMessage(),
        ], 500));
    }
}



    // 2️⃣ التحقق من الـ OTP
    public function verifyOtp(Request $request)
    {
        try {
            // ✅ التحقق من صحة البيانات المرسلة
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'otp' => 'required|numeric',
            ], [
                'email.required' => 'البريد الإلكترونى مطلوب',
                'email.email' => 'صيغة البريد الإلكترونى غير صحيحة',
                'email.exists' => 'هذا البريد غير مسجل فى النظام',
                'otp.required' => 'رمز التحقق مطلوب',
                'otp.numeric' => 'رمز التحقق يجب أن يكون رقمًا',
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            // ✅ البحث عن سجل الـ OTP
            $record = DB::table('password_otps')
                ->where('email', $request->email)
                ->where('otp', $request->otp)
                ->first();

            if (!$record) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'رمز التحقق غير صحيح',
                ], 400));
            }

            if (Carbon::now()->gt(Carbon::parse($record->expires_at))) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'رمز التحقق منتهى الصلاحية',
                ], 400));
            }

            // ✅ لو الكود صحيح والإيميل موجود فعلاً فى users
            $user = \App\Models\User::where('email', $request->email)->first();

            if (!$user) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'المستخدم غير موجود',
                ], 404));
            }

            // ✅ إنشاء توكن فعلي مربوط بالمستخدم
            $token = $user->createToken('PasswordResetToken')->plainTextToken;

            // ❌ ما تمسحش الـ OTP — حدثه بدلاً من الحذف
            DB::table('password_otps')
                ->where('email', $request->email)
                ->update(['is_verified' => true]);

            return response()->json([
                'status' => true,
                'message' => 'تم التحقق من رمز OTP بنجاح',
                'token' => $token,
            ]);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع، برجاء المحاولة لاحقًا',
                'error' => $e->getMessage(),
            ], 500));
        }
    }

    // 3️⃣ تعيين كلمة مرور جديدة
    public function resetPassword(Request $request)
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            if (!$user) {
                throw new HttpResponseException(response()->json([
                    'status' => false,
                    'message' => 'غير مصرح. برجاء توفير رمز تحقق صالح (token).',
                ], 401));
            }

            // ✅ التحقق من البيانات المرسلة
            $validated = $request->validate([
                'new_password' => 'required|min:6|confirmed',
            ], [
                'new_password.required' => 'كلمة المرور الجديدة مطلوبة',
                'new_password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
                'new_password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
            ]);

            // ✅ التأكد أن هذا المستخدم فعلاً تحقق من الـ OTP
            $otpRecord = DB::table('password_otps')
                ->where('email', $user->email)
                ->where('is_verified', true)
                ->first();

            if (!$otpRecord) {
                return response()->json([
                    'status' => false,
                    'message' => 'رمز التحقق غير موجود أو لم يتم التحقق منه بعد',
                ], 403);
            }

            // ✅ تحديث كلمة المرور
            $user->password = Hash::make($validated['new_password']);
            $user->save();

            // ✅ حذف سجل OTP بعد نجاح التغيير
            DB::table('password_otps')->where('email', $user->email)->delete();

            return response()->json([
                'status' => true,
                'message' => 'تم تغيير كلمة المرور بنجاح',
            ], 200);
        } catch (ValidationException $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'errors' => $e->errors(),
            ], 422));
        } catch (\Exception $e) {
            throw new HttpResponseException(response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع، برجاء المحاولة لاحقًا',
                'error' => $e->getMessage(),
            ], 500));
        }
    }
}
