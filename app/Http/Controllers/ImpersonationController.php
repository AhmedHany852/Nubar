<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    /** السوبر ادمن يدخل بحساب مستخدم (عشان يشوف اللي هو شايفه) */
    public function start(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 403, 'مينفعش تدخل بحساب سوبر ادمن');
        abort_unless($user->is_active, 403, 'الحساب موقوف');

        ActivityLog::record('impersonation_started', $user);

        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($user);

        return redirect()->route('folders.show');
    }

    public function stop(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_id');
        abort_unless($adminId, 403);

        $admin = User::findOrFail($adminId);
        abort_unless($admin->isSuperAdmin(), 403);

        $impersonated = $request->user();
        Auth::login($admin);
        ActivityLog::record('impersonation_ended', $impersonated);

        return redirect()->route('admin.users.index');
    }
}
