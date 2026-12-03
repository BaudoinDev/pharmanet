<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->newQuery()->whereKey($request->user()->id)->where('status', 'actif')->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if ($request->expectsJson()) {
                abort(403, 'Ce compte est suspendu.');
            }

            return redirect()->route('login')->withErrors(['email' => 'Ce compte est suspendu.']);
        }

        return $next($request);
    }
}
