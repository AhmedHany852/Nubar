<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'email'  => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => 'nullable|string|max:10',
        ]);

        $user->update($data);
        if (!empty($data['locale'])) {
            $request->session()->put('locale', $data['locale']);
        }
        ActivityLog::record('profile_updated', $user);

        return back()->with('success', __('تم تحديث بياناتك'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        $request->user()->update(['password' => $data['password']]);
        ActivityLog::record('profile_updated', $request->user(), ['changed' => 'password']);

        return back()->with('success', __('تم تغيير كلمة السر'));
    }
}
