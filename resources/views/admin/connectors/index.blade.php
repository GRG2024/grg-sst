@extends('layouts.admin')
@section('title', 'Connectors')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Connectors</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Manage data connectors for the current site.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.connectors.ga4-setup') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/10 px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-300 hover:bg-white/5">
                GA4 Auto-Setup
            </a>
            <a href="{{ route('admin.connectors.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                Add connector
            </a>
        </div>
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Name</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Slug</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Driver</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Status</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Dispatches</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($connectors as $connector)
                            <tr>
                                <td class="border-b border-white/5 px-4 py-4 font-medium text-white">{{ $connector->name }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $connector->slug }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ class_basename($connector->driver) }}</td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($connector->is_active)
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-emerald-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-emerald-400 sm:text-xs/5">Active</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-white/10 px-1.5 py-0.5 text-sm/5 font-medium text-zinc-400 sm:text-xs/5">Inactive</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $connector->dispatches_count }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-4">
                                        <a href="{{ route('admin.connectors.edit', $connector) }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Edit</a>
                                        <form action="{{ route('admin.connectors.toggle', $connector) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-sm/6 font-medium {{ $connector->is_active ? 'text-red-400 hover:text-red-300' : 'text-emerald-400 hover:text-emerald-300' }}">
                                                {{ $connector->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-zinc-500">No connectors configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
