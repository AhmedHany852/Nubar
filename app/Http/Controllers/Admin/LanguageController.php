<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Language;
use App\Models\Setting;
use App\Services\TranslationManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Allows super admins to add, toggle, prioritize, and remove interface languages.
 */
class LanguageController extends Controller
{
    public function index(TranslationManager $translations)
    {
        return view('admin.languages.index', [
            'languages' => Language::orderBy('sort_order')->orderBy('id')->get(),
            'totalKeys' => count($translations->allKnownKeys()),
        ]);
    }

    public function store(Request $request, TranslationManager $translations)
    {
        $data = $request->validate([
            'code'      => ['required', 'string', 'max:10', 'regex:/^[a-z]{2,8}(-[a-zA-Z]{2,4})?$/', 'unique:languages,code'],
            'name'      => 'required|string|max:100',
            'direction' => ['required', Rule::in(['rtl', 'ltr'])],
        ]);

        $lang = Language::create([
            'code'       => strtolower($data['code']),
            'name'       => $data['name'],
            'direction'  => $data['direction'],
            'is_active'  => true,
            'is_default' => false,
            'sort_order' => (int) Language::max('sort_order') + 1,
        ]);

        $translations->forgetLanguages();
        ActivityLog::record('language_created', $lang);

        return back()->with('success', __('تمت إضافة اللغة بنجاح'));
    }

    public function update(Request $request, Language $language, TranslationManager $translations)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:100',
            'direction' => ['required', Rule::in(['rtl', 'ltr'])],
            'is_active' => 'nullable|boolean',
        ]);

        $isActive = $request->boolean('is_active');
        if ($language->is_default && !$isActive) {
            return back()->withErrors(['language' => __('لا يمكن تعطيل اللغة الافتراضية.')]);
        }

        $language->update([
            'name'      => $data['name'],
            'direction' => $data['direction'],
            'is_active' => $isActive,
        ]);

        $translations->forgetLanguages();
        ActivityLog::record('language_updated', $language);

        return back()->with('success', __('تم تحديث اللغة'));
    }

    public function setDefault(Language $language, TranslationManager $translations)
    {
        Language::query()->update(['is_default' => false]);
        $language->update(['is_default' => true, 'is_active' => true]);
        Setting::write('default_locale', $language->code);
        $translations->forgetLanguages();

        ActivityLog::record('language_updated', $language, ['default' => true]);
        return back()->with('success', __('تم تعيين اللغة الافتراضية'));
    }

    public function destroy(Language $language, TranslationManager $translations)
    {
        if ($language->isCore()) {
            return back()->withErrors(['language' => __('العربية والإنجليزية لغتان أساسيتان لا يمكن حذفهما.')]);
        }
        if ($language->is_default) {
            return back()->withErrors(['language' => __('انقل اللغة الافتراضية أولاً قبل الحذف.')]);
        }

        $language->translations()->delete();
        ActivityLog::record('language_deleted', $language);
        $language->delete();
        $translations->forgetAll();

        return back()->with('success', __('تم حذف اللغة'));
    }
}
