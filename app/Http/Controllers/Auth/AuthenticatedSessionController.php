<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public const REMEMBERED_USERNAME_COOKIE = 'dcte_remembered_username';

    /**
     * Display the login view.
     */
    public function create(Request $request): View
    {
        return view('auth.login', [
            'rememberedUsername' => $request->cookie(self::REMEMBERED_USERNAME_COOKIE),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        if ($request->boolean('remember')) {
            Cookie::queue(
                self::REMEMBERED_USERNAME_COOKIE,
                (string) ($request->user()?->username ?? trim((string) $request->input('username'))),
                60 * 24 * 30
            );
        } else {
            Cookie::queue(Cookie::forget(self::REMEMBERED_USERNAME_COOKIE));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
