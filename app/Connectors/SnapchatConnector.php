<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class SnapchatConnector extends ConnectorBase
{
    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();
        $properties = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];

        $userDataPayload = [];
        if (isset($userData['email'])) {
            $userDataPayload['em'] = $userData['email'];
        }
        if (isset($userData['phone'])) {
            $userDataPayload['ph'] = $userData['phone'];
        }
        if (isset($userData['sc_click_id'])) {
            $userDataPayload['sc_click_id'] = $userData['sc_click_id'];
        }
        if (isset($userData['sc_cookie1'])) {
            $userDataPayload['sc_cookie1'] = $userData['sc_cookie1'];
        }
        if (isset($userData['external_id'])) {
            $userDataPayload['external_id'] = $userData['external_id'];
        }

        $customData = [];
        if (isset($properties['value'])) {
            $customData['value'] = (float) $properties['value'];
        }
        if (isset($properties['currency'])) {
            $customData['currency'] = strtoupper($properties['currency']);
        }
        if (isset($properties['transaction_id'])) {
            $customData['order_id'] = $properties['transaction_id'];
        }

        $items = $properties['items'] ?? [];
        if (!empty($items)) {
            $customData['contents'] = array_map(fn ($item) => [
                'id' => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'item_price' => (float) ($item['price'] ?? 0),
            ], $items);
            $customData['content_ids'] = array_map(
                fn ($item) => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                $items
            );
            $customData['content_type'] = $properties['content_type'] ?? 'product';
            $customData['num_items'] = array_sum(array_column($items, 'quantity'));
        }

        $eventData = [
            'event_name' => $this->mapEventName($event->event_name),
            'event_time' => $event->received_at->timestamp,
            'action_source' => 'WEB',
            'event_id' => $event->uuid,
            'user_data' => $userDataPayload,
        ];

        if (!empty($customData)) {
            $eventData['custom_data'] = $customData;
        }
        if (isset($properties['page_url'])) {
            $eventData['event_source_url'] = $properties['page_url'];
        }

        $url = "https://tr.snapchat.com/v3/{$settings['pixel_id']}/events";

        $response = $this->http()
            ->post($url, [
                'access_token' => $settings['access_token'],
                'data' => [$eventData],
            ]);

        if ($response->successful()) {
            $body = $response->json();
            if (($body['status'] ?? '') === 'VALID') {
                return DispatchResult::success($response->status(), $response->body());
            }
            return DispatchResult::failure($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'pixel_id'     => ['required', 'string'],
            'access_token' => ['required', 'string'],
        ];
    }

    private function mapEventName(string $name): string
    {
        return match ($name) {
            'page_view'        => 'PAGE_VIEW',
            'purchase'         => 'PURCHASE',
            'add_to_cart'      => 'ADD_CART',
            'begin_checkout'   => 'START_CHECKOUT',
            'view_item'        => 'VIEW_CONTENT',
            'add_payment_info' => 'ADD_BILLING',
            'sign_up'          => 'SIGN_UP',
            'search'           => 'SEARCH',
            'add_to_wishlist'  => 'ADD_TO_WISHLIST',
            'generate_lead'    => 'SAVE',
            'subscribe'        => 'SUBSCRIBE',
            default            => strtoupper($name),
        };
    }
}
