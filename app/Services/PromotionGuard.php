<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Rules that keep promotions in order.
 *
 * A student counts as "promoted" for a session once a completed, not rolled-back promotion has a record for them in
 * that session (whether they moved up, repeated or graduated). Everyone who is active, has a class and has no such
 * record is still waiting to be promoted, except students admitted after the session's first promotion was processed:
 * they were admitted into their actual class and are not part of that round.
 */
class PromotionGuard
{
    /** @return \Illuminate\Support\Collection<int,int> ids of the students already dealt with in the session */
    public function processedIds(int $sessionId)
    {
        return DB::table('promotion_records as pr')
            ->join('promotions as p', 'p.id', '=', 'pr.promotion_id')
            ->where('p.session_id', $sessionId)
            ->where('p.status', 'completed')
            ->where('pr.is_rolled_back', false)
            ->pluck('pr.student_id')
            ->unique()
            ->values();
    }

    /**
     * Classes that still hold students who have not been promoted in the session.
     *
     * @param  array<int>|null  $classIds   only look at these classes (null = every class)
     * @param  array<int>       $excludeIds students to leave out (the ones being promoted in this very batch)
     * @return array<int,array{class_id:int,class:string,count:int}>
     */
    public function pendingByClass(int $sessionId, ?array $classIds = null, array $excludeIds = []): array
    {
        $processed = $this->processedIds($sessionId)->all();

        // Students admitted once promotions for the session have started are placed straight into the class they
        // really belong to, so they never wait to be promoted.
        $firstPromotion = DB::table('promotions')->where('session_id', $sessionId)->where('status', 'completed')->min('processed_at');

        $rows = User::where('user_type', 4)
            ->where('is_active', 1)
            ->whereNotNull('class_id')
            ->when($classIds !== null, fn ($q) => $q->whereIn('class_id', $classIds))
            ->when($processed, fn ($q) => $q->whereNotIn('id', $processed))
            ->when($firstPromotion, fn ($q) => $q->where(fn ($w) => $w->whereNull('created_at')->orWhere('created_at', '<=', $firstPromotion)))
            ->when($excludeIds, fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->selectRaw('class_id, count(*) as total')
            ->groupBy('class_id')
            ->pluck('total', 'class_id');

        if ($rows->isEmpty()) {
            return [];
        }

        $classes = SchoolClass::whereIn('id', $rows->keys())->get(['id', 'name', 'section_id'])->keyBy('id');

        return $rows->map(fn ($n, $id) => ['class_id' => (int) $id, 'class' => $classes[$id]->name ?? ('Class ' . $id), 'count' => (int) $n, 'order' => ($classes[$id]->section_id ?? 0) * 1000 + $id])
            ->sortBy('order')->map(fn ($r) => ['class_id' => $r['class_id'], 'class' => $r['class'], 'count' => $r['count']])
            ->values()->all();
    }

    /** "JSS 1 (5 students), JSS 2 (3 students)" */
    public function describe(array $pending): string
    {
        return implode(', ', array_map(fn ($r) => $r['class'] . ' (' . $r['count'] . ' ' . ($r['count'] === 1 ? 'student' : 'students') . ')', $pending));
    }
}
