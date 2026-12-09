<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Restricts CRM routes to admins, super admins, or authorized CRM operators.
 */
class EnsureCrmAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessCrm(), 403, __('مش مسموحلك تدخل قسم إدارة علاقات العملاء CRM.'));

        return $next($request);
    }
}
