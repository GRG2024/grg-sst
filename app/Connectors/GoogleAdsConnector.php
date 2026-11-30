<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleAdsConnector extends ConnectorBase
{
    private const API_VERSION = 'v23';

    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();
        $customerId = str_replace('-', '', $settings['customer_id']);

        // Get gclid/gbraid/wbraid from event
        $userData = $event->payload['user_data'] ?? [];
        $attribution = $event->payload['attribution']['last_touch'] ?? [];
        $properties = $event->payload['properties'] ?? [];

        $gclid = $userData['gclid'] ?? $attribution['gclid'] ?? null;
        $gbraid = $userData['gbraid'] ?? $attribution['gbraid'] ?? null;
        $wbraid = $userData['wbraid'] ?? $attribution['wbraid'] ?? null;

        $conversionActionId = $this->conversionActionId($event->event_name, $settings);
        if (!$conversionActionId) {
            return DispatchResult::skipped("No conversion action set for {$event->event_name}.");
        }

        $userIdentifiers = array_values(array_filter([
            isset($userData['email']) ? ['hashedEmail' => $userData['email']] : null,
            isset($userData['phone']) ? ['hashedPhoneNumber' => $userData['phone']] : null,
        ]));

        // A click identifier or a hashed identifier is required
        if (!$gclid && !$gbraid && !$wbraid && !$userIdentifiers) {
            return DispatchResult::failure(0, json_encode([
                'error' => 'No gclid, gbraid, or wbraid found in event payload.',
            ]));
        }

        // Build conversion
        $conversion = [
            'conversionAction' => "customers/{$customerId}/conversionActions/{$conversionActionId}",
            'conversionDateTime' => $event->received_at->format('Y-m-d H:i:sP'),
            'conversionValue' => (float) ($properties['value'] ?? $properties['revenue'] ?? 0),
            'currencyCode' => strtoupper($properties['currency'] ?? 'EUR'),
        ];

        if ($gclid) {
            $conversion['gclid'] = $gclid;
        }
        if ($gbraid) {
            $conversion['gbraid'] = $gbraid;
        }
        if ($wbraid) {
            $conversion['wbraid'] = $wbraid;
        }

        // Order ID for deduplication
        $orderId = $properties['transaction_id'] ?? $properties['order_id'] ?? $event->external_id;
        if ($orderId) {
            $conversion['orderId'] = (string) $orderId;
        }

        // Enhanced conversions for leads: identifiers hashed by EventNormalizer
        if ($userIdentifiers) {
            $conversion['userIdentifiers'] = $userIdentifiers;
        }

        // Consent signal
        $conversion['consent'] = [
            'adUserData' => 'GRANTED',
        ];

        // Get access token via OAuth2 refresh
        $accessToken = $this->getAccessToken($settings);
        if (!$accessToken) {
            return DispatchResult::failure(0, json_encode([
                'error' => 'Failed to obtain OAuth2 access token.',
            ]));
        }

        $url = 'https://googleads.googleapis.com/' . self::API_VERSION
             . "/customers/{$customerId}:uploadClickConversions";

        $headers = [
            'developer-token' => $settings['developer_token'],
        ];

        if (!empty($settings['login_customer_id'])) {
            $headers['login-customer-id'] = str_replace('-', '', $settings['login_customer_id']);
        }

        $response = $this->http()
            ->withToken($accessToken)
            ->withHeaders($headers)
            ->post($url, [
                'conversions' => [$conversion],
                'partialFailure' => true,
            ]);

        if ($response->successful()) {
            // Check for partial failure errors in the response
            $body = $response->json();
            if (!empty($body['partialFailureError'])) {
                return DispatchResult::failure($response->status(), $response->body());
            }
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'customer_id'          => ['required', 'string'],
            'conversion_action_id' => ['required', 'string'],
            'qualified_conversion_action_id' => ['nullable', 'string'],
            'won_conversion_action_id' => ['nullable', 'string'],
            'developer_token'      => ['required', 'string'],
            'oauth_client_id'      => ['required', 'string'],
            'oauth_client_secret'  => ['required', 'string'],
            'oauth_refresh_token'  => ['required', 'string'],
            'login_customer_id'    => ['nullable', 'string'],
        ];
    }

    /**
     * A later stage of a lead only counts on a conversion action of its own:
     * on the default one it would count the same lead twice.
     */
    private function conversionActionId(string $eventName, array $settings): ?string
    {
        $id = match ($eventName) {
            'qualify_lead' => $settings['qualified_conversion_action_id'] ?? null,
            'close_convert_lead' => $settings['won_conversion_action_id'] ?? null,
            default => $settings['conversion_action_id'] ?? null,
        };

        return $id ?: null;
    }

    /**
     * Exchange refresh token for a short-lived access token.
     * Cached for 55 minutes (tokens last 60 min).
     */
    private function getAccessToken(array $settings): ?string
    {
        $cacheKey = 'gads_token_' . $this->connector->id;

        return Cache::remember($cacheKey, 55 * 60, function () use ($settings) {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type'    => 'refresh_token',
                'client_id'     => $settings['oauth_client_id'],
                'client_secret' => $settings['oauth_client_secret'],
                'refresh_token' => $settings['oauth_refresh_token'],
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }

            return null;
        });
    }
}
