<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SetupInstructions;
use App\Models\Site;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SiteController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $sites = $user->accessibleSites()->withCount(['connectors', 'events'])->get();

        return view('admin.sites.index', compact('sites'));
    }

    public function create()
    {
        return view('admin.sites.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'unique:sites,domain'],
            'tracking_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $site = Site::create([
            'name' => $validated['name'],
            'domain' => $validated['domain'],
            'tracking_domain' => $validated['tracking_domain'] ?? null,
        ]);

        // Auto-assign site to the creating reseller
        $user = $request->user();
        if ($user->isReseller()) {
            $user->sites()->attach($site);
        }

        ActivityLogger::log('site.created', $site, $site->id, actor: $user->email, properties: [
            'name' => $site->name,
            'domain' => $site->domain,
        ]);

        return redirect()->route('admin.sites.index')->with('success', "Site \"{$site->name}\" created. Token: {$site->token}");
    }

    public function edit(Site $site)
    {
        return view('admin.sites.form', compact('site'));
    }

    public function update(Request $request, Site $site)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255', 'unique:sites,domain,' . $site->id],
            'tracking_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $site->only(['name', 'domain', 'tracking_domain']);
        $site->update($validated);

        ActivityLogger::log('site.updated', $site, $site->id, properties: [
            'old' => $old,
            'new' => $site->only(['name', 'domain']),
        ]);

        return redirect()->route('admin.sites.index')->with('success', 'Site updated.');
    }

    public function toggle(Site $site)
    {
        $site->update(['is_active' => !$site->is_active]);

        $status = $site->is_active ? 'enabled' : 'disabled';

        ActivityLogger::log("site.{$status}", $site, $site->id);

        return redirect()->route('admin.sites.index')->with('success', "Site {$status}.");
    }

    public function sendInstructions(Request $request, Site $site)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'include_woocommerce' => ['nullable', 'boolean'],
        ]);

        Mail::to($validated['email'])->send(
            new SetupInstructions($site, $validated['recipient_name'], (bool) ($validated['include_woocommerce'] ?? false))
        );

        ActivityLogger::log('site.instructions_sent', $site, $site->id, actor: $request->user()->email, properties: [
            'recipient_email' => $validated['email'],
            'recipient_name' => $validated['recipient_name'],
            'include_woocommerce' => (bool) ($validated['include_woocommerce'] ?? false),
        ]);

        return redirect()->route('admin.sites.index')
            ->with('success', "Setup instructions sent to {$validated['email']}.");
    }

    public function select(Site $site, Request $request)
    {
        $user = $request->user();

        if (!$user->canManageSite($site)) {
            return redirect()->route('admin.sites.index')->with('error', 'You do not have access to this site.');
        }

        $request->session()->put('admin_site_id', $site->id);

        return redirect()->route('admin.connectors.index')->with('success', "Switched to \"{$site->name}\".");
    }
}
