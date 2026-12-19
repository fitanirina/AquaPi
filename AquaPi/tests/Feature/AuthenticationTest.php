<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_sign_in_and_sign_out()
    {
        $user = User::factory()->create([
            'email' => 'auth-test@aquapi.test',
            'password' => bcrypt('Secret-12345'),
            'status' => 'active',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Secret-12345',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_sign_in()
    {
        $user = User::factory()->create([
            'email' => 'disabled@aquapi.test',
            'password' => bcrypt('Secret-12345'),
            'status' => 'inactive',
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'Secret-12345',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
