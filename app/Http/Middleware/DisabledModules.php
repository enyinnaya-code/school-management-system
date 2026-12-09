<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The school does not use boarding (hostels), CBT, fees/payments, or counselling.
 * Their routes stay registered (so shared views still resolve route names)
 * but every request to them is a 404.
 */
class DisabledModules
{
    private const BLOCKED = [
        'hostels.*',
        'payment.*', 'bursar.*', 'bursary.*', 'fee.*', 'misc.fee.*',
        'other.expense.*', 'finance.*', 'parent.ward.fee_prospectus',
        'parents.transaction.history', 'transactions.*',
        'counsellor.*',
    ];

    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs(...self::BLOCKED)) {
            abort(404);
        }

        return $next($request);
    }
}
