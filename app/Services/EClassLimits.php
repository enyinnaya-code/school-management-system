<?php

namespace App\Services;

use App\Models\EClassParticipant;
use App\Models\EClassSession;
use App\Models\EClassSetting as S;
use App\Models\User;
use Carbon\Carbon;

/**
 * Caps for live classes (E-Classroom > Settings): how many classes may run at the same time and how many students
 * may join one class. The video itself runs on the provider, so these protect the school server from a rush of
 * joins and keep each class inside what the chosen video service can carry. 0 means "no limit".
 */
class EClassLimits
{
    public const DEFAULT_LIVE = 3;
    public const DEFAULT_STUDENTS = 50;

    public static function maxLive(): int
    {
        $v = S::get('max_live_classes');

        return $v === null ? self::DEFAULT_LIVE : max(0, (int) $v);
    }

    public static function maxStudents(): int
    {
        $v = S::get('max_students_per_class');

        return $v === null ? self::DEFAULT_STUDENTS : max(0, (int) $v);
    }

    /** Sessions that are still on and whose time overlaps [start, end]. */
    public function overlapping(Carbon $start, Carbon $end, ?int $ignoreId = null): int
    {
        return EClassSession::where('is_active', 1)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $end)
            ->whereRaw('DATE_ADD(start_time, INTERVAL duration_minutes MINUTE) > ?', [$start])
            ->count();
    }

    /** Why a class cannot be booked at this time, or null when it can. */
    public function bookingProblem(Carbon $start, int $minutes): ?string
    {
        $max = self::maxLive();
        if ($max === 0) {
            return null;
        }
        $n = $this->overlapping($start, $start->copy()->addMinutes($minutes));

        return $n >= $max
            ? "Only {$max} live " . ($max === 1 ? 'class' : 'classes') . ' can run at the same time, and ' . ($n === 1 ? '1 is' : "{$n} are") . ' already booked for part of that period. Please choose another time.'
            : null;
    }

    /** Students who have taken a seat in the class (opening the join page counts). */
    public function studentsIn(EClassSession $s): int
    {
        return EClassParticipant::where('session_id', $s->id)
            ->whereIn('user_id', User::where('user_type', 4)->select('id'))
            ->count();
    }

    public function isFullFor(EClassSession $s, $user): bool
    {
        $max = self::maxStudents();
        if ($max === 0 || (int) $user->user_type !== 4) {
            return false; // teachers and staff are never turned away
        }
        if (EClassParticipant::where('session_id', $s->id)->where('user_id', $user->id)->exists()) {
            return false; // already has a seat
        }

        return $this->studentsIn($s) >= $max;
    }
}
