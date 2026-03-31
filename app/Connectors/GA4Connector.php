<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class GA4Connector extends ConnectorBase
{
    private const ENDPOINT = 'https://www.google-analytics.com/mp/collect';

    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();

        $url = self::ENDPOINT . '?' . http_build_query([
            'measurement_id' => $settings['measurement_id'],
            'api_secret' => $settings['api_secret'],
        ]);

        $params = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];
        $attribution = $event->payload['attribution']['last_touch'] ?? [];

        // Strip Meta-specific fields that GA4 doesn't understand
        unset(
            $params['content_ids'],
            $params['content_type'],
            $params['content_name'],
            $params['contents'],
            $params['num_items']
        );

        // Pass campaign params from attribution
        if (!empty($attribution['utm_source'])) {
            $params['campaign_source'] = $attribution['utm_source'];
        }
        if (!empty($attribution['utm_medium'])) {
            $params['campaign_medium'] = $attribution['utm_medium'];
        }
        if (!empty($attribution['utm_campaign'])) {
            $params['campaign_name'] = $attribution['utm_campaign'];
        }

        $body = [
            'client_id' => $event->client_id,
            'events' => [
                [
                    'name' => $event->event_name,
                    'params' => $params,
                ],
            ],
        ];

        // Pass gclid for Google Ads attribution
        $gclid = $userData['gclid'] ?? $attribution['gclid'] ?? null;
        if ($gclid) {
            $body['user_properties'] = [
                'gclid' => ['value' => $gclid],
            ];
        }

        $response = $this->http()->post($url, $body);

        // GA4 MP returns 204 on success, but also 2xx for validation errors
        if ($response->successful()) {
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'measurement_id' => ['required', 'string'],
            'api_secret' => ['required', 'string'],
        ];
    }
}
