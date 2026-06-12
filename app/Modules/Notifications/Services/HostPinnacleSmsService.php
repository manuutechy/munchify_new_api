<?php

namespace App\Modules\Notifications\Services;

use Illuminate\Support\Facades\Http;

class HostPinnacleSmsService
{
    private string $apiKey;
    private string $senderId;

    public function __construct()
    {
        $this->apiKey = config('services.pinnacle_sms.api_key') ?? '';
        $this->senderId = config('services.pinnacle_sms.sender_id') ?? 'Munchify';
    }

    public function sendOtp(string $phone, string $otp): bool
    {
        $message = "Your Munchify code is {$otp}. Valid for 10 minutes. Do not share.";
        return $this->send($phone, $message);
    }

    public function send(string $phone, string $message): bool
    {
        // Skip calling API in testing environment and return true
        if (app()->environment('testing')) {
            return true;
        }

        if (empty($this->apiKey)) {
            return true; // Silent fall-through if not configured in dev
        }

        $response = Http::post('https://sms.hostpinnacle.co.ke/sms/v1/text/single', [
            'api_key'   => $this->apiKey,
            'to'        => $this->formatPhone($phone),
            'from'      => $this->senderId,
            'sms'       => $message,
        ]);

        return $response->successful();
    }

    private function formatPhone(string $phone): string
    {
        // Normalize to 254XXXXXXXXX
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        }
        return $phone;
    }
}
