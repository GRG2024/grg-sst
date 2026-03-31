<?php

namespace Database\Seeders;

use App\Connectors\GA4Connector;
use App\Connectors\MetaConnector;
use App\Connectors\TikTokConnector;
use App\Models\Alert;
use App\Models\Connector;
use App\Models\Event;
use App\Models\EventDispatch;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // --- Demo user ---
        $demo = User::firstOrCreate(
            ['email' => 'demo@gorocketgo.nl'],
            [
                'name' => 'Demo Account',
                'password' => 'demo1234',
                'role' => 'super_admin',
            ],
        );

        // --- Demo site ---
        $site = Site::firstOrCreate(
            ['domain' => 'demo-webshop.nl'],
            [
                'name' => 'Demo Webshop',
                'tracking_domain' => 't.demo-webshop.nl',
                'is_active' => true,
            ],
        );

        $site->users()->syncWithoutDetaching([$demo->id]);

        // --- Connectors ---
        $ga4 = Connector::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'ga4-demo'],
            [
                'name' => 'GA4 (Demo)',
                'driver' => GA4Connector::class,
                'connector_settings' => ['measurement_id' => 'G-DEMO123', 'api_secret' => 'demo-secret'],
                'is_active' => true,
            ],
        );

        $meta = Connector::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'meta-demo'],
            [
                'name' => 'Meta CAPI (Demo)',
                'driver' => MetaConnector::class,
                'connector_settings' => ['pixel_id' => '123456789', 'access_token' => 'demo-token'],
                'is_active' => true,
            ],
        );

        $tiktok = Connector::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'tiktok-demo'],
            [
                'name' => 'TikTok (Demo)',
                'driver' => TikTokConnector::class,
                'connector_settings' => ['pixel_code' => 'DEMO_PIXEL', 'access_token' => 'demo-tt-token'],
                'is_active' => true,
            ],
        );

        $connectors = [$ga4, $meta, $tiktok];

        // --- Generate 30 days of events ---
        $eventTypes = [
            'page_view' => 60,   // 60% page views
            'purchase' => 8,     // 8% purchases
            'add_to_cart' => 12, // 12% add to cart
            'begin_checkout' => 6,
            'view_item' => 10,
            'generate_lead' => 4,
        ];

        $sources = ['google', 'facebook', 'tiktok', 'direct', 'instagram', 'email', 'bing', 'linkedin'];
        $mediums = ['cpc', 'organic', 'social', 'referral', 'email', 'display'];
        $campaigns = ['spring_sale', 'retargeting', 'brand_awareness', 'black_friday', 'newsletter_march', null];

        $pages = [
            '/' => 25,
            '/products' => 15,
            '/products/led-strip-5m' => 12,
            '/products/led-neon-flex' => 10,
            '/products/dimmer-controller' => 8,
            '/products/rgb-strip-10m' => 7,
            '/cart' => 8,
            '/checkout' => 5,
            '/about' => 4,
            '/contact' => 3,
            '/blog/led-verlichting-tips' => 3,
        ];

        $pagePool = [];
        foreach ($pages as $page => $weight) {
            for ($i = 0; $i < $weight; $i++) {
                $pagePool[] = $page;
            }
        }

        $typePool = [];
        foreach ($eventTypes as $type => $weight) {
            for ($i = 0; $i < $weight; $i++) {
                $typePool[] = $type;
            }
        }

        $this->command->info('Seeding 30 days of demo events...');

        $totalEvents = 0;

        for ($day = 29; $day >= 0; $day--) {
            // More traffic on recent days, weekday pattern
            $date = now()->subDays($day);
            $isWeekend = $date->isWeekend();
            $baseCount = $isWeekend ? rand(30, 60) : rand(50, 120);

            // Recent days get more traffic (growth trend)
            $growthMultiplier = 1 + (30 - $day) * 0.015;
            $dayCount = (int) ($baseCount * $growthMultiplier);

            for ($e = 0; $e < $dayCount; $e++) {
                $eventName = $typePool[array_rand($typePool)];
                $page = $pagePool[array_rand($pagePool)];
                $hasAttribution = rand(1, 100) <= 65; // 65% has attribution
                $clientId = 'grg.' . rand(100000, 999999) . '.' . ($date->timestamp - rand(0, 86400 * 30));
                $hour = $this->weightedHour();
                $receivedAt = $date->copy()->setTime($hour, rand(0, 59), rand(0, 59));

                $attribution = [];
                if ($hasAttribution) {
                    $source = $sources[array_rand($sources)];
                    $medium = $mediums[array_rand($mediums)];
                    $campaign = $campaigns[array_rand($campaigns)];
                    $touch = [
                        'utm_source' => $source,
                        'utm_medium' => $medium,
                        'landing_page' => $page,
                        'timestamp' => $receivedAt->timestamp,
                    ];
                    if ($campaign) {
                        $touch['utm_campaign'] = $campaign;
                    }
                    // Add click IDs based on source
                    if ($source === 'google' && rand(1, 10) <= 7) {
                        $touch['gclid'] = 'EAIa' . Str::random(30);
                    }
                    if ($source === 'facebook' && rand(1, 10) <= 6) {
                        $touch['fbclid'] = 'IwAR' . Str::random(30);
                    }
                    if ($source === 'tiktok' && rand(1, 10) <= 5) {
                        $touch['ttclid'] = Str::random(30);
                    }
                    $attribution = ['first_touch' => $touch, 'last_touch' => $touch];
                }

                $properties = [
                    'page_url' => 'https://demo-webshop.nl' . $page,
                    'page_title' => 'Demo Webshop — ' . ucfirst(ltrim($page, '/')),
                    'page_referrer' => $hasAttribution ? 'https://www.google.com/' : null,
                ];

                // Add value for purchase events
                if ($eventName === 'purchase') {
                    $properties['value'] = round(rand(1999, 24999) / 100, 2);
                    $properties['currency'] = 'EUR';
                    $properties['transaction_id'] = 'ORD-' . strtoupper(Str::random(8));
                } elseif ($eventName === 'add_to_cart') {
                    $properties['value'] = round(rand(999, 14999) / 100, 2);
                    $properties['currency'] = 'EUR';
                }

                $userData = [];
                if (in_array($eventName, ['purchase', 'generate_lead', 'begin_checkout'])) {
                    $userData['email'] = hash('sha256', 'user' . rand(1, 500) . '@example.com');
                }

                $event = Event::create([
                    'uuid' => Str::uuid()->toString(),
                    'site_id' => $site->id,
                    'event_name' => $eventName,
                    'client_id' => $clientId,
                    'source' => 'pixel',
                    'payload' => [
                        'properties' => $properties,
                        'user_data' => $userData,
                        'attribution' => $attribution,
                    ],
                    'ip_hash' => hash('sha256', '192.168.1.' . rand(1, 254)),
                    'ua_hash' => hash('sha256', 'Mozilla/5.0 Demo/' . rand(1, 100)),
                    'received_at' => $receivedAt,
                    'processed_at' => $receivedAt->copy()->addSeconds(rand(1, 5)),
                ]);

                // Create dispatches for each connector
                foreach ($connectors as $connector) {
                    $isFailed = rand(1, 100) <= 3; // 3% failure rate

                    // TikTok has slightly higher failure rate
                    if ($connector->id === $tiktok->id) {
                        $isFailed = rand(1, 100) <= 6;
                    }

                    EventDispatch::create([
                        'event_id' => $event->id,
                        'connector_id' => $connector->id,
                        'status' => $isFailed ? 'failed' : 'sent',
                        'status_code' => $isFailed ? (rand(0, 1) ? 500 : 429) : (rand(0, 1) ? 200 : 204),
                        'error_message' => $isFailed ? 'Upstream API returned error' : null,
                        'dispatched_at' => $receivedAt->copy()->addSeconds(rand(1, 3)),
                        'attempts' => $isFailed ? rand(1, 3) : 1,
                    ]);
                }

                $totalEvents++;
            }
        }

        // --- Create some alerts for realism ---
        Alert::firstOrCreate(
            ['site_id' => $site->id, 'type' => 'connector_failing', 'connector_id' => $tiktok->id],
            [
                'severity' => 'warning',
                'title' => 'TikTok (Demo) connector failing',
                'message' => 'TikTok (Demo) has failed 3 times consecutively. Last error may indicate misconfiguration or API issues.',
                'is_read' => false,
            ],
        );

        Alert::firstOrCreate(
            ['site_id' => $site->id, 'type' => 'high_failure_rate', 'connector_id' => $tiktok->id],
            [
                'severity' => 'warning',
                'title' => 'TikTok (Demo): 5.8% failure rate',
                'message' => '87 of 1502 dispatches failed in the last 24 hours (5.8%).',
                'is_read' => true,
                'resolved_at' => now()->subDays(2),
            ],
        );

        $this->command->info("Seeded {$totalEvents} events with " . ($totalEvents * 3) . " dispatches across 3 connectors.");
        $this->command->info('Demo login: demo@gorocketgo.nl / demo1234');
    }

    /**
     * Generate a weighted hour — more traffic during business hours.
     */
    private function weightedHour(): int
    {
        $weights = [
            0 => 1, 1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 2,
            6 => 3, 7 => 5, 8 => 8, 9 => 12, 10 => 14, 11 => 13,
            12 => 11, 13 => 13, 14 => 14, 15 => 12, 16 => 10, 17 => 9,
            18 => 8, 19 => 10, 20 => 12, 21 => 10, 22 => 6, 23 => 3,
        ];

        $total = array_sum($weights);
        $rand = rand(1, $total);
        $cumulative = 0;

        foreach ($weights as $hour => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $hour;
            }
        }

        return 12;
    }
}
