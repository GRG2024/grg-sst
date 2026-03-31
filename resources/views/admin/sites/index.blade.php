@extends('layouts.admin')
@section('title', 'Sites')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Sites</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Manage your tracked websites.</p>
        </div>
        @if(auth()->user()->canEditSettings())
            <a href="{{ route('admin.sites.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                Add site
            </a>
        @endif
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Name</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Domain</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Token</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Status</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Connectors</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Events</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sites as $site)
                            <tr>
                                <td class="border-b border-white/5 px-4 py-4 font-medium text-white">{{ $site->name }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $site->domain }}</td>
                                <td class="border-b border-white/5 px-4 py-4 font-mono text-zinc-400" x-data="{ show: false }">
                                    <span x-show="!show" @click="show = true" class="cursor-pointer text-zinc-300 hover:text-white text-xs font-medium">Reveal</span>
                                    <span x-show="show" x-cloak class="select-all text-xs break-all">{{ $site->token }}</span>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @if($site->is_active)
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-emerald-500/20 px-1.5 py-0.5 text-sm/5 font-medium text-emerald-400 sm:text-xs/5">Active</span>
                                    @else
                                        <span class="inline-flex items-center gap-x-1.5 rounded-md bg-white/10 px-1.5 py-0.5 text-sm/5 font-medium text-zinc-400 sm:text-xs/5">Inactive</span>
                                    @endif
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $site->connectors_count }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $site->events_count }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-4" x-data="{ showInstructions: false }">
                                        <form action="{{ route('admin.sites.select', $site) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="text-sm/6 font-semibold text-white hover:text-zinc-300">Manage</button>
                                        </form>
                                        @if(auth()->user()->canEditSettings())
                                            <button @click="showInstructions = true" class="text-sm/6 font-medium text-indigo-400 hover:text-indigo-300">Send Instructions</button>
                                            <a href="{{ route('admin.sites.edit', $site) }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Edit</a>
                                        @endif
                                        @if(auth()->user()->isSuperAdmin())
                                            <form action="{{ route('admin.sites.toggle', $site) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-sm/6 font-medium {{ $site->is_active ? 'text-red-400 hover:text-red-300' : 'text-emerald-400 hover:text-emerald-300' }}">
                                                    {{ $site->is_active ? 'Disable' : 'Enable' }}
                                                </button>
                                            </form>
                                        @endif

                                        {{-- Send Instructions Modal --}}
                                        <div x-show="showInstructions" x-cloak
                                             class="fixed inset-0 z-50 flex items-center justify-center p-4"
                                             @keydown.escape.window="showInstructions = false">
                                            <div class="fixed inset-0 bg-black/60" @click="showInstructions = false"></div>
                                            <div class="relative w-full max-w-md rounded-xl bg-zinc-900 border border-white/10 shadow-2xl"
                                                 x-transition:enter="transition ease-out duration-200"
                                                 x-transition:enter-start="opacity-0 scale-95"
                                                 x-transition:enter-end="opacity-100 scale-100">
                                                <form action="{{ route('admin.sites.send-instructions', $site) }}" method="POST">
                                                    @csrf
                                                    <div class="px-6 py-5 border-b border-white/10">
                                                        <h3 class="text-base font-semibold text-white">Send Setup Instructions</h3>
                                                        <p class="mt-1 text-sm text-zinc-400">Email installation instructions for {{ $site->name }}</p>
                                                    </div>
                                                    <div class="px-6 py-5 space-y-4">
                                                        <div>
                                                            <label class="block text-sm font-medium text-zinc-300 mb-1.5">Recipient Name</label>
                                                            <input type="text" name="recipient_name" required
                                                                   class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20"
                                                                   placeholder="John Doe">
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-zinc-300 mb-1.5">Email Address</label>
                                                            <input type="email" name="email" required
                                                                   class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20"
                                                                   placeholder="john@example.com">
                                                        </div>
                                                        <div class="flex items-center gap-3">
                                                            <input type="checkbox" name="include_woocommerce" value="1" id="woo_{{ $site->id }}"
                                                                   class="h-4 w-4 rounded border-zinc-600 bg-zinc-800 text-white focus:ring-white/20">
                                                            <label for="woo_{{ $site->id }}" class="text-sm text-zinc-300">Include WooCommerce instructions</label>
                                                        </div>
                                                    </div>
                                                    <div class="flex justify-end gap-3 px-6 py-4 border-t border-white/10">
                                                        <button type="button" @click="showInstructions = false"
                                                                class="rounded-lg border border-white/10 px-3.5 py-2 text-sm font-medium text-zinc-300 hover:bg-white/5">
                                                            Cancel
                                                        </button>
                                                        <button type="submit"
                                                                class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-zinc-950 hover:bg-zinc-200">
                                                            Send Email
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-sm text-zinc-500">No sites configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
