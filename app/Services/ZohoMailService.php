<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class ZohoMailService
{
    private $clientId;
    private $clientSecret;
    private $refreshToken;
    private $accountId;

    public function __construct()
    {
        $this->clientId     = env('ZOHO_CLIENT_ID');
        $this->clientSecret = env('ZOHO_CLIENT_SECRET');
        $this->refreshToken = env('ZOHO_REFRESH_TOKEN');
        $this->accountId    = env('ZOHO_ACCOUNT_ID'); // Account ID ثابت
    }

    // ================================
    // 1) Get Access Token (يتجدد تلقائياً)
    // ================================
    public function getAccessToken()
    {
        return Cache::remember('zoho_access_token', 3500, function () {
            $response = Http::asForm()->post('https://accounts.zoho.com/oauth/v2/token', [
                'grant_type'    => 'refresh_token',
                'client_id'     => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
            ]);

            if ($response->failed()) {
                throw new \Exception("فشل تجديد Access Token: " . $response->body());
            }

            return $response->json()['access_token'];
        });
    }

    // ================================
    // 2) Get Account ID (ثابت من env)
    // ================================
    public function getAccountId()
    {
        return $this->accountId;
    }

    // ================================
    // 3) Send Email Function
    // ================================
    public function sendMail($to, $subject, $htmlContent)
    {
        $token     = $this->getAccessToken();
        $accountId = $this->getAccountId();
    
        $payload = [
            'fromAddress' => 'Mwakibun Tech Team <info@soulnbody.net>',
            'toAddress'   => $to,
            'subject'     => $subject,
            'content'     => $htmlContent,
            'mailFormat'  => 'html',
        ];
    
        $response = Http::withHeaders([
            'Authorization' => "Zoho-oauthtoken $token",
            'Content-Type'  => 'application/json',
        ])->post("https://mail.zoho.com/api/accounts/{$accountId}/messages", $payload);
    
        $result = $response->json();
    
        // ✅ تحقق صحيح من نجاح الإرسال
        if (!isset($result['status']['code']) || $result['status']['code'] != 200) {
            throw new \Exception("فشل إرسال البريد: " . json_encode($result));
        }
    
        return $result;
    }

}
