<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — GRG SST</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full bg-zinc-950">
    @php
        $currentSite = session('admin_site_id') ? \App\Models\Site::find(session('admin_site_id')) : null;
        $unreadAlerts = $currentSite ? $currentSite->alerts()->where('is_read', false)->count() : 0;
        $authUser = auth()->user();
    @endphp

    <div x-data="{ sidebarOpen: false }" class="relative isolate flex min-h-svh w-full bg-zinc-900 max-lg:flex-col lg:bg-zinc-950">

        {{-- Mobile sidebar backdrop + panel --}}
        <div x-show="sidebarOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
            <div x-show="sidebarOpen"
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="sidebarOpen = false"
                 class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>

            <div x-show="sidebarOpen"
                 x-transition:enter="transition ease-in-out duration-300 transform"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition ease-in-out duration-300 transform"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full"
                 class="fixed inset-y-0 left-0 w-64 bg-zinc-900 shadow-lg ring-1 ring-white/10">
                <div class="flex h-full min-h-0 flex-col">
                    @include('layouts.partials.sidebar-content')
                </div>
            </div>
        </div>

        {{-- Desktop sidebar --}}
        <nav class="fixed inset-y-0 left-0 w-64 max-lg:hidden">
            <div class="flex h-full min-h-0 flex-col bg-zinc-900 ring-1 ring-white/10">
                @include('layouts.partials.sidebar-content')
            </div>
        </nav>

        {{-- Main content --}}
        <div class="flex flex-1 flex-col pb-2 lg:min-w-0 lg:pt-2 lg:pr-2 lg:pl-64">

            {{-- Mobile header --}}
            <div class="flex items-center gap-4 border-b border-white/10 px-4 py-2.5 lg:hidden">
                <button type="button" @click="sidebarOpen = true" class="-ml-2 p-2 text-zinc-400 hover:text-zinc-200">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <div class="flex-1 text-sm font-semibold text-white">GRG SST</div>
                @if($currentSite)
                    <span class="inline-flex items-center rounded-md bg-white/10 px-1.5 py-0.5 text-xs font-medium text-zinc-300 sm:text-xs/5">
                        {{ $currentSite->name }}
                    </span>
                @endif
            </div>

            {{-- Content area --}}
            <main class="grow p-6 lg:rounded-lg lg:bg-zinc-900 lg:p-10 lg:shadow-sm lg:ring-1 lg:ring-white/10">
                @if(session('success'))
                    <div class="mb-6 flex items-center gap-3 rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-4">
                        <svg class="h-5 w-5 flex-shrink-0 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <p class="text-sm text-emerald-300">{{ session('success') }}</p>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 flex items-center gap-3 rounded-lg border border-red-500/20 bg-red-500/10 p-4">
                        <svg class="h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                        <p class="text-sm text-red-300">{{ session('error') }}</p>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
