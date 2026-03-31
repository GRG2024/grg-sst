@extends('layouts.admin')
@section('title', isset($site) ? 'Edit Site' : 'Add Site')

@section('content')
    <div class="max-w-2xl">
        <div class="mb-8">
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">{{ isset($site) ? 'Edit Site' : 'Add Site' }}</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ isset($site) ? 'Update your site settings.' : 'Register a new website for tracking.' }}</p>
        </div>

        <form action="{{ isset($site) ? route('admin.sites.update', $site) : route('admin.sites.store') }}"
              method="POST"
              class="space-y-8">
            @csrf
            @if(isset($site))
                @method('PUT')
            @endif

            <div class="grid gap-8 border-b border-white/10 pb-8">
                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div class="space-y-3 sm:col-span-1">
                        <label for="name" class="block text-sm/6 font-medium text-zinc-200">Name</label>
                        <input type="text" name="name" id="name"
                               value="{{ old('name', $site->name ?? '') }}"
                               placeholder="e.g. LEDRope Pro"
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('name') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3 sm:col-span-1">
                        <label for="domain" class="block text-sm/6 font-medium text-zinc-200">Domain</label>
                        <input type="text" name="domain" id="domain"
                               value="{{ old('domain', $site->domain ?? '') }}"
                               placeholder="e.g. ledropepro.com"
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('domain') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                        <p class="text-xs/5 text-zinc-500">The domain of the client website (used for identification).</p>
                    </div>

                    <div class="space-y-3 sm:col-span-2">
                        <label for="tracking_domain" class="block text-sm/6 font-medium text-zinc-200">Tracking Domain <span class="text-zinc-500">(optional)</span></label>
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-zinc-500">https://</span>
                            <input type="text" name="tracking_domain" id="tracking_domain"
                                   value="{{ old('tracking_domain', $site->tracking_domain ?? '') }}"
                                   placeholder="e.g. t.ledropepro.com"
                                   class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        </div>
                        @error('tracking_domain') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                        <p class="text-xs/5 text-zinc-500">The client's custom subdomain for tracking (CNAME to your server). Used in the pixel snippet URL. Leave empty to use the default server URL.</p>
                    </div>
                </div>
            </div>

            @if(isset($site))
                <div class="border-b border-white/10 pb-8">
                    <label class="block text-sm/6 font-medium text-zinc-200 mb-3">Site Token</label>
                    <div class="rounded-lg bg-white/5 ring-1 ring-white/10 px-4 py-3">
                        <code class="block text-sm font-mono text-zinc-300 select-all break-all">{{ $site->token }}</code>
                    </div>
                    <p class="mt-2 text-xs/5 text-zinc-500">Use this token in the JS pixel data-site-token attribute.</p>
                </div>
            @endif

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.sites.index') }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Cancel</a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                    {{ isset($site) ? 'Update' : 'Create' }} Site
                </button>
            </div>
        </form>
    </div>
@endsection
