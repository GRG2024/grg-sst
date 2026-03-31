<?php

namespace App\Connectors;

use App\DTOs\DispatchResult;
use App\Models\Event;

class LinkedInConnector extends ConnectorBase
{
    public function send(Event $event): DispatchResult
    {
        $settings = $this->settings();
        $properties = $event->payload['properties'] ?? [];
        $userData = $event->payload['user_data'] ?? [];

        $userIds = [];
        if (isset($userData['email'])) {
            $userIds[] = [
                'idType' => 'SHA256_EMAIL',
                'idValue' => $userData['email'],
            ];
        }
        if (isset($userData['li_fat_id'])) {
            $userIds[] = [
                'idType' => 'LINKEDIN_FIRST_PARTY_ADS_TRACKING_UUID',
                'idValue' => $userData['li_fat_id'],
            ];
        }

        if (empty($userIds)) {
            return DispatchResult::failure(0, json_encode([
                'error' => 'No user identifier (email or li_fat_id) found in event payload.',
            ]));
        }

        $payload = [
            'conversion' => "urn:lla:llaPartnerConversion:{$settings['conversion_rule_id']}",
            'conversionHappenedAt' => $event->received_at->timestamp * 1000,
            'eventId' => $event->uuid,
            'user' => [
                'userIds' => $userIds,
            ],
        ];

        if (isset($properties['value']) || isset($properties['currency'])) {
            $payload['conversionValue'] = [
                'currencyCode' => strtoupper($properties['currency'] ?? 'EUR'),
                'amount' => (string) ($properties['value'] ?? '0'),
            ];
        }

        $userInfo = [];
        if (isset($userData['first_name'])) {
            $userInfo['firstName'] = $userData['first_name'];
        }
        if (isset($userData['last_name'])) {
            $userInfo['lastName'] = $userData['last_name'];
        }
        if (!empty($userInfo)) {
            $payload['user']['userInfo'] = $userInfo;
        }

        $response = $this->http()
            ->withToken($settings['access_token'])
            ->withHeaders([
                'LinkedIn-Version' => '202603',
                'X-Restli-Protocol-Version' => '2.0.0',
            ])
            ->post('https://api.linkedin.com/rest/conversionEvents', $payload);

        if ($response->successful()) {
            return DispatchResult::success($response->status(), $response->body());
        }

        return DispatchResult::failure($response->status(), $response->body());
    }

    public static function settingsRules(): array
    {
        return [
            'conversion_rule_id' => ['required', 'string'],
            'access_token'       => ['required', 'string'],
        ];
    }
}
