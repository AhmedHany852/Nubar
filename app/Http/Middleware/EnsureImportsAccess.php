<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureImportsAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessImports(), 403, __('مش مسموحلك تدخل قسم الاستيراد والشحن.'));

        return $next($request);
    }
}
