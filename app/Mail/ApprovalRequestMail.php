<?php

namespace App\Mail;

use App\Models\ApprovalStep;
use App\Models\Permit;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApprovalRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Permit $permit,
        public readonly ApprovalStep $step,
        public readonly string $ctaUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Permintaan Approval Izin ' . $this->permit->permit_no,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.approval-request',
        );
    }
}
