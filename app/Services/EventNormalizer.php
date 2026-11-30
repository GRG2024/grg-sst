<?php

namespace App\Services;

use Illuminate\Http\Request;

class EventNormalizer
{
    private const PII_FIELDS = ['email', 'phone'];

    public function normalize(array $validated, Request $request): array
    {
        $userData = $validated['user_data'] ?? [];

        // Hash PII fields from user_data
        $hashedUserData = [];
        foreach ($userData as $key => $value) {
            if (in_array($key, self::PII_FIELDS) && $value !== null) {
                $hashedUserData[$key] = $this->hash($value);
            } else {
                $hashedUserData[$key] = $value;
            }
        }

        // Hash IP: use provided value or fall back to request IP
        $ip = $userData['ip'] ?? $request->ip();
        $ipHash = $ip ? $this->hash($ip) : null;

        // Hash User-Agent: use provided value or fall back to request header
        $ua = $userData['ua'] ?? $request->userAgent();
        $uaHash = $ua ? $this->hash($ua) : null;

        // Remove raw IP/UA from user_data — they're stored as hashes on the event
        unset($hashedUserData['ip'], $hashedUserData['ua']);

        // Build the normalized payload (no raw PII)
        $payload = [
            'properties' => $validated['properties'] ?? [],
            'user_data' => $hashedUserData,
            'attribution' => $validated['attribution'] ?? [],
        ];

        return [
            'event_name' => $validated['event_name'],
            'client_id' => $validated['client_id'],
            'source' => $validated['source'] ?? $this->detectSource($request),
            'payload' => $payload,
            'ip_hash' => $ipHash,
            'ua_hash' => $uaHash,
        ];
    }

    private function hash(string $value): string
    {
        $value = strtolower(trim($value));

        // A sender that keeps the raw value to itself sends the SHA-256 already.
        if (preg_match('/^[a-f0-9]{64}$/', $value) === 1) {
            return $value;
        }

        return hash('sha256', $value);
    }

    private function detectSource(Request $request): string
    {
        // GTM Server Container typically sends a specific header
        if ($request->hasHeader('X-GTM-Server-Preview')) {
            return 'gtm';
        }

        return 'pixel';
    }
}
