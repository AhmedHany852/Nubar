<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Services\TranslationManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;

/**
 * Resolves the active UI language and text direction for the current user or session.
 */
class SetLocale
{
    public function __construct(private readonly TranslationManager $translations) {}

    public function handle(Request $request, Closure $next)
    {
        $active = $this->translations->activeLanguages();
        $userLocale = $request->user()?->locale;
        $sessionLocale = $request->session()->get('locale');
        $defaultLocale = Setting::defaultLocale();

        $lang = ($userLocale ? $active->firstWhere('code', $userLocale) : null)
            ?? ($sessionLocale ? $active->firstWhere('code', $sessionLocale) : null)
            ?? $active->firstWhere('code', $defaultLocale)
            ?? $this->translations->defaultLanguage();

        $locale = $lang ? $lang->code : 'ar';
        App::setLocale($locale);

        if ($request->session()->get('locale') !== $locale) {
            $request->session()->put('locale', $locale);
        }

        View::share('currentLanguage', $lang);
        View::share('activeLanguages', $active);
        View::share('textDirection', $lang?->direction === 'ltr' ? 'ltr' : 'rtl');

        return $next($request);
    }
}
