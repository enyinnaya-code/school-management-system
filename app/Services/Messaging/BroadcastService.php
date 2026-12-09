<?php

namespace App\Services\Messaging;

use App\Models\Announcement;
use App\Models\AppSetting as S;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Works out who a message goes to, stores it, and sends it in small batches (so no queue worker is needed:
 * the page asks for the next batch until everyone has been handled).
 */
class BroadcastService
{
    private const STAFF_TYPES = [2, 3, 6, 7, 8, 9, 10, 11];

    /** People for an audience: [['name','email','phone','kind'], ...] with duplicates removed. */
    public function audience(string $audience, array $classIds = []): Collection
    {
        $people = collect();

        if (in_array($audience, ['all_parents', 'class_parents', 'everyone'], true)) {
            $people = $people->merge($this->parents($audience === 'class_parents' ? $classIds : null));
        }
        if (in_array($audience, ['all_staff', 'everyone'], true)) {
            $people = $people->merge(
                User::whereIn('user_type', self::STAFF_TYPES)->where('is_active', 1)->get(['name', 'email', 'phone'])
                    ->map(fn ($u) => ['name' => $u->name, 'email' => $u->email, 'phone' => Phone::normalize($u->phone), 'kind' => 'staff'])
            );
        }

        // one person once, even if they appear as a parent account and as a student's guardian
        $seenEmail = $seenPhone = [];

        return $people->filter(function ($p) use (&$seenEmail, &$seenPhone) {
            $email = $p['email'] ? strtolower(trim($p['email'])) : null;
            $phone = $p['phone'];
            if (($email && isset($seenEmail[$email])) || ($phone && isset($seenPhone[$phone]))) {
                return false;
            }
            $email && $seenEmail[$email] = true;
            $phone && $seenPhone[$phone] = true;

            return $email || $phone;
        })->values();
    }

    private function parents(?array $classIds): Collection
    {
        $students = User::where('user_type', 4)->where('is_active', 1)
            ->when($classIds !== null, fn ($q) => $q->whereIn('class_id', $classIds ?: [0]));
        $studentIds = $students->pluck('id');

        $linked = User::where('user_type', 5)->where('is_active', 1)
            ->whereIn('id', DB::table('parent_student')->whereIn('student_id', $studentIds)->pluck('parent_id'))
            ->get(['name', 'email', 'phone'])
            ->map(fn ($u) => ['name' => $u->name, 'email' => $u->email, 'phone' => Phone::normalize($u->phone), 'kind' => 'parent']);

        // parents with no account yet: use the guardian details written on the student record
        $guardians = User::whereIn('id', $studentIds)->where(fn ($q) => $q->whereNotNull('guardian_email')->orWhereNotNull('guardian_phone'))
            ->get(['guardian_name', 'guardian_email', 'guardian_phone'])
            ->map(fn ($s) => ['name' => $s->guardian_name ?: 'Parent', 'email' => $s->guardian_email, 'phone' => Phone::normalize($s->guardian_phone), 'kind' => 'parent']);

        // a parent with no account at all when the whole school is chosen (no student link needed)
        $unlinked = collect();
        if ($classIds === null) {
            $unlinked = User::where('user_type', 5)->where('is_active', 1)->get(['name', 'email', 'phone'])
                ->map(fn ($u) => ['name' => $u->name, 'email' => $u->email, 'phone' => Phone::normalize($u->phone), 'kind' => 'parent']);
        }

        return $linked->merge($unlinked)->merge($guardians);
    }

    /** Counts for the "who will get this?" preview. */
    public function preview(string $audience, array $classIds = []): array
    {
        $p = $this->audience($audience, $classIds);

        return ['people' => $p->count(), 'emails' => $p->whereNotNull('email')->count(), 'phones' => $p->whereNotNull('phone')->count()];
    }

    public function create(User $by, array $data): Broadcast
    {
        $channels = array_values(array_intersect($data['channels'] ?? [], ['email', 'sms', 'portal']));

        return DB::transaction(function () use ($by, $data, $channels) {
            $people = in_array('email', $channels) || in_array('sms', $channels)
                ? $this->audience($data['audience'], $data['class_ids'] ?? [])
                : collect();

            $broadcast = Broadcast::create([
                'created_by' => $by->id,
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'],
                'audience' => $data['audience'],
                'class_ids' => $data['audience'] === 'class_parents' ? array_map('intval', $data['class_ids'] ?? []) : null,
                'channels' => $channels,
                'status' => $people->isEmpty() ? 'done' : 'pending',
                'total' => $people->count(),
                'completed_at' => $people->isEmpty() ? now() : null,
            ]);

            foreach ($people->chunk(200) as $chunk) {
                BroadcastRecipient::insert($chunk->map(fn ($p) => [
                    'broadcast_id' => $broadcast->id, 'name' => $p['name'], 'email' => $p['email'], 'phone' => $p['phone'],
                    'kind' => $p['kind'], 'processed' => false, 'created_at' => now(), 'updated_at' => now(),
                ])->all());
            }

            if (in_array('portal', $channels)) {
                Announcement::create([
                    'content' => '<p>' . nl2br(e(($data['subject'] ? $data['subject'] . "\n" : '') . $data['body'])) . '</p>',
                    'user_id' => $by->id,
                    'is_public' => !empty($data['is_public']),
                ]);
            }

            return $broadcast;
        });
    }

