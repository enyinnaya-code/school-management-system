<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes form actions idempotent (creating a student, sending an announcement, deleting, ...).
 *
 * Every portal form carries a one-off token (`_idem`, added by the page script). The first request with a token
 * does the work and its outcome is remembered for ten minutes. If the same token arrives again (double click,
 * browser refresh and "resubmit", back button, a retry after a slow connection) the work is NOT repeated: the
 * person is sent to the same place with the same success message as the first time.
 *
 * Requests without a token (API calls, old forms) pass through unchanged, and failed attempts (validation errors,
 * exceptions) are forgotten so the person can correct the form and submit again.
 */
class PreventDuplicateSubmission
{
    private const TTL = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('_idem') ?: $request->header('Idempotency-Key');

        // Background (AJAX) requests are left alone: a page may legitimately send several of them with one token.
        if (!$token || $request->ajax() || $request->expectsJson()
            || !in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) || !$request->hasSession()) {
            return $next($request);
        }

        $key = 'idem:' . sha1(($request->user()?->id ?? 'guest') . '|' . $request->method() . '|' . $request->path() . '|' . $token);

        // First one in does the work; everybody else waits for its result.
        if (!Cache::add($key, 'pending', self::TTL)) {
            return $this->replay($request, $key);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($key);
            throw $e;
        }

        $this->remember($request, $response, $key);

        return $response;
    }

    private function remember(Request $request, Response $response, string $key): void
    {
        $session = $request->session();
        $failed = $session->has('errors') && $session->get('errors')->any();

        if ($response instanceof RedirectResponse && !$failed && !$session->has('error')) {
            Cache::put($key, [
                'url' => $response->getTargetUrl(),
                'flash' => array_filter([
                    'success' => $session->get('success'),
                    'info' => $session->get('info'),
                    'warning' => $session->get('warning'),
                ]),
            ], self::TTL);

            return;
        }

        Cache::forget($key); // failed, or a download/page that cannot be replayed: allow a fresh attempt
    }

    private function replay(Request $request, string $key): Response
    {
        // The first request may still be running: give it a few seconds to finish.
        for ($i = 0; $i < 25; $i++) {
            $state = Cache::get($key);
            if (is_array($state)) {
                $redirect = redirect($state['url']);
                foreach ($state['flash'] as $type => $message) {
                    $redirect->with($type, $message);
                }

                return $redirect;
            }
            if ($state === null) { // first attempt failed and was forgotten: this one should run normally
                return redirect()->back()->with('info', 'The first attempt did not complete. Please submit again.');
            }
            usleep(200000);
        }

        return redirect()->back()->with('info', 'Your request is still being processed. Please wait a moment before trying again.');
    }
}
