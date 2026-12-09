<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Editable website settings: key => [label, default, textarea?] */
    public const FIELDS = [
        'diocese' => ['Diocese / proprietor line (above the school name)', '', false],
        'tagline' => ['Motto / tagline', 'Knowledge, Character, Service', false],
        'phone' => ['Phone', '', false],
        'email' => ['Email', '', false],
        'address' => ['Address', '', true],
        'office_hours' => ['Office hours', 'Monday - Friday, 8:00 am - 4:00 pm', false],
        'facebook' => ['Facebook URL', '', false],
        'instagram' => ['Instagram URL', '', false],
        'twitter' => ['X / Twitter URL', '', false],
        'youtube' => ['YouTube URL', '', false],
        'hero_title' => ['Home banner heading', 'A tradition of excellence', false],
        'hero_text' => ['Home banner text', 'Educating the whole child in a disciplined, caring and academically rigorous environment.', true],
        'principal_name' => ['Principal\'s name', '', false],
        'principal_message' => ['Principal\'s message', '', true],
        'history' => ['Our story / history', '', true],
        'mission' => ['Mission', 'To provide quality, values-driven education that develops the whole child.', true],
        'vision' => ['Vision', 'To be a leading school producing responsible, innovative and compassionate leaders.', true],
        'stat_years' => ['Years of excellence (optional)', '', false],
        'map_embed' => ['Google Maps embed URL', '', false],
    ];

    public static function allKeyed(): array
    {
        $stored = static::pluck('value', 'key')->all();
        $out = [];
        foreach (self::FIELDS as $key => [$label, $default]) {
            $out[$key] = ($stored[$key] ?? '') !== '' ? $stored[$key] : $default;
        }
        foreach (['hero_image', 'principal_photo'] as $key) {
            $out[$key] = $stored[$key] ?? null;
        }

        return $out;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
