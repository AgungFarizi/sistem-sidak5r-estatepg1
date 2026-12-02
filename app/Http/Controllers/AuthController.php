<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $c = $r->validate(['username' => 'required|string', 'password' => 'required|string']);

        if (Auth::attempt(['username' => $c['username'], 'password' => $c['password'], 'is_active' => true], false)) {
            $r->session()->regenerate();
            if ($r->hasCookie(Auth::getRecallerName())) {
                Cookie::queue(Cookie::forget(Auth::getRecallerName()));
            }

            $user = $r->user();
            if ($user && $user->remember_token !== null) {
                $user->forceFill(['remember_token' => null])->save();
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['username' => 'Username atau password salah, atau akun tidak aktif.'])->onlyInput('username');
    }

    public function logout(Request $r): RedirectResponse
    {
        $tujuan = $r->input('tujuan');

        if ($user = $r->user()) {
            $user->forceFill(['remember_token' => null])->save();
        }

        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        if ($r->hasCookie(Auth::getRecallerName())) {
            Cookie::queue(Cookie::forget(Auth::getRecallerName()));
        }

        if ($tujuan === 'portal_utama') {
            $portalUtama = config('sidak.portal_url');

            if (is_string($portalUtama) && $portalUtama !== '' && $portalUtama !== '#') {
                return redirect()->away($portalUtama);
            }

            return redirect()->route('portal.system');
        }

        if ($tujuan === 'portal_sistem') {
            $portalSistem = config('sidak.portal_sistem_url');

            if (is_string($portalSistem) && $portalSistem !== '' && $portalSistem !== '#') {
                return redirect()->away($portalSistem);
            }

            return redirect()->route('portal.system');
        }

        return redirect()->route('login');
    }
}
