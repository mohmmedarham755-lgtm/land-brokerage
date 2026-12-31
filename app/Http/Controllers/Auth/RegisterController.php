<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home', ['locale' => app()->getLocale()]);
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => __('ui.auth_name_required'),
            'email.required' => __('ui.auth_email_required'),
            'email.email' => __('ui.auth_email_invalid'),
            'email.unique' => __('ui.auth_email_taken'),
            'password.required' => __('ui.auth_password_required'),
            'password.min' => __('ui.auth_password_min', ['min' => 8]),
            'password.confirmed' => __('ui.auth_password_confirm'),
        ]);

        // Always assign the customer role on the server. Never trust submitted role/role_id.
        $customerRole = Role::query()->where('slug', 'customer')->firstOrFail();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
            'role_id' => $customerRole->id,
        ]);

        Auth::login($user);

        $request->session()->regenerate();

        app(EmailNotificationService::class)->sendRegistrationConfirmation($user);

        return redirect()->route('home', ['locale' => app()->getLocale()]);
    }
}
