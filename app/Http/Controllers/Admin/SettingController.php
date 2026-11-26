<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'appName'    => Setting::appName(),
            'maxMb'      => Setting::maxUploadMb(),
            'extensions' => implode(', ', Setting::allowedExtensions()),
            'forbidden'  => Setting::FORBIDDEN_EXTENSIONS,
            'phpLimit'   => ini_get('upload_max_filesize'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'app_name'           => 'required|string|max:100',
            'max_upload_mb'      => 'required|integer|min:1|max:2048',
            'allowed_extensions' => ['required', 'string', 'max:500', 'regex:/^[a-zA-Z0-9,\s]+$/'],
        ]);

        $exts = collect(explode(',', strtolower($data['allowed_extensions'])))
            ->map(fn ($e) => trim($e))->filter()->unique()
            ->reject(fn ($e) => in_array($e, Setting::FORBIDDEN_EXTENSIONS, true))
            ->values();

        abort_if($exts->isEmpty(), 422, 'لازم تسمح بامتداد واحد على الأقل.');

        Setting::write('app_name', $data['app_name']);
        Setting::write('max_upload_mb', $data['max_upload_mb']);
        Setting::write('allowed_extensions', $exts->implode(','));

        ActivityLog::record('settings_updated');

        return back()->with('success', 'تم حفظ الإعدادات');
    }
}
