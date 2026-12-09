<?php

namespace App\Services;

use Illuminate\Translation\FileLoader;

/**
 * Loads JSON translations merged with dynamic database overrides and English fallback.
 */
class DbTranslationLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null): array
    {
        if ($group === '*' && $namespace === '*') {
            $manager = app(TranslationManager::class);
            $base = $manager->baseJsonMap($locale);
            $db = $manager->dbMap($locale);

            if (!in_array($locale, ['ar', 'en'], true)) {
                $enFallback = array_merge($manager->baseJsonMap('en'), $manager->dbMap('en'));
                return array_merge($enFallback, $base, $db);
            }

            return array_merge($base, $db);
        }

        return parent::load($locale, $group, $namespace);
    }
}
