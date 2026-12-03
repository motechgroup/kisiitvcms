<?php

namespace App\Mail;

use App\Models\StreamAccessPass;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SodPassConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public StreamAccessPass $pass
    ) {
        $this->pass->loadMissing('liveStream');
    }

    public function envelope(): Envelope
    {
        $title = $this->pass->liveStream?->title ?? 'Kisii TV Live Stream';

        return new Envelope(
            subject: "Stream Pass Confirmed: {$title} — Kisii TV",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sod-pass-confirmation',
        );
    }
}
