<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class MicrosoftAdsConnector extends ConnectorBase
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
        if (isset($userData['msclkid'])) {
            $userDataPayload['msclkid'] = $userData['msclkid'];
        }
        if (isset($userData['external_id'])) {
            $userDataPayload['externalId'] = $userData['external_id'];
        }

        $customData = [
            'eventCategory' => $properties['category'] ?? 'conversion',
            'eventLabel' => $event->event_name,
        ];

        if (isset($properties['value'])) {
            $customData['value'] = (float) $properties['value'];
        }
        if (isset($properties['currency'])) {
            $customData['currency'] = strtoupper($properties['currency']);
        }
        if (isset($properties['transaction_id'])) {
            $customData['transactionId'] = $properties['transaction_id'];
        }

        $items = $properties['items'] ?? [];
        if (!empty($items)) {
            $customData['items'] = array_map(fn ($item) => [
                'id' => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                'name' => $item['item_name'] ?? '',
                'quantity' => (int) ($item['quantity'] ?? 1),
                'price' => (float) ($item['price'] ?? 0),
            ], $items);
            $customData['pageType'] = $this->mapPageType($event->event_name);
            $customData['ecommTotalValue'] = (float) ($properties['value'] ?? 0);
        }

        $eventData = [
            'eventType' => 'custom',
            'eventName' => $event->event_name,
            'eventTime' => $event->received_at->timestamp,
            'eventId' => $event->uuid,
            'userData' => $userDataPayload,
            'customData' => $customData,
        ];

        if (isset($properties['page_url'])) {
            $eventData['eventSourceUrl'] = $properties['page_url'];
        }

        $url = "https://capi.uet.microsoft.com/v1/{$settings['tag_id']}/events";

        $response = $this->http()
            ->withToken($settings['api_token'])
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
            'tag_id'    => ['required', 'string'],
            'api_token' => ['required', 'string'],
        ];
    }

    private function mapPageType(string $name): string
    {
        return match ($name) {
            'purchase'       => 'purchase',
            'add_to_cart'    => 'cart',
            'view_item'      => 'product',
            'search'         => 'searchresults',
            'page_view'      => 'other',
            'begin_checkout' => 'cart',
            default          => 'other',
        };
    }
}
