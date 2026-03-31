@extends('layouts.admin')
@section('title', 'Events')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Events</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ $events->total() }} events received.</p>
        </div>
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">UUID</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Event</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Source</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Client ID</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Dispatches</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Received</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Processed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($events as $event)
                            <tr>
                                <td class="border-b border-white/5 px-4 py-4 font-mono text-zinc-500 text-xs">{{ Str::limit($event->uuid, 8, '...') }}</td>
                                <td class="border-b border-white/5 px-4 py-4 font-medium text-white">{{ $event->event_name }}</td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($event->source === 'gtm')
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-blue-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-blue-400 sm:text-xs/5">gtm</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-purple-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-purple-400 sm:text-xs/5">{{ $event->source }}</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 font-mono text-zinc-500 text-xs">{{ Str::limit($event->client_id, 16, '...') }}</td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($event->dispatches as $dispatch)
                                            @php
                                                $colors = match($dispatch->status) {
                                                    'sent' => 'bg-emerald-500/20 text-emerald-400',
                                                    'failed' => 'bg-red-500/20 text-red-400',
                                                    default => 'bg-amber-500/20 text-amber-400',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-x-1.5 rounded-md {{ $colors }} px-1.5 py-0.5 text-sm/5 font-medium sm:text-xs/5">
                                                {{ class_basename($dispatch->connector->driver) }}: {{ $dispatch->status }}
                                            </span>
                                        @endforeach
                                        @if($event->dispatches->isEmpty())
                                            <span class="text-zinc-500">&mdash;</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $event->received_at->diffForHumans() }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">
                                    @if($event->processed_at)
                                        {{ $event->processed_at->diffForHumans() }}
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-amber-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-amber-400 sm:text-xs/5">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-sm text-zinc-500">No events received yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6">
        {{ $events->links() }}
    </div>
@endsection
