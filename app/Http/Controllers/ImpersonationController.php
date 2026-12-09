<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user)
    {
        $admin = $request->user();
        abort_unless($admin->isSuperAdmin(), 403);
        abort_if($user->isSuperAdmin(), 403, __('مينفعش تدخل بحساب سوبر ادمن تاني.'));
        abort_unless($user->is_active, 422, __('الحساب ده موقوف.'));

        ActivityLog::record('impersonation_started', $user);
        session()->put('impersonator_id', $admin->id);
        Auth::login($user);

        return redirect()->route('folders.show')->with('success', __('أنت الآن تتصفح بحساب: :name', ['name' => $user->name]));
    }

    public function stop(Request $request)
    {
        $originalId = session()->pull('impersonator_id');
        abort_unless($originalId, 404);

        $admin = User::findOrFail($originalId);
        Auth::login($admin);
        ActivityLog::record('impersonation_ended', $admin);

        return redirect()->route('admin.users.index')->with('success', __('رجعت لحسابك الأصلي'));
    }
}
