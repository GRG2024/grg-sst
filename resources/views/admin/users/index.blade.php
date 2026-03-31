@extends('layouts.admin')
@section('title', 'Users')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Users</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Manage user accounts and permissions.</p>
        </div>
        <a href="{{ route('admin.users.create') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
            Add user
        </a>
    </div>

    <div class="flow-root">
        <div class="-mx-[--gutter] overflow-x-auto whitespace-nowrap">
            <div class="inline-block min-w-full align-middle">
                <table class="min-w-full text-left text-sm/6 text-zinc-200">
                    <thead class="text-zinc-400">
                        <tr>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Name</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Email</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Role</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Sites</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium">Created</th>
                            <th class="border-b border-white/10 px-4 py-2 font-medium text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="border-b border-white/5 px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-zinc-700 text-xs font-medium text-zinc-300">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </span>
                                        <span class="font-medium text-white">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $user->email }}</td>
                                <td class="border-b border-white/5 px-4 py-4">
                                    @php
                                        $roleColors = [
                                            'super_admin' => 'bg-purple-500/20 text-purple-400',
                                            'reseller' => 'bg-blue-500/20 text-blue-400',
                                            'viewer' => 'bg-white/10 text-zinc-400',
                                        ];
                                        $roleLabels = [
                                            'super_admin' => 'Super Admin',
                                            'reseller' => 'Reseller',
                                            'viewer' => 'Viewer',
                                        ];
                                    @endphp
                                    <span class="inline-flex items-center gap-x-1.5 rounded-md {{ $roleColors[$user->role] ?? 'bg-white/10 text-zinc-400' }} px-1.5 py-0.5 text-sm/5 font-medium sm:text-xs/5">
                                        {{ $roleLabels[$user->role] ?? $user->role }}
                                    </span>
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">
                                    {{ $user->isSuperAdmin() ? 'All' : $user->sites_count }}
                                </td>
                                <td class="border-b border-white/5 px-4 py-4 text-zinc-400">{{ $user->created_at->diffForHumans() }}</td>
                                <td class="border-b border-white/5 px-4 py-4 text-right">
                                    <div class="flex items-center justify-end gap-4">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Edit</a>
                                        @if($user->id !== auth()->id())
                                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                                  onsubmit="return confirm('Delete this user?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm/6 font-medium text-red-400 hover:text-red-300">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-sm text-zinc-500">No users yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
