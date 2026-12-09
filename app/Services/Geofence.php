<?php

namespace App\Services;

use App\Models\AppSetting as S;
use Illuminate\Http\Request;

/**
 * Attendance geofence: when switched on, attendance can only be marked by someone whose device is inside the
 * school's circle. The browser sends its position with the form and the server checks it again.
 */
class Geofence
{
    public const MAX_ACCURACY = 150; // metres: a vaguer fix than this cannot prove anyone is on the grounds

    public static function enabled(): bool
    {
        return S::get('geofence_enabled') === '1' && self::centre() !== null;
    }

    /** @return array{0: float, 1: float}|null */
    public static function centre(): ?array
    {
        $lat = S::get('geofence_lat');
        $lng = S::get('geofence_lng');

        return is_numeric($lat) && is_numeric($lng) ? [(float) $lat, (float) $lng] : null;
    }

    public static function radius(): int
    {
        return max(20, (int) (S::get('geofence_radius') ?: 150));
    }

    public static function adminsExempt(): bool
    {
        return S::get('geofence_admin_exempt') === '1';
    }

    /** Does the rule apply to the person marking? */
    public static function appliesTo($user): bool
    {
        return self::enabled() && !(self::adminsExempt() && in_array((int) $user->user_type, [1, 2], true));
    }

    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $a = deg2rad($lat2 - $lat1);
        $b = deg2rad($lng2 - $lng1);
        $h = sin($a / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($b / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
    }

    /** @return array{0: bool, 1: string, 2: ?int} ok, message, metres from the school */
    public static function check(?float $lat, ?float $lng, ?float $accuracy): array
    {
        $c = self::centre();
        if ($c === null) {
            return [true, '', null];
        }
        if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180) {
            return [false, 'We could not find your location. Allow location access in your browser and try again.', null];
        }
        $metres = (int) round(self::distance($c[0], $c[1], $lat, $lng));
        if ($accuracy !== null && $accuracy > self::MAX_ACCURACY) {
            return [false, 'Your location signal is too weak (accurate to only ' . (int) $accuracy . ' m). Move near a window or outside and try again.', $metres];
        }
        if ($metres > self::radius()) {
            return [false, 'You are about ' . self::human($metres) . ' from the school. Attendance can only be marked within ' . self::human(self::radius()) . ' of the school.', $metres];
        }

        return [true, '', $metres];
    }

    public static function human(int $m): string
    {
        return $m >= 1000 ? round($m / 1000, 1) . ' km' : $m . ' m';
    }

    /** Called at the top of a marking action: returns a redirect when the person is outside, otherwise null. */
    public static function guard(Request $request)
    {
        if (!self::appliesTo($request->user())) {
            return null;
        }
        [$ok, $message] = self::check(
            is_numeric($request->input('geo_lat')) ? (float) $request->input('geo_lat') : null,
            is_numeric($request->input('geo_lng')) ? (float) $request->input('geo_lng') : null,
            is_numeric($request->input('geo_accuracy')) ? (float) $request->input('geo_accuracy') : null,
        );

        return $ok ? null : back()->withInput()->with('error', $message);
    }
}
