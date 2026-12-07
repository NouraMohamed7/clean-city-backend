<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test User',
            'email' => 'test.user@example.com',
            'password' => 'password123',
            'role' => 'user',
            'is_active' => true,
        ], $attributes));
    }

    public function test_a_banned_user_cannot_log_in(): void
    {
        $this->makeUser(['is_active' => false]);

        $this->postJson('/api/auth/login', [
            'email' => 'test.user@example.com',
            'password' => 'password123',
        ])->assertStatus(422);
    }

    public function test_a_token_issued_before_the_ban_stops_working(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $user->update(['is_active' => false]);

        // One request only: the auth guard keeps the user it resolved for the
        // lifetime of a test app instance, so a second request in the same test
        // would still see the pre-ban user.
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/auth/me')
            ->assertStatus(403);
    }
}
