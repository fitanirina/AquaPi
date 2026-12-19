<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.password-email');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);
        $status = Password::sendResetLink($request->only('email'));

        // Réponse identique que l'adresse soit connue ou non afin d'éviter l'énumération des comptes.
        if ($status === Password::RESET_LINK_SENT || $status === Password::RESET_THROTTLED) {
            return back()->with('status', 'Si cette adresse correspond à un compte, un lien de réinitialisation lui sera envoyé.');
        }

        // Les erreurs pour les comptes inconnus, désactivés ou non livrables restent génériques.
        return back()->with('status', 'Si cette adresse correspond à un compte, un lien de réinitialisation lui sera envoyé.');
    }

    public function resetForm(Request $request, $token)
    {
        return view('auth.password-reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::reset($data, function ($user, $password) {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
            $user->tokens()->delete();
            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Mot de passe modifié. Vous pouvez vous connecter.');
        }
        return back()->withErrors(['email' => 'Lien invalide ou expiré. Demandez une nouvelle réinitialisation.']);
    }
}
