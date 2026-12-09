<?php

namespace App\Support;

/**
 * Automatic remarks for printed report cards, chosen from the student's average score.
 * Used only when nobody has typed a remark for the student. Nursery report cards get no remarks.
 */
class ReportComments
{
    /** band => [class teacher, head master/mistress (primary), principal (secondary)] */
    private const BANDS = [
        0 => ['Excellent result. Keep up the good work.', 'You have done very well. Keep it up!', 'Outstanding performance. I am proud of your effort.'],
        1 => ['Very good result. Keep working hard.', 'Well done. You can still do better.', 'A very good performance. Keep the momentum.'],
        2 => ['Good performance. Put in more effort.', 'You are doing well, but you can do better.', 'A good result. Be more serious with your studies.'],
        3 => ['Fair result. You need to work harder.', 'You can do better. Take your studies more seriously.', 'Try harder next term for a better result.'],
        4 => ['Passed. Work harder next term.', 'A narrow pass. Put in more effort to achieve better results.', 'You have passed, but there is still much room for improvement.'],
        5 => ['Poor result. You need to sit up.', 'More seriousness and commitment are required.', 'You must improve your attitude towards your studies.'],
    ];

    private const COLUMN = ['teacher' => 0, 'head' => 1, 'principal' => 2];

    /** 80-100, 70-79, 60-69, 46-59, 45, 44 and below. The average is rounded to a whole number first. */
    public static function band($average): ?int
    {
        if ($average === null || $average === '' || !is_numeric($average) || (float) $average <= 0) {
            return null; // no results yet: nothing to comment on
        }
        $n = (int) round((float) $average);

        return match (true) {
            $n >= 80 => 0,
            $n >= 70 => 1,
            $n >= 60 => 2,
            $n >= 46 => 3,
            $n === 45 => 4,
            default => 5,
        };
    }

    public static function for(string $who, $average): string
    {
        $band = self::band($average);

        return $band === null ? '' : self::BANDS[$band][self::COLUMN[$who]];
    }

    public static function teacher($average): string
    {
        return self::for('teacher', $average);
    }

    public static function head($average): string
    {
        return self::for('head', $average);
    }

    public static function principal($average): string
    {
        return self::for('principal', $average);
    }
}
