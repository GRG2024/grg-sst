<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailTemplate extends Model
{
    protected $fillable = [
        'site_id',
        'type',
        'subject',
        'intro_text',
        'body_text',
        'footer_text',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Replace placeholder variables in a text string.
     */
    public static function render(string $text, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $text = str_replace("{{$key}}", (string) $value, $text);
        }

        return $text;
    }

    /**
     * Get a template for a site, or return default values.
     */
    public static function getForSite(int $siteId, string $type): self
    {
        $template = static::where('site_id', $siteId)->where('type', $type)->first();

        if ($template) {
            return $template;
        }

        // Return a non-persisted instance with defaults
        $defaults = static::defaults($type);

        $instance = new static();
        $instance->site_id = $siteId;
        $instance->type = $type;
        $instance->subject = $defaults['subject'];
        $instance->intro_text = $defaults['intro_text'];
        $instance->body_text = $defaults['body_text'];
        $instance->footer_text = $defaults['footer_text'];

        return $instance;
    }

    /**
     * Default template content per type.
     */
    public static function defaults(string $type): array
    {
        return match ($type) {
            'alert_notification' => [
                'subject' => '[{severity}] {alert_title} — {site_name}',
                'intro_text' => 'A new alert has been triggered for {site_name} ({site_domain}).',
                'body_text' => '{alert_message}',
                'footer_text' => 'This alert was sent by GRG SST. Check the dashboard for more details.',
            ],
            'setup_instructions' => [
                'subject' => 'GRG SST Setup Instructions — {site_name}',
                'intro_text' => 'Hi {recipient_name},

Here are the setup instructions for server-side tracking on {site_name} ({site_domain}).',
                'body_text' => 'Add the following tracking pixel to the <head> section of every page on your website. This script automatically tracks page views and sends data to GRG SST.

After installation, visit your website and browse a few pages. Then check the Events page in the GRG SST dashboard — events should appear within seconds.',
                'footer_text' => 'If you have any questions about the installation, please contact your account manager.',
            ],
            default => [
                'subject' => '',
                'intro_text' => '',
                'body_text' => '',
                'footer_text' => '',
            ],
        };
    }

    /**
     * Available placeholder variables per type.
     */
    public static function placeholders(string $type): array
    {
        return match ($type) {
            'alert_notification' => [
                '{site_name}' => 'Name of the site',
                '{site_domain}' => 'Domain of the site',
                '{alert_title}' => 'Title of the alert',
                '{alert_message}' => 'Full alert message',
                '{severity}' => 'Alert severity (WARNING / CRITICAL)',
                '{connector_name}' => 'Name of the affected connector',
            ],
            'setup_instructions' => [
                '{site_name}' => 'Name of the site',
                '{site_domain}' => 'Domain of the site',
                '{recipient_name}' => 'Name of the recipient',
                '{token}' => 'Site tracking token',
                '{pixel_url}' => 'URL of the tracking pixel JS',
                '{tracking_domain}' => 'Custom tracking domain (CNAME)',
            ],
            default => [],
        };
    }

    /**
     * Human-readable type labels.
     */
    public static function typeLabels(): array
    {
        return [
            'alert_notification' => 'Alert Notification',
            'setup_instructions' => 'Setup Instructions',
        ];
    }
}
