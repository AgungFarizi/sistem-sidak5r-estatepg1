<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class RejectRememberSession
{
    /**
     * Tolak sesi otomatis dari cookie remember-me lama agar pengguna tetap wajib login ulang.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && Auth::viaRemember()) {
            $user->forceFill(['remember_token' => null])->save();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Cookie::queue(Cookie::forget(Auth::getRecallerName()));
        }

        return $next($request);
    }
}
