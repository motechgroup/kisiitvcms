<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ServerCapacityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ServerCapacityController extends Controller
{
    public function __construct(
        protected ServerCapacityService $capacityService
    ) {}

    /**
     * Display full-screen CMD Linux Cloud Terminal & dynamic 10K Capacity Console.
     */
    public function index(): View
    {
        $report = $this->capacityService->gatherReport();

        return view('admin.server-capacity.index', [
            'report' => $report,
            'telemetryUrl' => route('admin.server-capacity.telemetry'),
            'downloadUrl' => route('admin.server-capacity.report'),
            'logoutUrl' => null,
            'isAdminView' => true,
            'shareConsole' => [
                'url' => route('server-console.show'),
                'ip' => $report['host']['server_ip'],
                'pin' => $this->capacityService->ensureConsoleAccessPin(),
            ],
        ]);
    }

    /**
     * Live read-only JSON telemetry endpoint polled by terminal shell commands.
     */
    public function telemetry(): JsonResponse
    {
        return response()->json($this->capacityService->gatherReport());
    }

    /**
     * Rotate the 4-digit IT console share PIN cleanly.
     */
    public function rotatePin(): RedirectResponse
    {
        $newPin = $this->capacityService->rotateConsoleAccessPin();

        return redirect()->route('admin.server-capacity.index')
            ->with('pin_rotated', $newPin);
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
