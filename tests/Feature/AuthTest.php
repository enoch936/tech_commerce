<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_registration_login_and_profile_work_with_sanctum(): void
    {
        $register = $this->postJson('/api/auth/register', [
            'name' => 'New Buyer',
            'email' => 'new-buyer@example.test',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $register->assertStatus(201)->assertJsonStructure(['token', 'user' => ['id', 'email']]);
        $this->assertNotEmpty($register->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'new-buyer@example.test']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'new-buyer@example.test',
            'password' => 'StrongPass123',
        ]);

        $login->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);

        $this->withToken($login->json('token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'new-buyer@example.test');
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->customer();
        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = $this->customer(['email' => 'known@example.test']);

        $this->assertInstanceOf(User::class, $user);
        $this->postJson('/api/auth/login', [
            'email' => 'known@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_api_login_does_not_issue_token_for_two_factor_protected_accounts(): void
    {
        $user = $this->admin();
        $user->forceFill([
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_legacy_password_hash_is_accepted_and_rehashed_on_web_login(): void
    {
        $user = $this->customer([
            'email' => 'legacy@example.test',
        ]);
        $legacyHash = Hash::driver('bcrypt')->make('LegacyPass123');
        DB::table('users')->where('id', $user->id)->update(['password' => $legacyHash]);
        $user->refresh();

        $this->assertStringStartsWith('$2y$', (string) $user->password);

        $this->post('/login', [
            'email' => 'legacy@example.test',
            'password' => 'LegacyPass123',
        ])->assertRedirect(route('orders.index'));

        $user->refresh();
        $this->assertStringStartsWith('$argon2id$', (string) $user->password);
        $this->assertTrue(Hash::check('LegacyPass123', (string) $user->password));
    }
}
