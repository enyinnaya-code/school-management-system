<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Key/value settings edited by administrators in the portal (email server, SMS provider, Paystack, bank accounts).
 * Secret values are encrypted with the application key before they reach the database, so nobody has to edit
 * the .env file on the server.
 */
class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = ['key', 'value', 'is_secret'];

    public const SECRETS = ['smtp_password', 'sms_api_key', 'sms_auth_token', 'paystack_secret'];

    private static ?array $cache = null;

    private static function allValues(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (static::query()->get() as $row) {
                try {
                    self::$cache[$row->key] = $row->is_secret && $row->value !== null ? Crypt::decryptString($row->value) : $row->value;
                } catch (\Throwable $e) {
                    self::$cache[$row->key] = null; // application key changed: the secret has to be entered again
                }
            }
        }

        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $v = self::allValues()[$key] ?? null;

        return ($v === null || $v === '') ? $default : $v;
    }

    public static function has(string $key): bool
    {
        return self::get($key) !== null;
    }

    public static function put(string $key, ?string $value): void
    {
        $secret = in_array($key, self::SECRETS, true);
        $stored = ($secret && $value !== null && $value !== '') ? Crypt::encryptString($value) : $value;
        static::updateOrCreate(['key' => $key], ['value' => $stored, 'is_secret' => $secret]);
        self::$cache = null;
    }

    /** JSON settings such as the list of bank accounts. */
    public static function json(string $key, array $default = []): array
    {
        $v = self::get($key);

        return $v ? (json_decode($v, true) ?: $default) : $default;
    }
}
