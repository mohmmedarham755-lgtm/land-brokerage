<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home', ['locale' => app()->getLocale()]);
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $key = 'login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => __('ui.auth_too_many_attempts', ['seconds' => $seconds]),
            ]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => __('ui.auth_email_required'),
            'email.email' => __('ui.auth_email_invalid'),
            'password.required' => __('ui.auth_password_required'),
        ]);

        if (! Auth::attempt($validated)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'email' => __('ui.auth_invalid_credentials'),
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        return redirect()->intended(route('home', ['locale' => app()->getLocale()]));
    }
}
