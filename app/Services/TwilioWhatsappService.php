<?php

namespace App\Services;

use Twilio\Rest\Client;
use Illuminate\Support\Facades\Log;

class TwilioWhatsappService
{
    protected Client $twilio;
    protected string $from;

    public function __construct()
    {
        $sid   = config('services.twilio.sid');
        $token = config('services.twilio.token');

        $this->from = config('services.twilio.whatsapp_from');
        $this->twilio = new Client($sid, $token);
    }

    /**
     * إرسال OTP عبر واتساب
     */
    public function sendOtp(string $toPhoneNumber, string $otpCode): string
    {
        // 🔹 Normalize رقم الموبايل
        $toPhoneNumber = '+' . ltrim($toPhoneNumber, '+');

        try {
            $message = $this->twilio->messages->create(
                "whatsapp:" . $toPhoneNumber,
                [
                    'from' => "whatsapp:" . $this->from,
                    'contentSid' => config('services.twilio.otp_template_sid'),
                    'contentVariables' => json_encode([
                        '1' => $otpCode,
                    ]),
                ]
            );

            return $message->sid;

        } catch (\Throwable $e) {
            Log::error('Twilio WhatsApp OTP Error', [
                'mobile' => $toPhoneNumber,
                'error'  => $e->getMessage(),
            ]);

            throw new \Exception('Failed to send OTP via WhatsApp');
        }
    }
}
