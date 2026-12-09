<?php

namespace App\Support;

use App\Models\ReportSignature;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The signature printed on report cards for each school level. An admin
 * manages these from School Setup > Report Signatures; the image is a PNG
 * on the "public" disk, remembered in the report_signatures table.
 */
class ReportSignatures
{
    public const LEVELS = ['nursery', 'primary', 'secondary'];

    public const DEFAULT_TITLES = [
        'nursery' => 'Head Teacher (Nursery)',
        'primary' => 'Head Master/Mistress',
        'secondary' => 'Principal',
    ];

    /** @var array<string, ?string> request-level cache of data: URIs */
    private static array $dataUriCache = [];

    private static function row(string $level): ?ReportSignature
    {
        return ReportSignature::where('level', $level)->first();
    }

    public static function path(string $level): ?string
    {
        return self::row($level)?->file_path;
    }

    public static function title(string $level): string
    {
        $custom = self::row($level)?->title;

        return $custom ?: (self::DEFAULT_TITLES[$level] ?? '');
    }

    public static function name(string $level): ?string
    {
        return self::row($level)?->name;
    }

    /**
     * The signature image as an inline base64 data: URI, or null if none is
     * set / the file is missing. Cached per request since a report card can
     * render the same level's signature more than once (e.g. a preview and
     * the print view in the same page).
     */
    public static function dataUri(string $level): ?string
    {
        if (array_key_exists($level, self::$dataUriCache)) {
            return self::$dataUriCache[$level];
        }

        $path = self::path($level);

        if (!$path || !Storage::disk('public')->exists($path)) {
            return self::$dataUriCache[$level] = null;
        }

        $binary = Storage::disk('public')->get($path);

        return self::$dataUriCache[$level] = 'data:image/png;base64,' . base64_encode($binary);
    }

    /**
     * Reads the PNG colour-type byte to tell whether it actually has
     * transparency (colour type 4 or 6 = always has alpha; 3 = palette,
     * which only has alpha if it carries a tRNS chunk).
     */
    public static function hasTransparency(string $binary): bool
    {
        if (strlen($binary) < 26 || substr($binary, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }

        $colourType = ord($binary[25]);

        if (in_array($colourType, [4, 6], true)) {
            return true;
        }

        return $colourType === 3 && str_contains($binary, 'tRNS');
    }

    /**
     * Save a new signature image for a level: removes the old file, stores
     * the new one, and remembers it. Returns whether the uploaded PNG
     * actually has transparency, so the caller can warn if it doesn't.
     */
    public static function store(string $level, UploadedFile $file): bool
    {
        $old = self::path($level);
        if ($old && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        $filename = 'signatures/' . $level . '-' . time() . '.png';
        $binary = file_get_contents($file->getRealPath());
        Storage::disk('public')->put($filename, $binary);

        ReportSignature::updateOrCreate(['level' => $level], ['file_path' => $filename]);
        unset(self::$dataUriCache[$level]);

        return self::hasTransparency($binary);
    }

    public static function saveDetails(string $level, ?string $title, ?string $name): void
    {
        ReportSignature::updateOrCreate(
            ['level' => $level],
            ['title' => $title ?: null, 'name' => $name ?: null]
        );
    }

    public static function remove(string $level): void
    {
        $path = self::path($level);
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        ReportSignature::where('level', $level)->update(['file_path' => null]);
        unset(self::$dataUriCache[$level]);
    }
}
