<?php

namespace App\Services\Fees;

use App\Models\AppSetting as S;
use App\Models\FeePayment;
use Illuminate\Support\Facades\Http;

/**
 * Paystack card / bank / USSD payments. Keys come from Fees > Settings (stored encrypted in the database).
 */
class PaystackService
{
    private const API = 'https://api.paystack.co';

    public static function configured(): bool
    {
        return S::has('paystack_public') && S::has('paystack_secret');
    }

    public static function mode(): string
    {
        return str_starts_with((string) S::get('paystack_secret'), 'sk_live') ? 'live' : 'test';
    }

    private function http()
    {
        return Http::timeout(25)->acceptJson()->withToken((string) S::get('paystack_secret'));
    }

    /** Starts a payment and returns the Paystack page the parent must be sent to. */
    public function initialize(FeePayment $payment, string $email, string $callbackUrl): string
    {
        $res = $this->http()->post(self::API . '/transaction/initialize', [
            'email' => $email,
            'amount' => (int) round(((float) $payment->amount) * 100),   // Paystack counts in kobo
            'currency' => 'NGN',
            'reference' => $payment->reference,
            'callback_url' => $callbackUrl,
            'metadata' => ['payment_id' => $payment->id, 'invoice' => $payment->invoice?->invoice_no, 'student' => $payment->student?->name],
        ]);

        if (!$res->successful() || !$res->json('status') || !$res->json('data.authorization_url')) {
            throw new \RuntimeException('Paystack could not start the payment: ' . ($res->json('message') ?: 'HTTP ' . $res->status()));
        }

        return $res->json('data.authorization_url');
    }

    /** Asks Paystack what really happened. @return array{0: bool, 1: array} */
    public function verify(string $reference): array
    {
        $res = $this->http()->get(self::API . '/transaction/verify/' . rawurlencode($reference));
        $data = $res->json('data') ?? [];

        return [$res->successful() && ($data['status'] ?? null) === 'success', $data];
    }

    /** Is this webhook really from Paystack? */
    public function validSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) S::get('paystack_secret');

        return $secret !== '' && $signature && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    /** @return array{0: bool, 1: string} */
    public function test(): array
    {
        if (!self::configured()) {
            return [false, 'Enter both the public key and the secret key first.'];
        }
        try {
            $res = $this->http()->get(self::API . '/balance');
            if ($res->successful()) {
                return [true, 'Paystack accepted the secret key (' . self::mode() . ' mode).'];
            }

            return [false, 'Paystack said: ' . ($res->json('message') ?: 'HTTP ' . $res->status())];
        } catch (\Throwable $e) {
            return [false, 'Could not reach Paystack: ' . $e->getMessage()];
        }
    }
}
