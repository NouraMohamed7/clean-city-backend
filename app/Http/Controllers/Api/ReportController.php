<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Requests\Report\UpdateReportRequest;
use App\Models\Report;
use App\Services\ReportService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private ReportService $reportService) {}

    public function index(Request $request)
    {
        $relations = ['images', 'city', 'category', 'assignedCompany'];
        if ($request->user()) {
            $relations[] = 'user';
        }

        $query = Report::with($relations);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        if ($request->has('severity')) {
            $query->where('severity', $request->severity);
        }

        $perPage = min(max((int) $request->input('per_page', 10), 1), 50);
        $reports = $query->latest()->paginate($perPage);

        // Anyone can browse this list, so the tracking link and the owner id
        // stay out of it. The reporter still gets the token back when they
        // create the report.
        $reports->getCollection()->each->makeHidden(['tracking_token', 'user_id']);

        return $this->paginatedResponse($reports, 'Reports retrieved');
    }

    public function store(StoreReportRequest $request)
    {
        $report = $this->reportService->create(
    $request->validated(),
    $request->user(),
    $request->file('images')
);
        return $this->successResponse($report, 'Report submitted successfully', 201);
    }

    public function show(Request $request, Report $report)
    {
        $user = $request->user();
        $companyId = $user->company?->id;

        $canView = $user->id === $report->user_id
            || $user->role === 'admin'
            || ($companyId !== null && $companyId === $report->assigned_company_id);

        if (! $canView) {
            return $this->errorResponse('You are not allowed to view this report', 403);
        }

        $report->load(['images', 'city', 'category', 'user', 'assignedCompany', 'statusHistory.changer', 'upvotes']);
        return $this->successResponse($report, 'Report retrieved');
    }

    /**
     * The same report for visitors who are not signed in: the story of the
     * report without the reporter's details, so the site can show it publicly.
     */
    public function publicShow(Report $report)
    {
        $report->load(['images', 'city', 'category', 'assignedCompany']);

        return $this->successResponse([
            'id' => $report->id,
            'title' => $report->title,
            'description' => $report->description,
            'severity' => $report->severity,
            'status' => $report->status,
            'address' => $report->address,
            'latitude' => $report->latitude,
            'longitude' => $report->longitude,
            'upvotes_count' => $report->upvotes_count,
            'created_at' => $report->created_at,
            'city' => $report->city,
            'category' => $report->category,
            'assigned_company' => $report->assignedCompany,
            'images' => $report->images,
            'status_history' => $report->statusHistory()
                ->latest()
                ->get(['id', 'to_status', 'note', 'created_at']),
        ], 'Report retrieved');
    }

    public function updateStatus(UpdateReportRequest $request, Report $report)
    {
        $company = $request->user()->company;

        if (! $company || $report->assigned_company_id !== $company->id) {
            return $this->errorResponse('You can only update reports assigned to your company', 403);
        }

        $updated = $this->reportService->updateStatus(
            $report,
            $request->status,
            $request->note,
            $request->user()
        );

        if ($request->hasFile('after_image')) {
            $this->reportService->uploadAfterImage($report, $request->file('after_image'));
        }

        return $this->successResponse($updated, 'Status updated successfully');
    }

    public function myReports(Request $request)
    {
        $reports = $request->user()
            ->reports()
            ->with(['images', 'city', 'category'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate($request->per_page ?? 10);

        return $this->paginatedResponse($reports, 'My reports retrieved');
    }

    public function track(string $token)
    {
        $report = $this->reportService->trackByToken($token);

        if (!$report) {
            return $this->errorResponse('Report not found', 404);
        }

        // Whoever holds the token sees the report, not the accounts behind it.
        $report->makeHidden(['tracking_token', 'user_id']);
        $report->statusHistory->each(function ($entry) {
            $entry->makeHidden(['changed_by']);
            $entry->changer?->makeHidden(['email', 'phone', 'remember_token']);
        });

        return $this->successResponse($report, 'Report tracked successfully');
    }
}
