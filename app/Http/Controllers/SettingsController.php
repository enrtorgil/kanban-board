<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Setting;
use App\Support\BrandPalette;
use App\Support\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $default = Setting::get('default_palette');

        return view('settings.edit', [
            'user' => $request->user(),
            'palette' => BrandPalette::current(),
            'palettes' => BrandPalette::PALETTES,
            'instance' => [
                'allow_registration' => Setting::enabled('allow_registration'),
                'allow_guests' => Setting::enabled('allow_guests'),
                'default_palette' => isset(BrandPalette::PALETTES[$default]) ? $default : BrandPalette::DEFAULT,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required_without:palette', Rule::in(array_keys(SetLocale::LANGUAGES))],
            'palette' => ['required_without:locale', Rule::in(array_keys(BrandPalette::PALETTES))],
        ]);

        $request->user()->update($validated);

        if (isset($validated['locale'])) {
            $request->session()->put('locale', $validated['locale']);
            app()->setLocale($validated['locale']);
        }

        return redirect()->route('settings.edit')->with('status', __('app.settings.saved'));
    }

    public function instance(Request $request): RedirectResponse
    {
        if (Demo::enabled()) {
            return redirect()->route('settings.edit')->with('error', __('app.demo.instance_locked'));
        }

        $validated = $request->validate([
            'default_palette' => ['required', Rule::in(array_keys(BrandPalette::PALETTES))],
        ]);

        Setting::set('allow_registration', $request->boolean('allow_registration') ? '1' : '0');
        Setting::set('allow_guests', $request->boolean('allow_guests') ? '1' : '0');
        Setting::set('default_palette', $validated['default_palette']);

        return redirect()->route('settings.edit')->with('status', __('app.settings.instance_saved'));
    }
}
