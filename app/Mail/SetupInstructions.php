<?php

namespace App\Mail;

use App\Models\EmailTemplate;
use App\Models\Site;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SetupInstructions extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Site $site,
        public readonly string $recipientName,
        public readonly bool $includeWooCommerce = false,
    ) {}

    private function variables(): array
    {
        $trackingUrl = $this->site->trackingUrl();

        return [
            'site_name' => $this->site->name,
            'site_domain' => $this->site->domain,
            'recipient_name' => $this->recipientName,
            'token' => $this->site->token,
            'pixel_url' => $trackingUrl . '/js/grg-sst.js',
            'tracking_domain' => $this->site->tracking_domain ?? '',
        ];
    }

    public function envelope(): Envelope
    {
        $template = EmailTemplate::getForSite($this->site->id, 'setup_instructions');
        $subject = EmailTemplate::render($template->subject, $this->variables());

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $template = EmailTemplate::getForSite($this->site->id, 'setup_instructions');
        $vars = $this->variables();
        $trackingUrl = $this->site->trackingUrl();

        return new Content(
            view: 'emails.setup-instructions',
            with: [
                'site' => $this->site,
                'recipientName' => $this->recipientName,
                'includeWooCommerce' => $this->includeWooCommerce,
                'pixelUrl' => $trackingUrl . '/js/grg-sst.js',
                'wooCommerceUrl' => $trackingUrl . '/js/grg-sst-woocommerce.js',
                'docsUrl' => $trackingUrl . '/docs/wordpress-integration.html',
                'wooCommerceDocsUrl' => $trackingUrl . '/docs/woocommerce-integration.html',
                'introText' => EmailTemplate::render($template->intro_text, $vars),
                'bodyText' => EmailTemplate::render($template->body_text, $vars),
                'footerText' => EmailTemplate::render($template->footer_text ?? '', $vars),
            ],
        );
    }
}
