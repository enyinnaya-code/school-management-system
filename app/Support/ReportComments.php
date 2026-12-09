<?php

namespace App\Support;

use App\Models\ReportCommentBand;
use Illuminate\Support\Facades\Schema;

/**
 * Standard report card remarks, banded by the overall average. Only used
 * when a human hasn't typed one in - a hand-typed remark always wins.
 * Nursery has no averages and gets no remarks at all; this class is never
 * called for nursery.
 *
 * The wording is editable from School Setup > Report Comments
 * (report_comment_bands table); DEFAULT_BANDS below is only a fallback for
 * an install where that table doesn't exist yet or has been emptied out.
 */
class ReportComments
{
    // [minimum average, teacher, head master/mistress, principal]
    private const DEFAULT_BANDS = [
        [80, 'Excellent result. Keep up the good work.', 'You have done very well. Keep it up!', 'Outstanding performance. I am proud of your effort.'],
        [70, 'Very good result. Keep working hard.', 'Well done. You can still do better.', 'A very good performance. Keep the momentum.'],
        [60, 'Good performance. Put in more effort.', 'You are doing well, but you can do better.', 'A good result. Be more serious with your studies.'],
        [46, 'Fair result. You need to work harder.', 'You can do better. Take your studies more seriously.', 'Try harder next term for a better result.'],
        [45, 'Passed. Work harder next term.', 'A narrow pass. Put in more effort to achieve better results.', 'You have passed, but there is still much room for improvement.'],
        [0, 'Poor result. You need to sit up.', 'More seriousness and commitment are required.', 'You must improve your attitude towards your studies.'],
    ];

    /** @var array<int, array{0:int,1:string,2:string,3:string}>|null request-level cache */
    private static ?array $bandsCache = null;

    /**
     * Bands sorted highest-threshold-first, as [min_average, teacher, head, principal].
     */
    private static function bands(): array
    {
        if (self::$bandsCache !== null) {
            return self::$bandsCache;
        }

        if (!Schema::hasTable('report_comment_bands')) {
            return self::$bandsCache = self::DEFAULT_BANDS;
        }

        $rows = ReportCommentBand::orderByDesc('min_average')->get();

        if ($rows->isEmpty()) {
            return self::$bandsCache = self::DEFAULT_BANDS;
        }

        return self::$bandsCache = $rows->map(fn($row) => [
            (int) $row->min_average, $row->teacher_remark, $row->head_remark, $row->principal_remark,
        ])->all();
    }

    public static function forget(): void
    {
        self::$bandsCache = null;
    }

    private static function band(?float $average): ?array
    {
        if ($average === null || $average <= 0) {
            return null;
        }

        $rounded = (int) round($average);

        foreach (self::bands() as $band) {
            if ($rounded >= $band[0]) {
                return $band;
            }
        }

        return null;
    }

    public static function teacher($average): ?string
    {
        return self::band($average !== null ? (float) $average : null)[1] ?? null;
    }

    public static function head($average): ?string
    {
        return self::band($average !== null ? (float) $average : null)[2] ?? null;
    }

    public static function principal($average): ?string
    {
        return self::band($average !== null ? (float) $average : null)[3] ?? null;
    }
}
