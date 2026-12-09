<?php

namespace App\Http\Controllers;

use App\Services\TranslationManager;
use Illuminate\Http\Request;

/**
 * Switches active interface language for the current session and authenticated user.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, TranslationManager $translations)
    {
        $code = (string) $request->input('locale', '');
        $lang = $translations->findActive($code);
        abort_unless($lang !== null, 422, __('اللغة المطلوبة غير متاحة.'));

        $request->session()->put('locale', $lang->code);

        if ($user = $request->user()) {
            $user->forceFill(['locale' => $lang->code])->saveQuietly();
        }

        return back();
    }
}
