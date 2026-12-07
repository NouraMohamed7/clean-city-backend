<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_six_attempts(): void
    {
        $this->seed();

        $statuses = [];

        for ($attempt = 1; $attempt <= 7; $attempt++) {
            $statuses[] = $this->postJson('/api/auth/login', [
                'email' => 'admin@cleancity.com',
                'password' => 'wrong-password',
            ])->status();
        }

        $this->assertSame([422, 422, 422, 422, 422, 422], array_slice($statuses, 0, 6));
        $this->assertSame(429, $statuses[6]);
    }
}
