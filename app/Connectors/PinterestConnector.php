<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class PinterestConnector extends ConnectorBase
{
    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();
        $properties = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];

        $userDataPayload = [];
        if (isset($userData['email'])) {
            $userDataPayload['em'] = [$userData['email']];
        }
        if (isset($userData['phone'])) {
            $userDataPayload['ph'] = [$userData['phone']];
        }
        if (isset($userData['external_id'])) {
            $userDataPayload['external_id'] = [$userData['external_id']];
        }
        if (isset($userData['click_id'])) {
            $userDataPayload['click_id'] = $userData['click_id'];
        }

        $customData = [];
        if (isset($properties['value'])) {
            $customData['value'] = (string) $properties['value'];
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
                'item_name' => $item['item_name'] ?? '',
                'item_price' => (string) ($item['price'] ?? '0'),
                'quantity' => (int) ($item['quantity'] ?? 1),
            ], $items);
            $customData['content_ids'] = array_map(
                fn ($item) => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                $items
            );
            $customData['num_items'] = array_sum(array_column($items, 'quantity'));
        }

        $eventData = [
            'event_name' => $this->mapEventName($event->event_name),
            'action_source' => 'web',
            'event_time' => $event->received_at->timestamp,
            'event_id' => $event->uuid,
            'user_data' => $userDataPayload,
        ];

        if (!empty($customData)) {
            $eventData['custom_data'] = $customData;
        }
        if (isset($properties['page_url'])) {
            $eventData['event_source_url'] = $properties['page_url'];
        }

        $url = "https://api.pinterest.com/v5/ad_accounts/{$settings['ad_account_id']}/events";

        $response = $this->http()
            ->withToken($settings['access_token'])
            ->post($url, [
                'data' => [$eventData],
            ]);

        if ($response->successful()) {
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'ad_account_id' => ['required', 'string'],
            'access_token'  => ['required', 'string'],
        ];
    }

    private function mapEventName(string $name): string
    {
        return match ($name) {
            'page_view'        => 'page_visit',
            'purchase'         => 'checkout',
            'add_to_cart'      => 'add_to_cart',
            'begin_checkout'   => 'initiate_checkout',
            'view_item'        => 'view_content',
            'add_payment_info' => 'add_payment_info',
            'sign_up'          => 'signup',
            'search'           => 'search',
            'add_to_wishlist'  => 'add_to_wishlist',
            'generate_lead'    => 'lead',
            default            => 'custom',
        };
    }
}
