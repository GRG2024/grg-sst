<?php

namespace App\Http\Controllers\Admin;

use App\Connectors\ConnectorBase;
use App\Connectors\GA4Connector;
use App\Connectors\MetaConnector;
use App\Http\Controllers\Controller;
use App\Models\Connector;
use Illuminate\Http\Request;

class ConnectorController extends Controller
{
    private function drivers(): array
    {
        return [
            GA4Connector::class => 'GA4 (Measurement Protocol)',
            MetaConnector::class => 'Meta (Conversions API)',
        ];
    }

    public function index()
    {
        $connectors = Connector::withCount('dispatches')->get();

        return view('admin.connectors.index', compact('connectors'));
    }

    public function create(Request $request)
    {
        $driverClass = $request->query('driver');
        $settingsFields = [];

        if ($driverClass && class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $settingsFields = $driverClass::settingsRules();
        }

        return view('admin.connectors.form', [
            'drivers' => $this->drivers(),
            'settingsFields' => $settingsFields,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:connectors,slug'],
            'driver' => ['required', 'string'],
            'connector_settings' => ['nullable', 'array'],
        ]);

        // Validate driver-specific settings
        $driverClass = $validated['driver'];
        if (class_exists($driverClass) && is_subclass_of($driverClass, ConnectorBase::class)) {
            $request->validate(
                collect($driverClass::settingsRules())
                    ->mapWithKeys(fn ($rules, $key) => ["connector_settings.{$key}" => $rules])
                    ->all()
            );
        }

        Connector::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'driver' => $validated['driver'],
            'connector_settings' => $validated['connector_settings'] ?? [],
            'is_active' => false,
        ]);

        return redirect()->route('admin.connectors.index')->with('success', 'Connector created.');
    }

    public function edit(Connector $connector)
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

        $connector->update([
            'name' => $validated['name'],
            'connector_settings' => $validated['connector_settings'] ?? [],
        ]);

        return redirect()->route('admin.connectors.index')->with('success', 'Connector updated.');
    }

    public function toggle(Connector $connector)
    {
        $connector->update(['is_active' => !$connector->is_active]);

        $status = $connector->is_active ? 'enabled' : 'disabled';

        return redirect()->route('admin.connectors.index')->with('success', "Connector {$status}.");
    }
}
