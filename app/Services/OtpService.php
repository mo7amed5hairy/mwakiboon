<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OtpService
{
    protected TwilioWhatsappService $twilio;

    public function __construct(TwilioWhatsappService $twilio)
    {
        $this->twilio = $twilio;
    }

    /**
     * توليد + إرسال OTP
     */
    public function generateOtp(string $mobile): int
    {
        // 🔴 منع إعادة الإرسال لو OTP لسه صالح
        if (!$this->isExpired($mobile)) {
            throw new \Exception('OTP still valid, please wait');
        }

        $otp = random_int(1000, 9999);

        DB::table('patient_password_otps')->updateOrInsert(
            ['mobile' => $mobile],
            [
                'otp'         => $otp,
                'expires_at'  => Carbon::now()->addMinutes(15),
                'is_verified' => false,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]
        );

        try {
            $this->twilio->sendOtp($mobile, (string) $otp);
        } catch (\Throwable $e) {
            Log::error('OTP Send Failed', [
                'mobile' => $mobile,
                'error'  => $e->getMessage(),
            ]);

            throw new \Exception('Failed to send OTP');
        }

        return $otp;
    }

    /**
     * التحقق من انتهاء صلاحية OTP
     */
    public function isExpired(string $mobile): bool
    {
        $record = DB::table('patient_password_otps')
            ->where('mobile', $mobile)
            ->first();

        if (!$record) {
            return true;
        }

        return Carbon::now()->greaterThan(Carbon::parse($record->expires_at));
    }

    /**
     * التحقق من OTP
     */
    public function verifyOtp(string $mobile, string $otp): bool
    {
        $record = DB::table('patient_password_otps')
            ->where('mobile', $mobile)
            ->where('otp', $otp)
            ->first();

        if (!$record) {
            return false;
        }

        if (Carbon::now()->greaterThan(Carbon::parse($record->expires_at))) {
            return false;
        }

        // 🔥 مسح OTP بعد نجاح التحقق (أأمن)
        DB::table('patient_password_otps')
            ->where('mobile', $mobile)
            ->delete();

        return true;
    }
}
