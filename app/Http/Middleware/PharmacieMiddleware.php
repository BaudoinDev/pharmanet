<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PharmacieMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || $user->role !== 'pharmacie') return redirect()->route('login');
        if ($request->routeIs('pharmacie.en-attente')) return $next($request);
        if (!$user->pharmacie || $user->pharmacie->statut !== 'acceptee') {
            if (!$request->isMethod('GET') || $request->expectsJson()) abort(403, 'Votre pharmacie n’est pas active.');

            return redirect()->route('pharmacie.en-attente');
        }

        return $next($request);
    }
}
