@extends('layouts.admin')
@section('title', isset($user) ? 'Edit User' : 'Add User')

@section('content')
    <div class="max-w-2xl">
        <div class="mb-8">
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">{{ isset($user) ? 'Edit User' : 'Add User' }}</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ isset($user) ? 'Update user account and permissions.' : 'Create a new user account.' }}</p>
        </div>

        <form action="{{ isset($user) ? route('admin.users.update', $user) : route('admin.users.store') }}"
              method="POST"
              class="space-y-8">
            @csrf
            @if(isset($user))
                @method('PUT')
            @endif

            <div class="grid gap-8 border-b border-white/10 pb-8">
                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div class="space-y-3">
                        <label for="name" class="block text-sm/6 font-medium text-zinc-200">Name</label>
                        <input type="text" name="name" id="name"
                               value="{{ old('name', $user->name ?? '') }}"
                               required
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('name') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3">
                        <label for="email" class="block text-sm/6 font-medium text-zinc-200">Email</label>
                        <input type="email" name="email" id="email"
                               value="{{ old('email', $user->email ?? '') }}"
                               required
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('email') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div class="space-y-3">
                        <label for="password" class="block text-sm/6 font-medium text-zinc-200">
                            Password {{ isset($user) ? '(leave blank to keep current)' : '' }}
                        </label>
                        <input type="password" name="password" id="password"
                               {{ isset($user) ? '' : 'required' }}
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('password') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3">
                        <label for="password_confirmation" class="block text-sm/6 font-medium text-zinc-200">Confirm Password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                    </div>
                </div>

                <div class="space-y-3">
                    <label for="role" class="block text-sm/6 font-medium text-zinc-200">Role</label>
                    <select name="role" id="role"
                            class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        <option value="super_admin" class="bg-zinc-900" {{ old('role', $user->role ?? '') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        <option value="reseller" class="bg-zinc-900" {{ old('role', $user->role ?? '') === 'reseller' ? 'selected' : '' }}>Reseller</option>
                        <option value="viewer" class="bg-zinc-900" {{ old('role', $user->role ?? '') === 'viewer' ? 'selected' : '' }}>Viewer</option>
                    </select>
                    @error('role') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    <p class="text-xs/5 text-zinc-500">
                        Super Admin: full access. Reseller: manage own sites + connectors. Viewer: read-only.
                    </p>
                </div>
            </div>

            <div class="border-b border-white/10 pb-8">
                <label class="block text-sm/6 font-medium text-zinc-200 mb-2">Assigned Sites</label>
                <p class="text-xs/5 text-zinc-500 mb-3">Super admins have access to all sites automatically. For resellers and viewers, select which sites they can access.</p>
                <div class="space-y-2 max-h-48 overflow-y-auto rounded-lg ring-1 ring-white/10 p-3">
                    @foreach($sites as $site)
                        <label class="flex items-center gap-3">
                            <input type="checkbox" name="sites[]" value="{{ $site->id }}"
                                   {{ in_array($site->id, old('sites', $assignedSiteIds ?? [])) ? 'checked' : '' }}
                                   class="h-4 w-4 rounded border-zinc-600 bg-zinc-800 text-white focus:ring-white/10">
                            <span class="text-sm/6 text-zinc-300">{{ $site->name }} <span class="text-zinc-500">({{ $site->domain }})</span></span>
                        </label>
                    @endforeach
                    @if($sites->isEmpty())
                        <p class="text-sm/6 text-zinc-500">No sites created yet.</p>
                    @endif
                </div>
                @error('sites') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.users.index') }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Cancel</a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                    {{ isset($user) ? 'Update' : 'Create' }} User
                </button>
            </div>
        </form>
    </div>
@endsection
