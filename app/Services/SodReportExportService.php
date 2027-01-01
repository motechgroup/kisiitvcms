<?php

namespace App\Services;

use App\Models\LiveStream;
use App\Models\StreamAccessPass;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SodReportExportService
{
    /**
     * Stream a UTF-8 Excel-ready CSV containing all SOD transactions plus exact revenue summary rows.
     */
    public function downloadCsv(LiveStream $liveStream): StreamedResponse
    {
        $filename = 'sod-finance-report-'.$liveStream->slug.'-'.now()->format('Ymd-His').'.csv';
        $passes = $liveStream->accessPasses()
            ->whereNotIn('gateway_code', [StreamAccessPass::GATEWAY_ADMIN_SHARE, 'payhero'])
            ->latest('id')
            ->get();
        $streamCurrency = strtoupper((string) ($liveStream->sod_currency ?: 'KES'));

        $paidPasses = $passes->where('status', 'paid');
        $pendingPasses = $passes->where('status', 'pending');
        $revokedPasses = $passes->where('status', 'revoked');

        $paidTotal = round((float) $paidPasses->sum(fn (StreamAccessPass $pass): float => (float) $pass->amount), 2);
        $pendingTotal = round((float) $pendingPasses->sum(fn (StreamAccessPass $pass): float => (float) $pass->amount), 2);
        $revokedTotal = round((float) $revokedPasses->sum(fn (StreamAccessPass $pass): float => (float) $pass->amount), 2);
        $grandTotal = round((float) $passes->sum(fn (StreamAccessPass $pass): float => (float) $pass->amount), 2);

        return response()->streamDownload(function () use (
            $passes,
            $streamCurrency,
            $paidPasses,
            $pendingPasses,
            $revokedPasses,
            $paidTotal,
            $pendingTotal,
            $revokedTotal,
            $grandTotal
        ): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // Write UTF-8 BOM so Microsoft Excel preserves encoding cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Order Reference',
                'Receipt / External Ref',
                'Subscriber Name',
                'Phone',
                'Email',
                'Gateway',
                'Currency',
                'Amount',
                'Status',
                'Device Bound',
                'Paid At (EAT)',
                'Last Watched At (EAT)',
                'Expires At (EAT)',
                'Created At (EAT)',
            ]);

            foreach ($passes as $pass) {
                fputcsv($handle, [
                    $pass->order_reference,
                    $pass->external_reference ?? '',
                    $pass->buyer_name ?? '',
                    $pass->buyer_phone ?? '',
                    $pass->buyer_email ?? '',
                    strtoupper((string) $pass->gateway_code),
                    strtoupper((string) ($pass->currency ?: $streamCurrency)),
                    number_format((float) $pass->amount, 2, '.', ''),
                    $pass->status,
                    $pass->device_fingerprint_hash ? 'Yes' : 'No',
                    $pass->paid_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->last_watched_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->expires_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                    $pass->created_at?->timezone('Africa/Nairobi')->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            // Blank separator + exact Excel summary rows aligned to the Amount column
            fputcsv($handle, []);

            $summaryRows = [
                ['TOTAL PAID REVENUE', $paidPasses->count().' paid pass(es)', $paidTotal, 'paid'],
                ['TOTAL PENDING', $pendingPasses->count().' pending pass(es)', $pendingTotal, 'pending'],
                ['TOTAL REVOKED', $revokedPasses->count().' revoked pass(es)', $revokedTotal, 'revoked'],
                ['GRAND TOTAL (ALL TRANSACTIONS)', $passes->count().' transaction(s)', $grandTotal, 'all'],
            ];

            foreach ($summaryRows as [$label, $countText, $sumAmount, $statusLabel]) {
                fputcsv($handle, [
                    $label,
                    '',
                    $countText,
                    '',
                    '',
                    '',
                    $streamCurrency,
                    number_format($sumAmount, 2, '.', ''),
                    $statusLabel,
                    '',
                    '',
                    '',
                    '',
                    '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
