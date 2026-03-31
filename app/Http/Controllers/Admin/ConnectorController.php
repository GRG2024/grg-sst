<?php

namespace App\Http\Controllers\Admin;

use App\Connectors\ConnectorBase;
use App\Connectors\GA4Connector;
use App\Connectors\GoogleAdsConnector;
use App\Connectors\LinkedInConnector;
use App\Connectors\MetaConnector;
use App\Connectors\MicrosoftAdsConnector;
use App\Connectors\PinterestConnector;
use App\Connectors\SnapchatConnector;
use App\Connectors\TikTokConnector;
use App\Http\Controllers\Controller;
use App\Models\Connector;
use App\Models\Site;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class ConnectorController extends Controller
{
    private function drivers(): array
    {
        return [
            GA4Connector::class => 'GA4 (Measurement Protocol)',
            MetaConnector::class => 'Meta (Conversions API)',
            GoogleAdsConnector::class => 'Google Ads (Offline Conversions)',
            TikTokConnector::class => 'TikTok (Events API)',
            PinterestConnector::class => 'Pinterest (Conversions API)',
            LinkedInConnector::class => 'LinkedIn (Conversions API)',
            SnapchatConnector::class => 'Snapchat (Conversions API)',
            MicrosoftAdsConnector::class => 'Microsoft Ads (UET CAPI)',
        ];
    }

    private function currentSite(Request $request): ?Site
    {
        $siteId = $request->session()->get('admin_site_id');

        return $siteId ? Site::find($siteId) : null;
    }

    public function index(Request $request)
    {
        $site = $this->currentSite($request);

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $connectors = $site->connectors()->withCount('dispatches')->get();

        return view('admin.connectors.index', compact('connectors', 'site'));
    }

    public function create(Request $request)
    {
        $site = $this->currentSite($request);

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $driverClass = $request->query('driver');
        $settingsFields = [];

        if ($driverClass && class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $settingsFields = $driverClass::settingsRules();
        }

        return view('admin.connectors.form', [
            'drivers' => $this->drivers(),
            'settingsFields' => $settingsFields,
            'site' => $site,
        ]);
    }

    public function store(Request $request)
    {
        $site = $this->currentSite($request);

        if (!$site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255'],
            'driver' => ['required', 'string'],
            'connector_settings' => ['nullable', 'array'],
        ]);

        // Slug must be unique within the site
        $exists = $site->connectors()->where('slug', $validated['slug'])->exists();
        if ($exists) {
            return back()->withErrors(['slug' => 'This slug is already used for this site.'])->withInput();
        }

        $driverClass = $validated['driver'];
        if (class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $request->validate(
                collect($driverClass::settingsRules())
                    ->mapWithKeys(fn ($rules, $key) => ["connector_settings.{$key}" => $rules])
                    ->all()
            );
        }

        $connector = $site->connectors()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'driver' => $validated['driver'],
            'connector_settings' => $validated['connector_settings'] ?? [],
            'is_active' => false,
        ]);

        ActivityLogger::log('connector.created', $connector, properties: [
            'name' => $connector->name,
            'driver' => class_basename($connector->driver),
        ]);

        return redirect()->route('admin.connectors.index')->with('success', 'Connector created.');
    }

    public function edit(Request $request, Connector $connector)
    {
        $driverClass = $connector->driver;
        $settingsFields = [];

        if (class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $settingsFields = $driverClass::settingsRules();
        }

        return view('admin.connectors.form', [
            'connector' => $connector,
            'drivers' => $this->drivers(),
            'settingsFields' => $settingsFields,
            'site' => $connector->site,
        ]);
    }

    public function update(Request $request, Connector $connector)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'connector_settings' => ['nullable', 'array'],
        ]);

        $driverClass = $connector->driver;
        if (class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $request->validate(
                collect($driverClass::settingsRules())
                    ->mapWithKeys(fn ($rules, $key) => ["connector_settings.{$key}" => $rules])
                    ->all()
            );
        }

        $oldName = $connector->name;
        $connector->update([
            'name' => $validated['name'],
            'connector_settings' => $validated['connector_settings'] ?? [],
        ]);

        ActivityLogger::log('connector.updated', $connector, properties: [
            'old_name' => $oldName,
            'new_name' => $connector->name,
        ]);

        return redirect()->route('admin.connectors.index')->with('success', 'Connector updated.');
    }

    public function toggle(Connector $connector)
    {
        $connector->update(['is_active' => !$connector->is_active]);

        $status = $connector->is_active ? 'enabled' : 'disabled';

        ActivityLogger::log("connector.{$status}", $connector);

        return redirect()->route('admin.connectors.index')->with('success', "Connector {$status}.");
    }
}
