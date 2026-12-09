<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Key/value settings for the e-classroom. Secret values (keys, private keys, client secrets) are encrypted
 * with the application key before they reach the database, so nobody has to edit the .env file.
 */
class EClassSetting extends Model
{
    protected $table = 'eclass_settings';

    protected $fillable = ['key', 'value', 'is_secret'];

    public const SECRETS = ['jaas_private_key', 'bbb_secret', 'zoom_client_secret'];

    private static ?array $cache = null;

    public static function all_(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (static::query()->get() as $row) {
                try {
                    self::$cache[$row->key] = $row->is_secret && $row->value !== null ? Crypt::decryptString($row->value) : $row->value;
                } catch (\Throwable $e) {
                    self::$cache[$row->key] = null; // app key changed: the secret has to be entered again
                }
            }
        }

        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $v = self::all_()[$key] ?? null;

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
}
