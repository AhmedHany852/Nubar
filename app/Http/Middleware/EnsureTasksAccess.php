<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Restricts Tasks & Follow-ups routes to admins, super admins, or authorized users.
 */
class EnsureTasksAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessTasks(), 403, __('مش مسموحلك تدخل قسم المهام ومتابعة التاسكات.'));

        return $next($request);
    }
}
