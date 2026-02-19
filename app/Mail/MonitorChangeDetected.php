<?php

namespace App\Mail;

use App\Models\Monitor;
use App\Models\MonitorLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonitorChangeDetected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Monitor    $monitor,
        public MonitorLog $log
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🔔 Change Detected: {$this->monitor->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.monitor.change-detected',
            with: [
                'monitor' => $this->monitor,
                'log'     => $this->log,
                'url'     => route('monitors.show', $this->monitor),
            ],
        );
    }
}
