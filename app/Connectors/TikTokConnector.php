<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class TikTokConnector extends ConnectorBase
{
    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();
        $properties = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];

        $user = [];
        if (isset($userData['email'])) {
            $user['em'] = [$userData['email']];
        }
        if (isset($userData['phone'])) {
            $user['ph'] = [$userData['phone']];
        }
        if (isset($userData['ttclid'])) {
            $user['ttclid'] = $userData['ttclid'];
        }
        if (isset($userData['ttp'])) {
            $user['ttp'] = $userData['ttp'];
        }
        if (isset($userData['external_id'])) {
            $user['external_id'] = $userData['external_id'];
        }

        $eventData = [
            'event' => $this->mapEventName($event->event_name),
            'event_time' => $event->received_at->timestamp,
            'event_id' => $event->uuid,
            'user' => $user,
            'page' => [],
            'properties' => [],
        ];

        if (isset($properties['page_url'])) {
            $eventData['page']['url'] = $properties['page_url'];
        }
        if (isset($properties['referrer'])) {
            $eventData['page']['referrer'] = $properties['referrer'];
        }

        $props = [];
        if (isset($properties['value'])) {
            $props['value'] = (float) $properties['value'];
        }
        if (isset($properties['currency'])) {
            $props['currency'] = strtoupper($properties['currency']);
        }
        if (isset($properties['content_type'])) {
            $props['content_type'] = $properties['content_type'];
        }
        if (isset($properties['transaction_id'])) {
            $props['order_id'] = $properties['transaction_id'];
        }

        $items = $properties['items'] ?? [];
        if (!empty($items)) {
            $props['contents'] = array_map(fn ($item) => [
                'content_id' => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                'content_name' => $item['item_name'] ?? '',
                'quantity' => (int) ($item['quantity'] ?? 1),
                'price' => (float) ($item['price'] ?? 0),
            ], $items);
            $props['content_type'] = $props['content_type'] ?? 'product';
            $props['num_items'] = array_sum(array_column($items, 'quantity'));
        }

        $eventData['properties'] = $props;

        $response = $this->http()
            ->withHeaders([
                'Access-Token' => $settings['access_token'],
            ])
            ->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', [
                'event_source' => 'web',
                'event_source_id' => $settings['pixel_code'],
                'data' => [$eventData],
            ]);

        if ($response->successful()) {
            $body = $response->json();
            if (($body['code'] ?? 0) !== 0) {
                return DispatchResult::failure($response->status(), $response->body());
            }
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'pixel_code'   => ['required', 'string'],
            'access_token' => ['required', 'string'],
        ];
    }

    private function mapEventName(string $name): string
    {
        return match ($name) {
            'page_view'        => 'PageView',
            'purchase'         => 'CompletePayment',
            'add_to_cart'      => 'AddToCart',
            'begin_checkout'   => 'InitiateCheckout',
            'view_item'        => 'ViewContent',
            'add_payment_info' => 'AddBilling',
            'sign_up'          => 'CompleteRegistration',
            'search'           => 'Search',
            'add_to_wishlist'  => 'AddToWishlist',
            'generate_lead'    => 'SubmitForm',
            'subscribe'        => 'Subscribe',
            default            => $name,
        };
    }
}
