<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $availableLocales = array_keys(config('app.available_locales', []));

        if (in_array($locale, $availableLocales, true)) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->back();
    }
}
