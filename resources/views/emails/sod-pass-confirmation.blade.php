<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kisii TV Stream Pass Confirmed</title>
</head>
<body style="margin:0;padding:0;background-color:#0b162c;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#e2e8f0;">
    @php
        $stream = $pass->liveStream;
        $isScheduled = $stream && ($stream->isScheduledUpcoming() || $stream->hasUpcomingCountdown());
        $scheduledText = $stream?->scheduled_at
            ? $stream->scheduled_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A').' EAT'
            : null;
        $validUntilText = $pass->expires_at
            ? $pass->expires_at->timezone('Africa/Nairobi')->format('D, M j, Y · g:i A').' EAT'
            : null;
        $amountFormatted = ($pass->currency ?: 'KES').' '.number_format((float) $pass->amount, 2);
    @endphp

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0b162c;padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background-color:#111c36;border-radius:14px;overflow:hidden;border:1px solid #1e293b;">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#0a1c3d 0%,#1b52bc 100%);padding:24px 28px;border-bottom:4px solid #d9252a;">
                            <div style="font-size:11px;font-weight:800;letter-spacing:2px;text-transform:uppercase;color:#93c5fd;">
                                KISII TV · STREAMING ON DEMAND
                            </div>
                            <h1 style="margin:6px 0 0;font-size:22px;line-height:1.3;font-weight:900;color:#ffffff;">
                                Payment Confirmed! Your Stream Pass Is Ready
                            </h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                                Hello <strong style="color:#ffffff;">{{ $pass->buyer_name ?: 'Viewer' }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                                @if($isScheduled)
                                    Thank you for your payment! Your access pass for <strong style="color:#ffffff;">{{ $stream->title }}</strong> is confirmed and reserved on your device. Return to the stream link below on event day to watch live.
                                @else
                                    Thank you for your payment! Your access pass for <strong style="color:#ffffff;">{{ $stream->title }}</strong> is now active and unlocked on your device.
                                @endif
                            </p>

                            <!-- Pass Details Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0a1326;border:1px solid #1e293b;border-radius:10px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;font-size:13px;line-height:1.8;color:#cbd5e1;">
                                        <div><strong style="color:#94a3b8;">Stream:</strong> <span style="color:#ffffff;font-weight:700;">{{ $stream->title }}</span></div>
                                        <div><strong style="color:#94a3b8;">Pass Reference:</strong> <span style="color:#34d399;font-family:monospace;font-weight:700;">{{ $pass->order_reference }}</span></div>
                                        <div><strong style="color:#94a3b8;">Amount Paid:</strong> <span style="color:#ffffff;font-weight:700;">{{ $amountFormatted }}</span></div>
                                        @if($scheduledText)
                                            <div><strong style="color:#94a3b8;">Scheduled Start:</strong> <span style="color:#fcd34d;font-weight:700;">{{ $scheduledText }}</span></div>
                                        @endif
                                        @if($validUntilText)
                                            <div><strong style="color:#94a3b8;">Valid Through:</strong> <span style="color:#ffffff;">{{ $validUntilText }}</span></div>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 auto 20px;">
                                <tr>
                                    <td align="center" style="border-radius:999px;background-color:#d9252a;">
                                        <a href="{{ $stream->sodUrl() }}" target="_blank"
                                            style="display:inline-block;padding:13px 28px;font-size:13px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#ffffff;text-decoration:none;">
                                            {{ $isScheduled ? 'Open Stream Page →' : 'Watch Live Stream →' }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#94a3b8;">
                                Please open the stream link using the same browser/device you used to complete your payment. Keep your pass reference (<strong style="color:#cbd5e1;">{{ $pass->order_reference }}</strong>) handy if you need support.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding:16px 28px;background-color:#080f1e;border-top:1px solid #1e293b;text-align:center;font-size:11px;color:#64748b;">
                            Kisii TV Digital Broadcast · Need help? Reply to ticket@kisiitv.co.ke
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
