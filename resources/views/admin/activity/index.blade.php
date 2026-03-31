@extends('layouts.admin')
@section('title', 'Activity Log')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Activity Log</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ $logs->total() }} entries recorded.</p>
        </div>
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Time</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Actor</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Action</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">
                                    <span title="{{ $log->created_at->format('Y-m-d H:i:s') }}">
                                        {{ $log->created_at->diffForHumans() }}
                                    </span>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($log->actor === 'system')
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-white/10 px-1.5 py-0.5 text-sm/5 font-medium text-zinc-400 sm:text-xs/5">system</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-blue-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-blue-400 sm:text-xs/5">{{ $log->actor }}</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 font-medium">
                                    @php
                                        $actionColors = [
                                            'created' => 'text-emerald-400',
                                            'updated' => 'text-blue-400',
                                            'enabled' => 'text-emerald-400',
                                            'disabled' => 'text-red-400',
                                        ];
                                        $parts = explode('.', $log->action);
                                        $verb = end($parts);
                                        $color = $actionColors[$verb] ?? 'text-zinc-300';
                                    @endphp
                                    <span class="{{ $color }}">{{ $log->action }}</span>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400" x-data="{ open: false }">
                                    @if($log->properties)
                                        <button @click="open = !open" class="text-xs/5 font-medium text-zinc-300 hover:text-white">
                                            <span x-show="!open">Show details</span>
                                            <span x-show="open" x-cloak>Hide</span>
                                        </button>
                                        <div x-show="open" x-cloak class="mt-2 rounded-lg bg-white/5 ring-1 ring-white/10 p-3 text-xs font-mono whitespace-pre-wrap max-w-md overflow-x-auto text-zinc-400">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</div>
                                    @else
                                        <span class="text-zinc-600">&mdash;</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-12 text-center text-sm text-zinc-500">No activity recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6">
        {{ $logs->links() }}
    </div>
@endsection
