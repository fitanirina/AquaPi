<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RedirectIfAuthenticated
{
    /**
     * Keep the login/setup screen reachable when a stale browser session points
     * at a user that cannot be loaded (for example before the initial migrations).
     * Authentication itself still requires a healthy, migrated database.
     *
     * @param  string|null  ...$guards
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guardName) {
            $guard = Auth::guard($guardName);

            try {
                if ($guard->check()) {
                    return redirect(RouteServiceProvider::HOME);
                }
            } catch (QueryException $exception) {
                Log::warning('Could not restore an authenticated session; database schema may need migrations.', [
                    'guard' => $guardName ?: config('auth.defaults.guard'),
                    'exception' => get_class($exception),
                ]);

                // A stale session identity must not prevent the login page from
                // rendering so the operator can reach setup and correct .env/DB.
                $request->session()->forget($guard->getName());
                if (method_exists($guard, 'forgetUser')) {
                    $guard->forgetUser();
                }
                $request->session()->flash('database_setup_required', true);
            }
        }

        return $next($request);
    }
}
