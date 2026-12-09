<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Students who have transferred to another school stay in the database (their class and old results are kept) but
 * must disappear for everyone except the administrators and the principal: they cannot be listed, opened, marked or
 * have results saved for them. Administrators can also revert a transfer.
 */
class TransferGuard
{
    /** Roles that may still see transferred students: super admin (1), admin (2) and principal (7). */
    private const ALLOWED = [1, 2, 7];

    private static ?bool $table = null;
    private static ?array $ids = null;

    /** Installs that have not run the transfers migration have nothing to hide. */
    private static function tableExists(): bool
    {
        return self::$table ??= Schema::hasTable('student_transfers');
    }

    /** Does the rule apply to this person? Everyone except administrators and the principal. */
    public static function appliesTo($user = null): bool
    {
        $user ??= Auth::user();

        return $user !== null && !in_array((int) $user->user_type, self::ALLOWED, true);
    }

    /** @return array<int,int> ids of the students currently marked as transferred */
    public static function ids(): array
    {
        if (!self::tableExists()) {
            return [];
        }

        return self::$ids ??= DB::table('student_transfers')->where('status', 'transferred')->pluck('student_id')->map(fn ($i) => (int) $i)->all();
    }

    /** Forget what was remembered (after a transfer is made or reverted). */
    public static function forget(): void
    {
        self::$ids = null;
    }

    public static function isTransferred(int $studentId): bool
    {
        return in_array($studentId, self::ids(), true);
    }

    /** Leave transferred students out of a list that staff will see. $column is the student id column. */
    public static function hide($query, string $column = 'users.id')
    {
        if (self::appliesTo() && ($ids = self::ids())) {
            $query->whereNotIn($column, $ids);
        }

        return $query;
    }

    /** Refuse to open or change a transferred student's records for staff. */
    public static function deny($student): void
    {
        $id = $student instanceof User ? (int) $student->id : (int) $student;
        if (self::appliesTo() && self::isTransferred($id)) {
            abort(403, 'This student has transferred out of the school. Only an administrator can open their records.');
        }
    }
}
