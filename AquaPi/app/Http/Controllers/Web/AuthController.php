<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['status'] = 'active';
        try {
            $authenticated = Auth::attempt($credentials, $request->boolean('remember'));
        } catch (QueryException $exception) {
            Log::error('Login failed because the AquaPi database could not serve the user lookup.', [
                'exception' => get_class($exception),
            ]);

            throw ValidationException::withMessages([
                'email' => 'La base AquaPi est inaccessible ou son schéma n’est pas à jour. Vérifiez MySQL et les paramètres DB_* de .env, puis lancez php artisan migrate --force. Vos données ne sont pas supprimées par cette commande.',
            ]);
        }

        if (! $authenticated) {
            throw ValidationException::withMessages([
                'email' => 'Identifiants invalides ou compte désactivé.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->route($request->user()->role === 'admin' && $request->user()->exploitation_id === null ? 'platform.dashboard' : 'dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
