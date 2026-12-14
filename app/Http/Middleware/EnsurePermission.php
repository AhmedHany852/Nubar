<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = $request->user();
        abort_unless($user && $user->hasAnyPermission($permissions), 403, __('مش مسموحلك تدخل الصفحة دي.'));

        return $next($request);
    }
}
