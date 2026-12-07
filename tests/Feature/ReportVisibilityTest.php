<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(string $email): string
    {
        return User::where('email', $email)->firstOrFail()->createToken('test')->plainTextToken;
    }

    public function test_another_citizen_cannot_read_someone_elses_report(): void
    {
        $this->seed();

        // Report 1 belongs to ahmed@example.com.
        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('fatma@example.com'))
            ->getJson('/api/reports/1')
            ->assertStatus(403);
    }

    public function test_the_reporter_can_read_their_own_report(): void
    {
        $this->seed();

        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('ahmed@example.com'))
            ->getJson('/api/reports/1')
            ->assertStatus(200)
            ->assertJsonPath('data.id', 1);
    }

    public function test_the_assigned_company_can_read_the_report(): void
    {
        $this->seed();

        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('company1@example.com'))
            ->getJson('/api/reports/1')
            ->assertStatus(200);
    }

    public function test_an_admin_can_read_any_report(): void
    {
        $this->seed();

        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('admin@cleancity.com'))
            ->getJson('/api/reports/1')
            ->assertStatus(200);
    }
}
