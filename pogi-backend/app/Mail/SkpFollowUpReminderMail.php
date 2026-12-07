<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SkpFollowUpReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $doctorName,
        public readonly string $branchName,
        public readonly string $messageBody,
        public readonly string $targetLabel = 'Follow-Up SKP POGI'
    ) {}

    public function envelope(): Envelope
    {
        $branchSuffix = $this->branchName !== '' && $this->branchName !== '-'
            ? " ({$this->branchName})"
            : '';

        return new Envelope(
            subject: 'Pengingat Pemenuhan SKP POGI' . $branchSuffix,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.skp-followup-reminder',
        );
    }
}
