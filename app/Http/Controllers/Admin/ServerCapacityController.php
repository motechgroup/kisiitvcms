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
            'telemetryUrl' => route('admin.node.telemetry'),
            'downloadUrl' => route('admin.node.report'),
            'logoutUrl' => null,
            'isAdminView' => true,
            'shareConsole' => [
                'url' => route('node.show'),
                'ip' => $report['host']['server_ip'],
                'password' => $this->capacityService->ensureConsolePassword(),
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
     * Rotate the /node SSH access password cleanly.
     */
    public function rotatePin(): RedirectResponse
    {
        $newPassword = $this->capacityService->rotateConsolePassword();

        return redirect()->route('admin.node.index')
            ->with('pin_rotated', $newPassword);
    }

    /**
     * Download a full plain-text server hardware, runtime & 10K capacity report.
     */
    public function downloadReport(): Response
    {
        $report = $this->capacityService->gatherReport();
        $filename = 'kisiitv-node-report-'.now()->format('Ymd-His').'.txt';

        return response($report['full_text_report'], 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
