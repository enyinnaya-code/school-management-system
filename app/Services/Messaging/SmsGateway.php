<?php

namespace App\Services\Messaging;

use App\Models\AppSetting as S;
use Illuminate\Support\Facades\Http;

/**
 * Sends text messages through the SMS company the administrator chose in Messages > Settings.
 *
 *   termii        Termii (Nigeria)          api key + sender ID
 *   africastalking Africa's Talking         username + api key (+ sender ID)
 *   twilio        Twilio                    account SID + auth token + from number
 */
class SmsGateway
{
    public const PROVIDERS = [
        'none' => 'No SMS (turned off)',
        'termii' => 'Termii',
        'africastalking' => "Africa's Talking",
        'twilio' => 'Twilio',
    ];

    public static function provider(): string
    {
        $p = S::get('sms_provider', 'none');

        return isset(self::PROVIDERS[$p]) ? $p : 'none';
    }

    public static function configured(): bool
    {
        return match (self::provider()) {
            'termii' => S::has('sms_api_key') && S::has('sms_sender'),
            'africastalking' => S::has('sms_api_key') && S::has('sms_username'),
            'twilio' => S::has('sms_api_key') && S::has('sms_username') && S::has('sms_sender'),
            default => false,
        };
    }

    /** @return array{0: bool, 1: ?string} ok, error message */
    public function send(string $to, string $text): array
    {
        $number = Phone::normalize($to);
        if (!$number) {
            return [false, 'Not a valid phone number'];
        }
        if (!self::configured()) {
            return [false, 'SMS is not set up'];
        }

        try {
            switch (self::provider()) {
                case 'termii':
                    $r = Http::timeout(20)->acceptJson()->post('https://api.ng.termii.com/api/sms/send', [
                        'to' => $number, 'from' => S::get('sms_sender'), 'sms' => $text,
                        'type' => 'plain', 'channel' => 'generic', 'api_key' => S::get('sms_api_key'),
                    ]);
                    $ok = $r->successful() && (stripos((string) $r->json('message'), 'success') !== false || $r->json('message_id'));

                    return [$ok, $ok ? null : (string) ($r->json('message') ?: 'HTTP ' . $r->status())];

                case 'africastalking':
                    $form = ['username' => S::get('sms_username'), 'to' => '+' . $number, 'message' => $text];
                    if (S::has('sms_sender')) {
                        $form['from'] = S::get('sms_sender');
                    }
                    $r = Http::timeout(20)->asForm()->withHeaders(['apiKey' => S::get('sms_api_key'), 'Accept' => 'application/json'])
                        ->post('https://api.africastalking.com/version1/messaging', $form);
                    $status = (string) $r->json('SMSMessageData.Recipients.0.status');
                    $ok = $r->successful() && strcasecmp($status, 'Success') === 0;

                    return [$ok, $ok ? null : ($status ?: (string) ($r->json('SMSMessageData.Message') ?: 'HTTP ' . $r->status()))];

                case 'twilio':
                    $sid = S::get('sms_username');
                    $r = Http::timeout(20)->asForm()->withBasicAuth($sid, S::get('sms_api_key'))
                        ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", ['To' => '+' . $number, 'From' => S::get('sms_sender'), 'Body' => $text]);

                    return [$r->successful(), $r->successful() ? null : (string) ($r->json('message') ?: 'HTTP ' . $r->status())];
            }
        } catch (\Throwable $e) {
            return [false, 'Could not reach the SMS company: ' . $e->getMessage()];
        }

        return [false, 'SMS is turned off'];
    }

    /** Checks the saved details with the company (account balance / account lookup) without sending anything. */
    public function check(): array
    {
        if (!self::configured()) {
            return [false, 'Fill in all the details for the chosen SMS company first.'];
        }
        try {
            switch (self::provider()) {
                case 'termii':
                    $r = Http::timeout(15)->get('https://api.ng.termii.com/api/get-balance', ['api_key' => S::get('sms_api_key')]);

                    return $r->successful() && $r->json('balance') !== null
                        ? [true, 'Termii accepted the API key. Balance: ' . $r->json('balance') . ' ' . $r->json('currency')]
                        : [false, 'Termii said: ' . ($r->json('message') ?: 'HTTP ' . $r->status())];

                case 'africastalking':
                    $r = Http::timeout(15)->withHeaders(['apiKey' => S::get('sms_api_key'), 'Accept' => 'application/json'])
                        ->get('https://api.africastalking.com/version1/user', ['username' => S::get('sms_username')]);

                    return $r->successful()
                        ? [true, "Africa's Talking accepted the username and API key. Balance: " . ($r->json('UserData.balance') ?: 'unknown')]
                        : [false, "Africa's Talking refused the details (HTTP " . $r->status() . ').'];

                case 'twilio':
                    $sid = S::get('sms_username');
                    $r = Http::timeout(15)->withBasicAuth($sid, S::get('sms_api_key'))->get("https://api.twilio.com/2010-04-01/Accounts/{$sid}.json");

                    return $r->successful()
                        ? [true, 'Twilio accepted the account SID and auth token (account status: ' . $r->json('status') . ').']
                        : [false, 'Twilio said: ' . ($r->json('message') ?: 'HTTP ' . $r->status())];
            }
        } catch (\Throwable $e) {
            return [false, 'Could not reach the SMS company: ' . $e->getMessage()];
        }

        return [false, 'SMS is turned off.'];
    }
}
