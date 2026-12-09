<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Restricts treasury routes to admins, super admins, or authorized treasury operators.
 */
class EnsureTreasuryAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessTreasury(), 403, __('مش مسموحلك تدخل قسم الخزنة.'));

        return $next($request);
    }
}
