<?php

namespace App\Http\Controllers\Admin;

use App\Connectors\GA4Connector;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GA4SetupController extends Controller
{
    private function currentSite(Request $request): ?Site
    {
        $siteId = $request->session()->get('admin_site_id');

        return $siteId ? Site::find($siteId) : null;
    }

    public function start(Request $request)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $clientId = config('services.google.client_id');

        if (! $clientId) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Google OAuth credentials not configured. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.');
        }

        $state = Str::random(40);
        $request->session()->put('ga4_setup_state', $state);

        $params = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/analytics.edit',
            'access_type' => 'offline',
            'state' => $state,
            'prompt' => 'consent',
        ]);

        return redirect("https://accounts.google.com/o/oauth2/v2/auth?{$params}");
    }

    public function callback(Request $request)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        // Verify state
        $storedState = $request->session()->pull('ga4_setup_state');

        if (! $storedState || $storedState !== $request->query('state')) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        if ($request->has('error')) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Google authorization was denied: ' . $request->query('error'));
        }

        // Exchange code for token
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $request->query('code'),
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'grant_type' => 'authorization_code',
        ]);

        if (! $response->successful()) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Failed to exchange authorization code. Please try again.');
        }

        $token = $response->json('access_token');
        $request->session()->put('ga4_setup_token', $token);

        // Fetch GA4 account summaries
        $summaries = Http::withToken($token)
            ->get('https://analyticsadmin.googleapis.com/v1beta/accountSummaries');

        if (! $summaries->successful()) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Failed to fetch GA4 accounts. Ensure the GA4 Admin API is enabled in your Google Cloud project.');
        }

        $accounts = collect($summaries->json('accountSummaries', []))->map(function ($account) {
            return [
                'account' => $account['displayName'] ?? $account['account'] ?? 'Unknown',
                'properties' => collect($account['propertySummaries'] ?? [])->map(function ($prop) {
                    return [
                        'id' => str_replace('properties/', '', $prop['property']),
                        'name' => $prop['displayName'] ?? $prop['property'],
                        'property' => $prop['property'],
                    ];
                })->all(),
            ];
        });

        return view('admin.connectors.ga4-setup', [
            'accounts' => $accounts,
            'site' => $site,
        ]);
    }

    public function complete(Request $request)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $request->validate([
            'property_id' => ['required', 'string'],
        ]);

        $token = $request->session()->pull('ga4_setup_token');

        if (! $token) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Session expired. Please start the GA4 setup again.');
        }

        $propertyId = $request->input('property_id');

        // List data streams to find web stream
        $streamsResponse = Http::withToken($token)
            ->get("https://analyticsadmin.googleapis.com/v1beta/properties/{$propertyId}/dataStreams");

        if (! $streamsResponse->successful()) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Failed to fetch data streams.');
        }

        $streams = collect($streamsResponse->json('dataStreams', []));
        $webStream = $streams->first(fn ($s) => ($s['type'] ?? '') === 'WEB_DATA_STREAM');

        // Create web stream if none exists
        if (! $webStream) {
            $createStream = Http::withToken($token)
                ->post("https://analyticsadmin.googleapis.com/v1beta/properties/{$propertyId}/dataStreams", [
                    'type' => 'WEB_DATA_STREAM',
                    'displayName' => $site->name . ' — GRG SST',
                    'webStreamData' => [
                        'defaultUri' => "https://{$site->domain}",
                    ],
                ]);

            if (! $createStream->successful()) {
                return redirect()->route('admin.connectors.index')
                    ->with('error', 'Failed to create web data stream.');
            }

            $webStream = $createStream->json();
        }

        $streamId = str_replace(
            "properties/{$propertyId}/dataStreams/",
            '',
            $webStream['name']
        );
        $measurementId = $webStream['webStreamData']['measurementId'] ?? null;

        if (! $measurementId) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Could not determine measurement ID from data stream.');
        }

        // Create Measurement Protocol API secret
        $secretResponse = Http::withToken($token)
            ->post("https://analyticsadmin.googleapis.com/v1beta/properties/{$propertyId}/dataStreams/{$streamId}/measurementProtocolSecrets", [
                'displayName' => 'GRG SST — ' . $site->name,
            ]);

        if (! $secretResponse->successful()) {
            return redirect()->route('admin.connectors.index')
                ->with('error', 'Failed to create Measurement Protocol secret.');
        }

        $apiSecret = $secretResponse->json('secretValue');

        // Create the connector
        $slug = 'ga4-' . Str::slug($site->name);
        $existingSlug = $site->connectors()->where('slug', $slug)->exists();
        if ($existingSlug) {
            $slug .= '-' . Str::random(4);
        }

        $connector = $site->connectors()->create([
            'name' => 'GA4 (Auto-configured)',
            'slug' => $slug,
            'driver' => GA4Connector::class,
            'connector_settings' => [
                'measurement_id' => $measurementId,
                'api_secret' => $apiSecret,
            ],
            'is_active' => true,
        ]);

        ActivityLogger::log('connector.created', $connector, properties: [
            'name' => $connector->name,
            'driver' => 'GA4',
            'method' => 'auto-setup',
            'measurement_id' => $measurementId,
        ]);

        return redirect()->route('admin.connectors.index')
            ->with('success', "GA4 connector created with measurement ID {$measurementId}.");
    }
}
