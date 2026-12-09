<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Only school administrators may manage the public website content.
 */
class SiteAdmin
{
    private const ROLES = [1, 2, 7, 8, 11];

    public function handle(Request $request, Closure $next)
    {
        abort_unless(in_array($request->user()?->user_type, self::ROLES), 403);

        return $next($request);
    }
}
