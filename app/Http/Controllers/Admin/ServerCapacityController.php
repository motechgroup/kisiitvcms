<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServerCapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServerCapacityController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Display Interactive Linux Cloud Server Terminal & 10K Concurrent Load Console.
     */
    public function index(): View
    {
        $report = $this->capacityService->gatherReport();

        return view('admin.server-capacity.index', compact('report'));
    }

    /**
     * Live read-only JSON telemetry endpoint polled by terminal shell commands.
     */
    public function telemetry(): JsonResponse
    {
        return response()->json($this->capacityService->gatherReport());
    }

    /**
     * Download a full plain-text server hardware, runtime & 10K capacity report.
     */
    public function downloadReport(): Response
    {
        $report = $this->capacityService->gatherReport();
        $filename = 'kisiitv-server-capacity-report-'.now()->format('Ymd-His').'.txt';

        return response($report['full_text_report'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
