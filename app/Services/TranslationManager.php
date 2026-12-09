<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Translation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Coordinates cached active languages, database translation overrides, and JSON sync.
 */
class TranslationManager
{
    public const CACHE_LANGS = 'dms.languages.v2';
    public const CACHE_MAP_PREFIX = 'dms.translations.v2.';

    public function allLanguages(): Collection
    {
        try {
            if (!Schema::hasTable('languages')) {
                return $this->fallbackLanguages();
            }

            $rows = Cache::rememberForever(self::CACHE_LANGS, function () {
                return Language::orderBy('sort_order')
                    ->orderBy('id')
                    ->get(['id', 'code', 'name', 'direction', 'is_active', 'is_default', 'sort_order'])
                    ->map(fn (Language $l) => [
                        'id'         => (int) $l->id,
                        'code'       => (string) $l->code,
                        'name'       => (string) $l->name,
                        'direction'  => (string) $l->direction,
                        'is_active'  => (bool) $l->is_active,
                        'is_default' => (bool) $l->is_default,
                        'sort_order' => (int) $l->sort_order,
                    ])
                    ->all();
            });

            if (!is_array($rows) || $rows === []) {
                return $this->fallbackLanguages();
            }

            return collect($rows)->map(function (array $row) {
                $lang = new Language();
                $lang->forceFill($row);
                $lang->exists = true;
                return $lang;
            });
        } catch (\Throwable) {
            return $this->fallbackLanguages();
        }
    }

    public function activeLanguages(): Collection
    {
        return $this->allLanguages()->where('is_active', true)->values();
    }

    public function findActive(string $code): ?Language
    {
        return $this->activeLanguages()->firstWhere('code', $code);
    }

    public function defaultLanguage(): Language
    {
        $active = $this->activeLanguages();
        return $active->firstWhere('is_default', true) ?? $active->first() ?? $this->fallbackLanguages()->first();
    }

    public function dbMap(string $locale): array
    {
        try {
            if (!Schema::hasTable('translations')) {
                return [];
            }

            return Cache::rememberForever(self::CACHE_MAP_PREFIX . $locale, function () use ($locale) {
                return Translation::where('language_code', $locale)
                    ->whereNotNull('value')
                    ->where('value', '!=', '')
                    ->pluck('value', 'key')
                    ->all();
            });
        } catch (\Throwable) {
            return [];
        }
    }

    public function baseJsonMap(string $locale): array
    {
        $path = lang_path($locale . '.json');
        if (!File::exists($path)) {
            return [];
        }
        $decoded = json_decode(File::get($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Collect all known source keys across en.json, ar.json, and database overrides.
     */
    public function allKnownKeys(): array
    {
        $en = $this->baseJsonMap('en');
        $ar = $this->baseJsonMap('ar');
        $keys = array_unique(array_merge(array_keys($en), array_keys($ar)));

        try {
            if (Schema::hasTable('translations')) {
                $dbKeys = Translation::query()->distinct()->pluck('key')->all();
                $keys = array_unique(array_merge($keys, $dbKeys));
            }
        } catch (\Throwable) {
        }

        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
        return array_values($keys);
    }

    public function extractPlaceholders(string $text): array
    {
        preg_match_all('/(?<![a-zA-Z0-9_]):([a-zA-Z_][a-zA-Z0-9_]*)/', $text, $m);
        $list = array_unique($m[1] ?? []);
        sort($list);
        return $list;
    }

    public function missingPlaceholders(string $sourceKey, string $translated): array
    {
        if (trim($translated) === '') {
            return [];
        }
        $expected = $this->extractPlaceholders($sourceKey);
        if (!$expected) {
            return [];
        }
        $actual = $this->extractPlaceholders($translated);
        return array_values(array_diff($expected, $actual));
    }

    public function upsertTranslation(string $locale, string $key, ?string $value, bool $isCustom = true): void
    {
        $hash = Translation::hashKey($key);
        $clean = $value !== null ? trim($value) : null;

        if ($clean === null || $clean === '') {
            Translation::where('language_code', $locale)->where('key_hash', $hash)->delete();
        } else {
            Translation::updateOrCreate(
                ['language_code' => $locale, 'key_hash' => $hash],
                ['key' => $key, 'value' => $clean, 'is_custom' => $isCustom]
            );
        }

        $this->forgetLocale($locale);
    }

    public function forgetLanguages(): void
    {
        Cache::forget(self::CACHE_LANGS);
    }

    public function forgetLocale(string $locale): void
    {
        Cache::forget(self::CACHE_MAP_PREFIX . $locale);
        app('translator')->setLoaded([]);
    }

    public function forgetAll(): void
    {
        $this->forgetLanguages();
        foreach ($this->allLanguages() as $lang) {
            Cache::forget(self::CACHE_MAP_PREFIX . $lang->code);
        }
        app('translator')->setLoaded([]);
    }

    private function fallbackLanguages(): Collection
    {
        return collect([
            (new Language())->forceFill(['code' => 'ar', 'name' => 'العربية', 'direction' => 'rtl', 'is_active' => true, 'is_default' => true, 'sort_order' => 1]),
            (new Language())->forceFill(['code' => 'en', 'name' => 'English', 'direction' => 'ltr', 'is_active' => true, 'is_default' => false, 'sort_order' => 2]),
        ]);
    }
}
