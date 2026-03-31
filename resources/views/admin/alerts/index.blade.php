@extends('layouts.admin')
@section('title', 'Alerts')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Alerts</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ $alerts->total() }} alerts total.</p>
        </div>
        @if($alerts->where('is_read', false)->count() > 0)
            <form action="{{ route('admin.alerts.mark-all-read') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-white/10 px-3.5 py-2.5 text-sm/6 font-semibold text-white shadow-sm ring-1 ring-white/10 hover:bg-white/15">
                    Mark all as read
                </button>
            </form>
        @endif
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Severity</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Title</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Connector</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Message</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Created</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Status</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($alerts as $alert)
                            <tr class="{{ !$alert->is_read ? 'bg-white/[0.02]' : '' }}">
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($alert->severity === 'critical')
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-red-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-red-400 sm:text-xs/5">Critical</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-amber-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-amber-400 sm:text-xs/5">Warning</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 font-medium {{ !$alert->is_read ? 'text-white' : 'text-zinc-400' }}">
                                    {{ $alert->title }}
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">
                                    {{ $alert->connector?->name ?? '&mdash;' }}
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400 max-w-xs truncate">
                                    {{ $alert->message }}
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">
                                    {{ $alert->created_at->diffForHumans() }}
                                </td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($alert->resolved_at)
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-emerald-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-emerald-400 sm:text-xs/5">Resolved</span>
                                    @elseif($alert->is_read)
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-white/10 px-1.5 py-0.5 text-sm/5 font-medium text-zinc-400 sm:text-xs/5">Read</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-blue-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-blue-400 sm:text-xs/5">New</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-4">
                                        @if(!$alert->is_read)
                                            <form action="{{ route('admin.alerts.mark-read', $alert) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Read</button>
                                            </form>
                                        @endif
                                        @if(!$alert->resolved_at)
                                            <form action="{{ route('admin.alerts.resolve', $alert) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-sm/6 font-medium text-emerald-400 hover:text-emerald-300">Resolve</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-sm text-zinc-500">No alerts. Everything is running smoothly.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-6">
        {{ $alerts->links() }}
    </div>
@endsection
