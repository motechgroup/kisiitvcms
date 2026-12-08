<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServerCapacityService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServerCapacityController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Display Cloud Server Specs, 15K Concurrent Streaming Capacity, and Terminal UI Diagnostics.
     */
    public function index(): View
    {
        $report = $this->capacityService->gatherReport();

        return view('admin.server-capacity.index', compact('report'));
    }

    /**
     * Download a full plain-text server hardware, runtime & 15K streaming capacity diagnostic report.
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
