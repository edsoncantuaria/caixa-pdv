<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    /** Idiomas da landing pública. O app logado segue em português. */
    public const LOCALES = ['pt_BR', 'en'];

    public function __invoke(string $locale = 'pt_BR'): View
    {
        abort_unless(in_array($locale, self::LOCALES, true), 404);

        app()->setLocale($locale);

        return view('landing.index', ['locale' => $locale]);
    }
}
