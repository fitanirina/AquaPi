<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePlatformAdministrator
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user || $user->role !== 'admin' || $user->exploitation_id !== null) {
            abort(403, 'Cette section est réservée à l’administrateur général de la plateforme.');
        }
        if ($user->status !== 'active') {
            abort(403, 'Ce compte est désactivé.');
        }
        return $next($request);
    }
}
