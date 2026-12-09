<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sends the next batch of every unfinished message (same batch size and pause as the Messages settings), so
// messages keep going without anyone keeping a page open. Needs `php artisan schedule:run` to run every minute.
Artisan::command('messages:send', function () {
    $svc = app(\App\Services\Messaging\BroadcastService::class);
    foreach (\App\Models\Broadcast::whereIn('status', ['pending', 'sending'])->orderBy('id')->get() as $b) {
        $lock = \Illuminate\Support\Facades\Cache::lock('broadcast:' . $b->id, 120);
        if (!$lock->get()) {
            continue;
        }
        try {
            $p = $svc->processBatch($b);
            $this->info("Message #{$b->id}: {$p['done']} of {$p['total']} done" . (!empty($p['wait']) ? ", next batch in {$p['wait']}s" : ''));
        } finally {
            $lock->release();
        }
    }
})->purpose('Send the next batch of any messages that are still going out');

\Illuminate\Support\Facades\Schedule::command('messages:send')->everyMinute()->withoutOverlapping();
