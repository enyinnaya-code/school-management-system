<?php

namespace App\Support;

use App\Models\AppSetting as S;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The signatures printed on report cards: one for the nursery head, one for the primary head master/mistress and one
 * for the secondary principal. Each is a transparent PNG kept on the public disk and chosen in Settings > Report
 * Signatures, so a new head only needs a new picture, not a developer.
 */
class ReportSignatures
{
    public const LEVELS = ['nursery' => 'Nursery', 'primary' => 'Primary', 'secondary' => 'Secondary'];

    public const DEFAULT_TITLES = [
        'nursery' => 'Head Teacher (Nursery)',
        'primary' => 'Head Master/Mistress',
        'secondary' => 'Principal',
    ];

    private static array $cache = [];

    public static function levelFor(bool $isPrimary): string
    {
        return $isPrimary ? 'primary' : 'secondary';
    }

    public static function path(string $level): ?string
    {
        return S::get("sig_{$level}_file");
    }

    public static function title(string $level): string
    {
        return S::get("sig_{$level}_title") ?: self::DEFAULT_TITLES[$level];
    }

    public static function name(string $level): ?string
    {
        return S::get("sig_{$level}_name");
    }

    /** The signature as an inline data URI (works in every view, print or screen), or null when none is set. */
    public static function dataUri(string $level): ?string
    {
        if (array_key_exists($level, self::$cache)) {
            return self::$cache[$level];
        }
        $path = self::path($level);
        $uri = null;
        if ($path && Storage::disk('public')->exists($path)) {
            $uri = 'data:image/png;base64,' . base64_encode(Storage::disk('public')->get($path));
        }

        return self::$cache[$level] = $uri;
    }

    /** Does this PNG have transparency? A solid background would print as a white box over the page. */
    public static function hasTransparency(string $binary): bool
    {
        if (strlen($binary) < 30 || substr($binary, 1, 3) !== 'PNG') {
            return false;
        }
        $colourType = ord($binary[25]);

        return in_array($colourType, [4, 6], true) || ($colourType === 3 && str_contains($binary, 'tRNS'));
    }

    /** @return bool whether the saved image has a transparent background */
    public static function store(string $level, UploadedFile $file): bool
    {
        $binary = file_get_contents($file->getRealPath());
        self::remove($level);
        $name = 'signatures/' . $level . '-' . time() . '.png';
        Storage::disk('public')->put($name, $binary);
        S::put("sig_{$level}_file", $name);
        unset(self::$cache[$level]);

        return self::hasTransparency($binary);
    }

    public static function remove(string $level): void
    {
        if ($old = self::path($level)) {
            Storage::disk('public')->delete($old);
        }
        S::put("sig_{$level}_file", null);
        unset(self::$cache[$level]);
    }
}
