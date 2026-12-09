<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Restricts HR & Payroll routes to admins, super admins, or authorized HR operators.
 */
class EnsureHrAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessHr(), 403, __('مش مسموحلك تدخل قسم الموارد البشرية.'));

        return $next($request);
    }
}
