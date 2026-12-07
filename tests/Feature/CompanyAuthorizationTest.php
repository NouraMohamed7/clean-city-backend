<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(string $email): string
    {
        return User::where('email', $email)->firstOrFail()->createToken('test')->plainTextToken;
    }

    public function test_a_company_cannot_change_the_status_of_another_companys_report(): void
    {
        $this->seed();

        // Report 2 is assigned to company 3.
        $report = Report::findOrFail(2);
        $this->assertSame(3, $report->assigned_company_id);

        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('company2@example.com'))
            ->patchJson('/api/company/reports/2/status', ['status' => 'resolved'])
            ->assertStatus(403);

        $this->assertSame('assigned', $report->fresh()->status);
    }

    public function test_the_assigned_company_can_change_the_status(): void
    {
        $this->seed();

        $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('company3@example.com'))
            ->patchJson('/api/company/reports/2/status', ['status' => 'resolved'])
            ->assertStatus(200);

        $this->assertSame('resolved', Report::findOrFail(2)->status);
    }
}
