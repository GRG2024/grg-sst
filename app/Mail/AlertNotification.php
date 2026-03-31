<?php

namespace App\Mail;

use App\Models\Alert;
use App\Models\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlertNotification extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Alert $alert,
    ) {}

    private function variables(): array
    {
        return [
            'site_name' => $this->alert->site->name ?? 'Unknown Site',
            'site_domain' => $this->alert->site->domain ?? '',
            'alert_title' => $this->alert->title,
            'alert_message' => $this->alert->message,
            'severity' => strtoupper($this->alert->severity),
            'connector_name' => $this->alert->connector->name ?? 'N/A',
        ];
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::getForSite($this->alert->site_id, 'alert_notification');
        $subject = EmailTemplate::render($template->subject, $this->variables());

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $template = EmailTemplate::getForSite($this->alert->site_id, 'alert_notification');
        $vars = $this->variables();

        return new Content(
            view: 'emails.alert',
            with: [
                'alert' => $this->alert,
                'connector' => $this->alert->connector,
                'site' => $this->alert->site,
                'dashboardUrl' => url('/admin/alerts'),
                'introText' => EmailTemplate::render($template->intro_text, $vars),
                'bodyText' => EmailTemplate::render($template->body_text, $vars),
                'footerText' => EmailTemplate::render($template->footer_text ?? '', $vars),
            ],
        );
    }
}
