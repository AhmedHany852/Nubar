<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Language;
use App\Models\Translation;
use App\Services\TranslationManager;
use Illuminate\Http\Request;

/**
 * Provides in-app translation editor, placeholder protection, and JSON import/export.
 */
class TranslationController extends Controller
{
    public function index(Request $request, TranslationManager $translations)
    {
        $languages = Language::orderBy('sort_order')->orderBy('id')->get();
        $code = (string) $request->query('lang', 'en');
        $selected = $languages->firstWhere('code', $code) ?? $languages->first();
        $targetCode = $selected ? $selected->code : 'en';

        $filter = (string) $request->query('filter', 'all');
        $q = trim((string) $request->query('q', ''));

        $allKeys = $translations->allKnownKeys();
        $enBase = $translations->baseJsonMap('en');
        $enDb = $translations->dbMap('en');
        $targetBase = $translations->baseJsonMap($targetCode);
        $targetDb = $translations->dbMap($targetCode);

        $rows = collect($allKeys)->map(function (string $key) use ($enBase, $enDb, $targetBase, $targetDb, $targetCode) {
            $enRef = $enDb[$key] ?? $enBase[$key] ?? '';
            $current = $targetDb[$key] ?? $targetBase[$key] ?? ($targetCode === 'ar' ? $key : '');
            $isModified = array_key_exists($key, $targetDb);
            $isTranslated = trim((string) $current) !== '';

            return [
                'key'           => $key,
                'hash'          => Translation::hashKey($key),
                'en_ref'        => $enRef,
                'value'         => $current,
                'is_modified'   => $isModified,
                'is_translated' => $isTranslated,
            ];
        });

        if ($filter === 'untranslated') {
            $rows = $rows->where('is_translated', false);
        } elseif ($filter === 'modified') {
            $rows = $rows->where('is_modified', true);
        }

        if ($q !== '') {
            $rows = $rows->filter(function ($row) use ($q) {
                return mb_stripos($row['key'], $q) !== false
                    || mb_stripos($row['en_ref'], $q) !== false
                    || mb_stripos($row['value'], $q) !== false;
            });
        }

        $totalCount = count($allKeys);
        $translatedCount = collect($allKeys)->filter(function ($k) use ($targetDb, $targetBase, $targetCode) {
            $val = $targetDb[$k] ?? $targetBase[$k] ?? ($targetCode === 'ar' ? $k : '');
            return trim((string) $val) !== '';
        })->count();

        return view('admin.translations.index', [
            'languages'       => $languages,
            'selected'        => $selected,
            'targetCode'      => $targetCode,
            'rows'            => $rows->values(),
            'filter'          => $filter,
            'q'               => $q,
            'totalCount'      => $totalCount,
            'translatedCount' => $translatedCount,
        ]);
    }

    public function update(Request $request, TranslationManager $translations)
    {
        $data = $request->validate([
            'language_code' => 'required|string|exists:languages,code',
            'items'         => 'required|array',
            'items.*.key'   => 'required|string',
            'items.*.value' => 'nullable|string',
        ]);

        $code = $data['language_code'];
        $errors = [];

        foreach ($data['items'] as $idx => $item) {
            $key = $item['key'];
            $val = $item['value'] ?? '';
            $missing = $translations->missingPlaceholders($key, $val);
            if ($missing) {
                $errors[] = __('النص «:key» يفتقد المتغيرات المطلوبة: :vars', [
                    'key'  => mb_substr($key, 0, 40),
                    'vars' => ':' . implode(', :', $missing),
                ]);
                continue;
            }

            $base = $translations->baseJsonMap($code)[$key] ?? ($code === 'ar' ? $key : '');
            if (trim($val) === trim((string) $base)) {
                $translations->upsertTranslation($code, $key, null, false);
            } else {
                $translations->upsertTranslation($code, $key, $val, true);
            }
        }

        if ($errors) {
            return back()->withErrors($errors);
        }

        ActivityLog::record('translations_updated', null, ['language' => $code]);
        return back()->with('success', __('تم حفظ الترجمات بنجاح'));
    }

    public function export(string $code, TranslationManager $translations)
    {
        abort_unless(Language::where('code', $code)->exists(), 404);

        $keys = $translations->allKnownKeys();
        $base = $translations->baseJsonMap($code);
        $db = $translations->dbMap($code);

        $payload = [];
        foreach ($keys as $key) {
            $payload[$key] = $db[$key] ?? $base[$key] ?? ($code === 'ar' ? $key : '');
        }

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, "translations-{$code}.json", [
            'Content-Type' => 'application/json; charset=utf-8',
        ]);
    }

    public function import(Request $request, string $code, TranslationManager $translations)
    {
        abort_unless(Language::where('code', $code)->exists(), 404);

        $request->validate([
            'file' => 'required|file|mimes:json,txt|max:2048',
        ]);

        $decoded = json_decode((string) file_get_contents($request->file('file')->getRealPath()), true);
        if (!is_array($decoded)) {
            return back()->withErrors(['file' => __('ملف JSON غير صالح.')]);
        }

        $skipped = 0;
        $saved = 0;

        foreach ($decoded as $key => $val) {
            if (!is_string($key) || !is_string($val)) {
                continue;
            }
            if ($translations->missingPlaceholders($key, $val)) {
                $skipped++;
                continue;
            }
            $translations->upsertTranslation($code, $key, $val, true);
            $saved++;
        }

        ActivityLog::record('translations_updated', null, ['language' => $code, 'imported' => $saved]);

        $msg = __('تم استيراد :count ترجمة.', ['count' => $saved]);
        if ($skipped > 0) {
            $msg .= ' ' . __('وتم تخطي :skip لوجود نقص في المتغيرات.', ['skip' => $skipped]);
        }

        return back()->with('success', $msg);
    }
}
