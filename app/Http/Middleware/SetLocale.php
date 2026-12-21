<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /** Selector languages, in their order: code => name in that language. */
    public const LANGUAGES = [
        'en' => 'English',
        'es' => 'Español',
    ];

    public static function supports(mixed $locale): bool
    {
        return is_string($locale) && array_key_exists($locale, self::LANGUAGES);
    }

    /**
     * Account preference first, then the one chosen before signing in, then the browser.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $candidates = [
            $request->user()?->locale,
            $request->hasSession() ? $request->session()->get('locale') : null,
            $request->getPreferredLanguage(array_keys(self::LANGUAGES)),
        ];

        foreach ($candidates as $locale) {
            if (self::supports($locale)) {
                App::setLocale($locale);
                break;
            }
        }

        return $next($request);
    }
}
