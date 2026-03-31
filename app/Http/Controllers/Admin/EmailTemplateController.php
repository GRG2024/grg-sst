<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\Site;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class EmailTemplateController extends Controller
{
    private function currentSite(Request $request): ?Site
    {
        $siteId = $request->session()->get('admin_site_id');

        return $siteId ? Site::find($siteId) : null;
    }

    public function index(Request $request)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $types = EmailTemplate::typeLabels();
        $templates = [];

        foreach ($types as $type => $label) {
            $templates[$type] = [
                'label' => $label,
                'template' => EmailTemplate::getForSite($site->id, $type),
                'placeholders' => EmailTemplate::placeholders($type),
            ];
        }

        return view('admin.email-templates.index', compact('templates', 'site'));
    }

    public function edit(Request $request, string $type)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $labels = EmailTemplate::typeLabels();

        if (! isset($labels[$type])) {
            return redirect()->route('admin.email-templates.index')->with('error', 'Unknown template type.');
        }

        $template = EmailTemplate::getForSite($site->id, $type);
        $placeholders = EmailTemplate::placeholders($type);
        $defaults = EmailTemplate::defaults($type);

        return view('admin.email-templates.form', [
            'template' => $template,
            'type' => $type,
            'typeLabel' => $labels[$type],
            'placeholders' => $placeholders,
            'defaults' => $defaults,
            'site' => $site,
        ]);
    }

    public function update(Request $request, string $type)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $labels = EmailTemplate::typeLabels();

        if (! isset($labels[$type])) {
            return redirect()->route('admin.email-templates.index')->with('error', 'Unknown template type.');
        }

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'intro_text' => ['required', 'string'],
            'body_text' => ['required', 'string'],
            'footer_text' => ['nullable', 'string'],
        ]);

        $template = EmailTemplate::updateOrCreate(
            ['site_id' => $site->id, 'type' => $type],
            $validated,
        );

        ActivityLogger::log('email_template.updated', $template, $site->id, properties: [
            'type' => $type,
        ]);

        return redirect()->route('admin.email-templates.index')
            ->with('success', "{$labels[$type]} template updated.");
    }

    public function reset(Request $request, string $type)
    {
        $site = $this->currentSite($request);

        if (! $site) {
            return redirect()->route('admin.sites.index')->with('error', 'Select a site first.');
        }

        $labels = EmailTemplate::typeLabels();

        if (! isset($labels[$type])) {
            return redirect()->route('admin.email-templates.index')->with('error', 'Unknown template type.');
        }

        EmailTemplate::where('site_id', $site->id)->where('type', $type)->delete();

        ActivityLogger::log('email_template.reset', siteId: $site->id, properties: [
            'type' => $type,
        ]);

        return redirect()->route('admin.email-templates.index')
            ->with('success', "{$labels[$type]} template reset to defaults.");
    }
}
