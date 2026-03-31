{{-- Sidebar Header --}}
<div class="flex flex-col border-b border-white/10 p-4">
    <a href="{{ route('admin.sites.index') }}" class="flex items-center gap-2">
        <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
        </svg>
        <span class="text-base/6 font-semibold text-white">GRG SST</span>
    </a>
    @if($currentSite)
        <span class="mt-2 text-xs text-zinc-400 truncate" title="{{ $currentSite->domain }}">
            {{ $currentSite->name }}
        </span>
    @endif
</div>

{{-- Sidebar Body --}}
<div class="flex flex-1 flex-col overflow-y-auto p-4">
    {{-- Main nav --}}
    <nav class="flex flex-col gap-0.5">
        <p class="mb-1 px-2 text-xs/6 font-medium text-zinc-500">General</p>
        <a href="{{ route('admin.sites.index') }}"
           class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.sites.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
            @if(request()->routeIs('admin.sites.*'))
                <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
            @endif
            <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.sites.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
            </svg>
            Sites
        </a>

        @if($authUser?->isSuperAdmin())
            <a href="{{ route('admin.users.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.users.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.users.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.users.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
                Users
            </a>
        @endif
    </nav>

    @if($currentSite)
        <nav class="mt-6 flex flex-col gap-0.5">
            <p class="mb-1 px-2 text-xs/6 font-medium text-zinc-500">{{ $currentSite->name }}</p>
            <a href="{{ route('admin.analytics.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.analytics.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.analytics.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.analytics.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                </svg>
                Analytics
            </a>
            <a href="{{ route('admin.connectors.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.connectors.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.connectors.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.connectors.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                </svg>
                Connectors
            </a>
            <a href="{{ route('admin.events.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.events.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.events.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.events.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                </svg>
                Events
            </a>
            <a href="{{ route('admin.health.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.health.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.health.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.health.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
                Health
            </a>
            <a href="{{ route('admin.alerts.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.alerts.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.alerts.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.alerts.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                </svg>
                Alerts
                @if($unreadAlerts > 0)
                    <span class="ml-auto inline-flex items-center justify-center rounded-full bg-red-500/20 px-1.5 py-0.5 text-xs font-medium text-red-400">{{ $unreadAlerts }}</span>
                @endif
            </a>
            <a href="{{ route('admin.activity.index') }}"
               class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.activity.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                @if(request()->routeIs('admin.activity.*'))
                    <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                @endif
                <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.activity.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                Activity
            </a>
            @if($authUser?->canEditSettings())
                <a href="{{ route('admin.email-templates.index') }}"
                   class="relative flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium sm:py-2 sm:text-sm/5 {{ request()->routeIs('admin.email-templates.*') ? 'text-white bg-white/10' : 'text-zinc-400 hover:bg-white/5 hover:text-zinc-200' }}">
                    @if(request()->routeIs('admin.email-templates.*'))
                        <span class="absolute inset-y-2 -left-4 w-0.5 rounded-full bg-white"></span>
                    @endif
                    <svg class="h-5 w-5 flex-shrink-0 {{ request()->routeIs('admin.email-templates.*') ? 'text-white' : 'text-zinc-500' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                    Email Templates
                </a>
            @endif
        </nav>
    @endif

    {{-- Spacer --}}
    <div class="mt-8 flex-1"></div>
</div>

{{-- Sidebar Footer --}}
@if($authUser)
    <div class="flex flex-col border-t border-white/10 p-4" x-data="{ open: false }">
        <button @click="open = !open" class="flex w-full items-center gap-3 rounded-lg px-2 py-2.5 text-left text-base/6 font-medium text-white hover:bg-white/5 sm:py-2 sm:text-sm/5">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-zinc-700 text-sm font-medium text-zinc-300">
                {{ strtoupper(substr($authUser->name, 0, 1)) }}
            </span>
            <span class="flex min-w-0 flex-1 flex-col">
                <span class="truncate text-sm/5 font-medium text-white">{{ $authUser->name }}</span>
                <span class="truncate text-xs/5 font-normal text-zinc-400">{{ $authUser->email }}</span>
            </span>
            <svg class="h-5 w-5 flex-shrink-0 text-zinc-500" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" />
            </svg>
        </button>

        <div x-show="open" @click.away="open = false" x-cloak
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             class="absolute bottom-16 left-4 right-4 z-50 rounded-xl bg-zinc-800/90 p-1 shadow-lg ring-1 ring-white/10 backdrop-blur-xl">
            <div class="px-3.5 py-2.5 text-xs text-zinc-400">
                @php
                    $roleLabels = [
                        'super_admin' => 'Super Admin',
                        'reseller' => 'Reseller',
                        'viewer' => 'Viewer',
                    ];
                @endphp
                Signed in as <span class="font-medium text-zinc-200">{{ $roleLabels[$authUser->role] ?? $authUser->role }}</span>
            </div>
            <div class="border-t border-white/10"></div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3.5 py-2.5 text-left text-sm/6 text-zinc-200 hover:bg-white/5">
                    <svg class="h-4 w-4 text-zinc-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    Sign out
                </button>
            </form>
        </div>
    </div>
@endif
