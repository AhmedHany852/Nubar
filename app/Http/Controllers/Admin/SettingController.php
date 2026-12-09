<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\TranslationManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Manages company branding, logo, theme colors, default language, search sensitivity, and upload rules.
 */
class SettingController extends Controller
{
    public function edit(TranslationManager $translations)
    {
        return view('admin.settings.edit', [
            'appName'           => Setting::read('app_name'),
            'appNameEn'         => Setting::read('app_name_en', ''),
            'logoUrl'           => Setting::logoUrl(),
            'companyEmail'      => Setting::read('company_email', ''),
            'companyPhone'      => Setting::read('company_phone', ''),
            'companyWebsite'    => Setting::read('company_website', ''),
            'companyAddress'    => Setting::read('company_address', ''),
            'primaryColor'      => Setting::primaryColor(),
            'colorPresets'      => Setting::COLOR_PRESETS,
            'defaultLocale'     => Setting::defaultLocale(),
            'searchSensitivity' => Setting::searchSensitivity(),
            'activeLanguages'   => $translations->activeLanguages(),
            'maxMb'             => Setting::maxUploadMb(),
            'extensions'        => implode(', ', Setting::allowedExtensions()),
            'forbidden'         => Setting::FORBIDDEN_EXTENSIONS,
            'phpLimit'          => ini_get('upload_max_filesize'),
        ]);
    }

    public function update(Request $request, TranslationManager $translations)
    {
        $activeCodes = $translations->activeLanguages()->pluck('code')->all();

        $data = $request->validate([
            'app_name'           => 'required|string|max:100',
            'app_name_en'        => 'nullable|string|max:100',
            'company_logo'       => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:2048',
            'remove_logo'        => 'nullable|boolean',
            'company_email'      => 'nullable|email|max:150',
            'company_phone'      => 'nullable|string|max:60',
            'company_website'    => 'nullable|string|max:200',
            'company_address'    => 'nullable|string|max:255',
            'primary_color'      => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_locale'     => ['required', Rule::in($activeCodes ?: ['ar', 'en'])],
            'search_sensitivity' => ['required', Rule::in(['exact', 'balanced', 'fuzzy'])],
            'max_upload_mb'      => 'required|integer|min:1|max:2048',
            'allowed_extensions' => ['required', 'string', 'max:500', 'regex:/^[a-zA-Z0-9,\s]+$/'],
        ]);

        $exts = collect(explode(',', strtolower($data['allowed_extensions'])))
            ->map(fn ($e) => trim($e))
            ->filter()
            ->unique()
            ->reject(fn ($e) => in_array($e, Setting::FORBIDDEN_EXTENSIONS, true))
            ->values();

        abort_if($exts->isEmpty(), 422, __('لازم تسمح بامتداد واحد على الأقل.'));

        $oldLogo = (string) Setting::read('company_logo', '');
        if ($request->boolean('remove_logo') && $oldLogo !== '') {
            Storage::disk('public')->delete($oldLogo);
            Setting::write('company_logo', '');
            $oldLogo = '';
        }

        if ($request->hasFile('company_logo')) {
            if ($oldLogo !== '') {
                Storage::disk('public')->delete($oldLogo);
            }
            $logoPath = $request->file('company_logo')->store('company', 'public');
            Setting::write('company_logo', $logoPath);
        }

        Setting::write('app_name', $data['app_name']);
        Setting::write('app_name_en', $data['app_name_en'] ?? '');
        Setting::write('company_email', $data['company_email'] ?? '');
        Setting::write('company_phone', $data['company_phone'] ?? '');
        Setting::write('company_website', $data['company_website'] ?? '');
        Setting::write('company_address', $data['company_address'] ?? '');
        Setting::write('primary_color', strtolower($data['primary_color']));
        Setting::write('default_locale', $data['default_locale']);
        Setting::write('search_sensitivity', $data['search_sensitivity']);
        Setting::write('max_upload_mb', $data['max_upload_mb']);
        Setting::write('allowed_extensions', $exts->implode(','));

        ActivityLog::record('settings_updated');
        return back()->with('success', __('تم حفظ إعدادات الشركة والنظام'));
    }
}
