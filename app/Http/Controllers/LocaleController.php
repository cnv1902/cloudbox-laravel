<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    /**
     * Switch application locale.
     */
    public function switch(Request $request): RedirectResponse
    {
        $supported = ['en','vi'];
        $locale = $request->input('lang');
        
        if (!in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }
        
        // Set locale in session
        $request->session()->put('locale', $locale);
        
        // Set locale immediately for current request
        App::setLocale($locale);
        
        // Force save session to ensure it's persisted
        $request->session()->save();
        
        // Get the previous URL or default to dashboard
        $previousUrl = $request->header('referer') ?: route('cloody.dashboard');
        
        // Redirect to the previous URL to ensure middleware runs again
        return redirect($previousUrl)->with('locale_changed', true);
    }
}
