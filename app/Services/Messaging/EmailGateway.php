<?php

namespace App\Services\Messaging;

use App\Mail\BroadcastMail;
use App\Models\AppSetting as S;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

/**
 * Sends email through the mail server saved in Messages > Settings (no .env editing needed).
 */
class EmailGateway
{
    public static function configured(): bool
    {
        return S::has('smtp_host') && S::has('smtp_port') && S::has('smtp_from');
    }

    /** Point Laravel's "school" mailer at the saved server. */
    private function mailer()
    {
        $enc = S::get('smtp_encryption', 'tls');
        Config::set('mail.mailers.school', [
            'transport' => 'smtp',
            'host' => S::get('smtp_host'),
            'port' => (int) S::get('smtp_port', 587),
            'encryption' => $enc === 'none' ? null : $enc,   // tls | ssl
            'username' => S::get('smtp_username'),
            'password' => S::get('smtp_password'),
            'timeout' => 20,
            'auto_tls' => $enc !== 'none',
        ]);
        Config::set('mail.from', ['address' => S::get('smtp_from'), 'name' => S::get('smtp_from_name', school_name())]);
        Mail::purge('school');

        return Mail::mailer('school');
    }

    /** @return array{0: bool, 1: ?string} */
    public function send(string $to, ?string $name, string $subject, string $body): array
    {
        if (!self::configured()) {
            return [false, 'Email is not set up'];
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return [false, 'Not a valid email address'];
        }
        try {
            $this->mailer()->to($to, $name)->send(new BroadcastMail($subject, $body));

            return [true, null];
        } catch (\Throwable $e) {
            return [false, mb_substr($e->getMessage(), 0, 200)];
        }
    }
}
