<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class MetaConnector extends ConnectorBase
{
    private const API_VERSION = 'v21.0';

    private const LEAD_STAGES = ['qualify_lead', 'close_convert_lead'];

    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();

        $url = "https://graph.facebook.com/" . self::API_VERSION . "/{$settings['pixel_id']}/events";

        $response = $this->http()->withToken($settings['access_token'])->post($url, [
            'data' => [
                $this->mapEvent($event),
            ],
        ]);

        if ($response->successful()) {
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'pixel_id' => ['required', 'string'],
            'access_token' => ['required', 'string'],
        ];
    }

    private function mapEvent(Event $event): array
    {
        $properties = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];
        $isLeadStage = in_array($event->event_name, self::LEAD_STAGES, true);

        $mapped = [
            'event_name' => $this->mapEventName($event->event_name),
            'event_time' => $event->received_at->timestamp,
            'action_source' => $isLeadStage ? 'system_generated' : 'website',
            'user_data' => $this->mapUserData($userData, $event),
        ];

        if ($event->external_id) {
            $mapped['event_id'] = $event->external_id;
        }

        if (isset($properties['page_url'])) {
            $mapped['event_source_url'] = $properties['page_url'];
        }

        $customData = $this->mapCustomData($properties);
        if ($isLeadStage) {
            $customData['event_source'] = 'crm';
            $customData['lead_event_source'] = $properties['lead_event_source'] ?? 'GRG SST';
        }
        if (!empty($customData)) {
            $mapped['custom_data'] = $customData;
        }

        return $mapped;
    }

    private function mapEventName(string $name): string
    {
        // Map common event names to Meta's standard events
        return match ($name) {
            'page_view' => 'PageView',
            'purchase' => 'Purchase',
            'add_to_cart' => 'AddToCart',
            'begin_checkout' => 'InitiateCheckout',
            'view_item' => 'ViewContent',
            'add_payment_info' => 'AddPaymentInfo',
            'sign_up' => 'CompleteRegistration',
            'search' => 'Search',
            'add_to_wishlist' => 'AddToWishlist',
            'generate_lead' => 'Lead',
            'qualify_lead' => 'QualifiedLead',
            'close_convert_lead' => 'ConvertedLead',
            default => $name,
        };
    }

    private function mapUserData(array $userData, Event $event): array
    {
        $mapped = [];

        // Already hashed by EventNormalizer
        if (isset($userData['email'])) {
            $mapped['em'] = [$userData['email']];
        }
        if (isset($userData['phone'])) {
            $mapped['ph'] = [$userData['phone']];
        }

        // IP and UA are sent unhashed to Meta (they expect raw values)
        // But we only have hashes — Meta also accepts hashed values for em/ph
        // For IP/UA, we pass them if available in the original request context
        // Since we only store hashes, we skip client_ip_address and client_user_agent

        // Facebook click ID and browser ID (passed through from client)
        if (isset($userData['fbc'])) {
            $mapped['fbc'] = $userData['fbc'];
        }
        if (isset($userData['fbp'])) {
            $mapped['fbp'] = $userData['fbp'];
        }

        return $mapped;
    }

    private function mapCustomData(array $properties): array
    {
        $custom = [];
        $items = $properties['items'] ?? [];

        if (isset($properties['value'])) {
            $custom['value'] = $properties['value'];
        }
        if (isset($properties['currency'])) {
            $custom['currency'] = $properties['currency'];
        }
        if (isset($properties['content_name'])) {
            $custom['content_name'] = $properties['content_name'];
        }
        if (isset($properties['content_type'])) {
            $custom['content_type'] = $properties['content_type'];
        }

        // contents array (Meta CAPI format)
        if (isset($properties['contents']) && is_array($properties['contents'])) {
            $custom['contents'] = $properties['contents'];
        } elseif (!empty($items)) {
            $custom['contents'] = array_map(fn ($item) => [
                'id' => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 1),
                'item_price' => (float) ($item['price'] ?? 0),
            ], $items);
        }

        // content_ids
        if (isset($properties['content_ids']) && is_array($properties['content_ids'])) {
            $custom['content_ids'] = $properties['content_ids'];
        } elseif (!empty($items)) {
            $custom['content_ids'] = array_map(
                fn ($item) => (string) ($item['item_id'] ?? $item['sku'] ?? ''),
                $items
            );
        }

        // num_items
        if (isset($properties['num_items'])) {
            $custom['num_items'] = $properties['num_items'];
        } elseif (!empty($items)) {
            $custom['num_items'] = array_sum(array_column($items, 'quantity'));
        }

        // order_id for deduplication
        if (isset($properties['transaction_id'])) {
            $custom['order_id'] = $properties['transaction_id'];
        }

        return $custom;
    }
}
