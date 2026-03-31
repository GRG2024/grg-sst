@extends('layouts.admin')
@section('title', 'Connector Health')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Connector Health</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ $site->name }} &mdash; delivery status overview.</p>
        </div>
    </div>

    @if($connectors->isEmpty())
        <div class="rounded-lg bg-white/5 ring-1 ring-white/10 p-12 text-center text-sm text-zinc-500">
            No connectors configured for this site.
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach($connectors as $connector)
                @php
                    $health = 'zinc';
                    if ($connector->stats_24h->total > 0) {
                        $health = $connector->success_rate_24h >= 95 ? 'green' : ($connector->success_rate_24h >= 80 ? 'amber' : 'red');
                    }
                    $dotColors = ['green' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'red' => 'bg-red-500', 'zinc' => 'bg-zinc-600'];
                @endphp
                <div class="rounded-lg ring-1 ring-white/10 overflow-hidden">
                    <div class="px-6 py-4 border-b border-white/10 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="h-2.5 w-2.5 rounded-full {{ $dotColors[$health] }}"></span>
                            <h2 class="text-sm/6 font-semibold text-white">{{ $connector->name }}</h2>
                        </div>
                        @if($connector->is_active)
                            <span class="inline-flex items-center gap-x-1.5 rounded-md bg-emerald-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-emerald-400 sm:text-xs/5">Active</span>
                        @else
                            <span class="inline-flex items-center gap-x-1.5 rounded-md bg-white/10 px-1.5 py-0.5 text-sm/5 font-medium text-zinc-400 sm:text-xs/5">Inactive</span>
                        @endif
                    </div>

                    <div class="px-6 py-4">
                        <div class="grid grid-cols-2 gap-6 mb-4">
                            <div>
                                <p class="text-xs/5 font-medium text-zinc-500 mb-1">Last 24 hours</p>
                                @if($connector->stats_24h->total > 0)
                                    <p class="text-2xl/8 font-semibold {{ $connector->success_rate_24h >= 95 ? 'text-emerald-400' : ($connector->success_rate_24h >= 80 ? 'text-amber-400' : 'text-red-400') }}">
                                        {{ $connector->success_rate_24h }}%
                                    </p>
                                    <p class="text-xs/5 text-zinc-500 mt-1">
                                        {{ $connector->stats_24h->sent }} sent / {{ $connector->stats_24h->failed }} failed
                                    </p>
                                @else
                                    <p class="text-sm/6 text-zinc-500">No dispatches</p>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs/5 font-medium text-zinc-500 mb-1">Last 7 days</p>
                                @if($connector->stats_7d->total > 0)
                                    <p class="text-2xl/8 font-semibold {{ $connector->success_rate_7d >= 95 ? 'text-emerald-400' : ($connector->success_rate_7d >= 80 ? 'text-amber-400' : 'text-red-400') }}">
                                        {{ $connector->success_rate_7d }}%
                                    </p>
                                    <p class="text-xs/5 text-zinc-500 mt-1">
                                        {{ $connector->stats_7d->sent }} sent / {{ $connector->stats_7d->failed }} failed
                                    </p>
                                @else
                                    <p class="text-sm/6 text-zinc-500">No dispatches</p>
                                @endif
                            </div>
                        </div>

                        @if($connector->last_failure)
                            <div class="mt-3 rounded-lg bg-red-500/10 ring-1 ring-red-500/20 p-3">
                                <p class="text-xs/5 font-medium text-red-400 mb-1">Last failure</p>
                                <p class="text-xs/5 text-red-300">
                                    HTTP {{ $connector->last_failure->status_code }}
                                    &mdash; {{ $connector->last_failure->dispatched_at->diffForHumans() }}
                                </p>
                                @if($connector->last_failure->error_message)
                                    <p class="text-xs text-red-400/80 mt-1 font-mono truncate">
                                        {{ Str::limit($connector->last_failure->error_message, 120) }}
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
