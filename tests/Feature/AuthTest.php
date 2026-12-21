<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function testRegistrationLoginAndProfileWorkWithSanctum(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'New Buyer',
            'email' => 'new-buyer@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $register->assertStatus(201)->assertJsonStructure(['token', 'user' => ['id', 'email']]);
        $this->assertNotEmpty($register->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'new-buyer@example.test']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'new-buyer@example.test',
            'password' => 'password123',
        ]);

        $login->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);

        $this->withToken($login->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new-buyer@example.test');
    }

    public function testProfileRequiresAuthentication(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function testLogoutRevokesTheCurrentToken(): void
    {
        $user = $this->customer();
        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function testInvalidCredentialsAreRejected(): void
    {
        $user = $this->customer(['email' => 'known@example.test']);

        $this->assertInstanceOf(User::class, $user);
        $this->postJson('/api/auth/login', [
            'email' => 'known@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }
}
