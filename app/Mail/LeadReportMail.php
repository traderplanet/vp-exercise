<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $reportType;
    public Carbon $startDate;
    public Carbon $endDate;
    public bool $isEmpty;
    public ?string $summaryFilePath;
    public ?string $detailFilePath;

    /**
     * Create a new message instance.
     */
    public function __construct(
        string $reportType,
        Carbon $startDate,
        Carbon $endDate,
        bool $isEmpty,
        ?string $summaryFilePath = null,
        ?string $detailFilePath = null
    ) {
        $this->reportType = $reportType;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->isEmpty = $isEmpty;
        $this->summaryFilePath = $summaryFilePath;
        $this->detailFilePath = $detailFilePath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->reportType} Lead Report - {$this->startDate->format('Y-m-d')} to {$this->endDate->format('Y-m-d')}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            text: 'emails.lead-report',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        // Only attach files if reports are not empty
        if (!$this->isEmpty) {
            if ($this->summaryFilePath && file_exists($this->summaryFilePath)) {
                $attachments[] = Attachment::fromPath($this->summaryFilePath)
                    ->as('lead_summary.csv');
            }

            if ($this->detailFilePath && file_exists($this->detailFilePath)) {
                $attachments[] = Attachment::fromPath($this->detailFilePath)
                    ->as('lead_detail.csv');
            }
        }

        return $attachments;
    }
}
