<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportFilterRequest;
use App\Services\PermitAccess;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly PermitAccess $access,
    ) {}

    public function summary(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->summary($request->filters()),
        ]);
    }

    public function byEmployee(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json($this->reports->byEmployee($request->filters()));
    }

    public function byCategory(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->byCategory($request->filters()),
        ]);
    }

    public function byDepartment(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->byDepartment($request->filters()),
        ]);
    }

    public function byOwnership(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->byOwnership($request->filters()),
        ]);
    }

    public function byVehicle(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json($this->reports->byVehicle($request->filters()));
    }

    public function trend(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->trend($request->filters()),
        ]);
    }

    public function outstanding(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json($this->reports->outstanding($request->filters()));
    }

    public function approvalPerformance(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json([
            'data' => $this->reports->approvalPerformance($request->filters()),
        ]);
    }

    public function permits(ReportFilterRequest $request): JsonResponse
    {
        $this->authorizeReport($request);

        return response()->json($this->reports->permits($request->filters()));
    }

    public function exportPermits(ReportFilterRequest $request): StreamedResponse
    {
        $this->authorizeReport($request);

        return $this->reports->exportPermits($request->filters());
    }

    public function exportByEmployee(ReportFilterRequest $request): StreamedResponse
    {
        $this->authorizeReport($request);

        return $this->reports->exportByEmployee($request->filters());
    }

    public function exportOutstanding(ReportFilterRequest $request): StreamedResponse
    {
        $this->authorizeReport($request);

        return $this->reports->exportOutstanding($request->filters());
    }

    private function authorizeReport(Request $request): void
    {
        abort_unless($this->access->can($request->user(), 'report.view'), 403);
    }
}
