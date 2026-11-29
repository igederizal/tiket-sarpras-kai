<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nipp' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['nipp']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('nipp'))
                ->withErrors(['nipp' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik."]);
        }

        $credentials['is_active'] = true;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('nipp'))
                ->withErrors(['nipp' => 'NIPP atau password salah, atau akun tidak aktif.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        if ($request->user()->must_change_password) {
            return redirect()->route('password.edit')->with('status', 'Ubah password default Anda terlebih dahulu.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
