<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A transferred student (student_transfers.status = 'transferred') keeps
 * their class_id and every result they ever had - transferring them never
 * deletes or moves anything. This only controls who can still see or touch
 * them: nobody except an admin, super admin or principal should be able to
 * open, list, or save results for a student who has left the school.
 */
class TransferGuard
{
    public const ALLOWED = [1, 2, 7]; // superAdmin, Admin, Principal

    private static ?array $idsCache = null;

    /**
     * True when the given (or currently logged-in) user is NOT one of the
     * roles allowed to see transferred students.
     */
    public static function appliesTo($user = null): bool
    {
        $user = $user ?: Auth::user();

        return $user !== null && !in_array($user->user_type, self::ALLOWED, true);
    }

    /**
     * Ids of every currently-transferred student, cached for the request.
     * Returns [] if student_transfers doesn't exist yet, so this never
     * breaks an install that hasn't run that migration.
     */
    public static function ids(): array
    {
        if (self::$idsCache !== null) {
            return self::$idsCache;
        }

        if (!Schema::hasTable('student_transfers')) {
            return self::$idsCache = [];
        }

        return self::$idsCache = DB::table('student_transfers')
            ->where('status', 'transferred')
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public static function forget(): void
    {
        self::$idsCache = null;
    }

    public static function isTransferred(int $studentId): bool
    {
        return in_array($studentId, self::ids(), true);
    }

    /**
     * Hide transferred students from a query, but only for users who
     * shouldn't see them. Safe to call unconditionally - it's a no-op for
     * admins/principal, and a no-op when nobody is currently transferred.
     *
     * Usage: ->tap(fn ($q) => TransferGuard::hide($q, 'id'))
     */
    public static function hide($query, string $column = 'users.id')
    {
        if (self::appliesTo()) {
            $ids = self::ids();
            if (!empty($ids)) {
                $query->whereNotIn($column, $ids);
            }
        }

        return $query;
    }

    /**
     * Abort with 403 if this student is transferred and the current user
     * isn't allowed to see transferred students. Accepts a User model or a
     * plain id.
     */
    public static function deny($studentOrId): void
    {
        $id = is_object($studentOrId) ? $studentOrId->id : (int) $studentOrId;

        if (self::appliesTo() && self::isTransferred($id)) {
            abort(403, 'This student has transferred out of the school. Only an administrator can open their records.');
        }
    }
}
