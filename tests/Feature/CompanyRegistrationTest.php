<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_company_can_register_on_the_equator(): void
    {
        $this->seed();

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Equator Cleaning',
            'email' => 'equator@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'company',
            'company' => [
                'name' => 'Equator Cleaning Co',
                'city_id' => 1,
                'latitude' => 0,
                'longitude' => 0,
            ],
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', ['email' => 'equator@example.com', 'role' => 'company']);
        $this->assertDatabaseHas('companies', ['email' => 'equator@example.com', 'name' => 'Equator Cleaning Co']);
    }

    public function test_a_failed_company_registration_leaves_no_user_behind(): void
    {
        $this->seed();

        $this->postJson('/api/auth/register', [
            'name' => 'Broken Co',
            'email' => 'broken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'company',
            'company' => [
                'city_id' => 1,
                'latitude' => 30.0,
                'longitude' => 31.2,
            ],
        ])->assertStatus(422);

        $this->assertDatabaseMissing('users', ['email' => 'broken@example.com']);
        $this->assertDatabaseMissing('companies', ['email' => 'broken@example.com']);
    }
}
