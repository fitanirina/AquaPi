<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_request_returns_generic_message_and_sends_link_for_known_account()
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@aquapi.test']);

        $this->from('/mot-de-passe-oublie')->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect('/mot-de-passe-oublie')->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->from('/mot-de-passe-oublie')->post(route('password.email'), ['email' => 'unknown@aquapi.test'])
            ->assertRedirect('/mot-de-passe-oublie')->assertSessionHas('status');
    }

    public function test_reset_requires_long_password_and_revokes_sanctum_tokens()
    {
        $user = User::factory()->create(['email' => 'reset-token@aquapi.test']);
        $user->createToken('old-device');
        $token = Password::createToken($user);

        $this->from('/mot-de-passe-reinitialiser/'.$token)->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertRedirect('/mot-de-passe-reinitialiser/'.$token)->assertSessionHasErrors('password');
        $this->assertSame(1, $user->tokens()->count());

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'New-Secure-Phrase-2026', 'password_confirmation' => 'New-Secure-Phrase-2026',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('New-Secure-Phrase-2026', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }
}