    public const DEFAULT_BATCH = 20;
    public const DEFAULT_PAUSE = 30;

    /** How many people go out in one batch (Messages > Settings > Sending speed). */
    public static function batchSize(): int
    {
        return max(1, min(100, (int) (S::get('send_batch_size') ?: self::DEFAULT_BATCH)));
    }

    /** Seconds to wait between one batch and the next. */
    public static function batchPause(): int
    {
        $v = S::get('send_batch_pause');

        return $v === null ? self::DEFAULT_PAUSE : max(0, min(3600, (int) $v));
    }

    /** Seconds still to wait before the next batch of this message may go out (0 = go now). */
    public function waitSeconds(Broadcast $b): int
    {
        $last = Cache::get('broadcast_last_batch:' . $b->id);

        return $last ? max(0, (int) ceil($last + self::batchPause() - microtime(true))) : 0;
    }

    /**
     * Send the next batch of people, but only when the pause since the previous batch has passed, so a message
     * always goes out in steady batches however many tabs or schedulers ask. Returns progress for the page.
     */
    public function processBatch(Broadcast $broadcast, ?int $limit = null): array
    {
        $wait = $this->waitSeconds($broadcast);
        if ($wait > 0 && $broadcast->status !== 'done') {
            return $this->progress($broadcast) + ['wait' => $wait];
        }
        $limit = $limit ?? self::batchSize();
        $email = app(EmailGateway::class);
        $sms = app(SmsGateway::class);
        $wantEmail = $broadcast->wants('email');
        $wantSms = $broadcast->wants('sms');
        $subject = $broadcast->subject ?: ('Message from ' . school_name());
        $smsText = $this->smsText($broadcast);

        $batch = $broadcast->recipients()->where('processed', false)->orderBy('id')->limit($limit)->get();

        foreach ($batch as $r) {
            if ($wantEmail && $r->email_status !== 'sent') {
                if (!$r->email) {
                    $r->email_status = 'skipped'; $r->email_error = 'No email address';
                } else {
                    [$ok, $err] = $email->send($r->email, $r->name, $subject, $broadcast->body);
                    $r->email_status = $ok ? 'sent' : 'failed'; $r->email_error = $err;
                }
            }
            if ($wantSms && $r->sms_status !== 'sent') {
                if (!$r->phone) {
                    $r->sms_status = 'skipped'; $r->sms_error = 'No phone number';
                } else {
                    [$ok, $err] = $sms->send($r->phone, $smsText);
                    $r->sms_status = $ok ? 'sent' : 'failed'; $r->sms_error = $err ? mb_substr($err, 0, 200) : null;
                }
            }
            $r->processed = true;
            $r->save();
        }

        $remaining = $broadcast->recipients()->where('processed', false)->count();
        $broadcast->update(['status' => $remaining ? 'sending' : 'done', 'completed_at' => $remaining ? null : now()]);
        Cache::put('broadcast_last_batch:' . $broadcast->id, microtime(true), now()->addDay());

        return $this->progress($broadcast->refresh()) + ['wait' => $remaining ? self::batchPause() : 0];
    }

    public function progress(Broadcast $b): array
    {
        $q = $b->recipients();

        return [
            'status' => $b->status,
            'total' => $b->total,
            'done' => (clone $q)->where('processed', true)->count(),
            'email_sent' => (clone $q)->where('email_status', 'sent')->count(),
            'email_failed' => (clone $q)->where('email_status', 'failed')->count(),
            'email_skipped' => (clone $q)->where('email_status', 'skipped')->count(),
            'sms_sent' => (clone $q)->where('sms_status', 'sent')->count(),
            'sms_failed' => (clone $q)->where('sms_status', 'failed')->count(),
            'sms_skipped' => (clone $q)->where('sms_status', 'skipped')->count(),
            'batch_size' => self::batchSize(),
            'pause' => self::batchPause(),
        ];
    }

    /** Put failed deliveries back in the queue to try once more (what already went out is never sent twice). */
    public function retryFailed(Broadcast $b): int
    {
        $failed = $b->recipients()->where(fn ($q) => $q->where('email_status', 'failed')->orWhere('sms_status', 'failed'))->get();
        foreach ($failed as $r) {
            if ($r->email_status === 'failed') { $r->email_status = null; $r->email_error = null; }
            if ($r->sms_status === 'failed') { $r->sms_status = null; $r->sms_error = null; }
            $r->processed = false;
            $r->save();
        }
        if ($failed->isNotEmpty()) {
            $b->update(['status' => 'pending', 'completed_at' => null]);
        }

        return $failed->count();
    }

    public function smsText(Broadcast $b): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($b->body)));
        $prefix = $b->subject ? $b->subject . ': ' : '';

        return Str::limit($prefix . $text, 450, '...');
    }
}
