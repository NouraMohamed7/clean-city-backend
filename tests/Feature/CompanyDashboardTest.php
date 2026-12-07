<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a report through the domain service so auto-assignment runs and
     * creates the Assignment row, without going through the HTTP layer (the
     * auth guard keeps the first authenticated user for the whole test).
     */
    private function createReportAsSara(): Report
    {
        $sara = User::where('email', 'sara@example.com')->firstOrFail();

        return app(ReportService::class)->create([
            'title' => 'تسريب مياه',
            'description' => 'تسريب مياه في الشارع يحتاج تدخل سريع',
            'severity' => 'high',
            'city_id' => 1,
            'category_id' => 1,
            'latitude' => 30.0450,
            'longitude' => 31.2360,
            'address' => 'شارع تجريبي',
        ], $sara);
    }

    private function companyOne(): Company
    {
        return Company::where('user_id', User::where('email', 'company1@example.com')->value('id'))->firstOrFail();
    }

    public function test_company_stats_describe_the_logged_in_company(): void
    {
        $this->seed();
        $report = $this->createReportAsSara();

        $this->assertSame($this->companyOne()->id, $report->assigned_company_id);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('company1@example.com'))
            ->getJson('/api/company/stats');

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $response->json('data.total_assigned'));
    }

    public function test_company_route_contains_the_companys_active_reports(): void
    {
        $this->seed();
        $this->createReportAsSara();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->tokenFor('company1@example.com'))
            ->getJson('/api/company/route');

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, count($response->json('data.stops')));
    }

    private function tokenFor(string $email): string
    {
        return User::where('email', $email)->firstOrFail()->createToken('test')->plainTextToken;
    }
}
