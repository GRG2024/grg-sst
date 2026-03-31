@extends('layouts.admin')
@section('title', 'GA4 Auto-Setup')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">GA4 Auto-Setup</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Select a GA4 property to automatically configure the connector.</p>
        </div>
        <a href="{{ route('admin.connectors.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/10 px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-300 hover:bg-white/5">
            Cancel
        </a>
    </div>

    <form action="{{ route('admin.connectors.ga4-setup.complete') }}" method="POST">
        @csrf

        @if($accounts->isEmpty())
            <div class="rounded-lg bg-zinc-900 border border-white/10 p-8 text-center">
                <p class="text-sm text-zinc-400">No GA4 properties found in your Google account.</p>
                <p class="mt-2 text-sm text-zinc-500">Make sure you have access to at least one GA4 property.</p>
            </div>
        @else
            <div class="space-y-6">
                @foreach($accounts as $account)
                    <div class="rounded-lg bg-zinc-900 border border-white/10 overflow-hidden">
                        <div class="px-6 py-4 border-b border-white/5">
                            <h3 class="text-sm font-semibold text-white">{{ $account['account'] }}</h3>
                        </div>
                        <div class="divide-y divide-white/5">
                            @foreach($account['properties'] as $property)
                                <label class="flex items-center gap-4 px-6 py-4 cursor-pointer hover:bg-white/5 transition-colors">
                                    <input type="radio" name="property_id" value="{{ $property['id'] }}"
                                           class="h-4 w-4 rounded-full border-zinc-600 bg-zinc-800 text-white focus:ring-white/20"
                                           {{ $loop->parent->first && $loop->first ? 'checked' : '' }}>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-white">{{ $property['name'] }}</p>
                                        <p class="text-xs text-zinc-500 mt-0.5">Property ID: {{ $property['id'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 rounded-lg bg-zinc-900/50 border border-white/5 p-4">
                <p class="text-xs text-zinc-500">
                    This will automatically create a web data stream (if needed), generate a Measurement Protocol API secret, and configure a GA4 connector for <strong class="text-zinc-300">{{ $site->name }}</strong>.
                </p>
            </div>

            <div class="mt-6 flex justify-end gap-4">
                <a href="{{ route('admin.connectors.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/10 px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-300 hover:bg-white/5">
                    Cancel
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                    Create GA4 Connector
                </button>
            </div>
        @endif
    </form>
@endsection
