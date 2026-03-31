@extends('layouts.admin')
@section('title', isset($connector) ? 'Edit Connector' : 'Add Connector')

@section('content')
    <div class="max-w-2xl">
        <div class="mb-8">
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">{{ isset($connector) ? 'Edit Connector' : 'Add Connector' }}</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">{{ isset($connector) ? 'Update connector configuration.' : 'Configure a new data connector.' }}</p>
        </div>

        <form action="{{ isset($connector) ? route('admin.connectors.update', $connector) : route('admin.connectors.store') }}"
              method="POST"
              class="space-y-8"
              x-data="connectorForm()">
            @csrf
            @if(isset($connector))
                @method('PUT')
            @endif

            <div class="grid gap-8 border-b border-white/10 pb-8">
                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    <div class="space-y-3">
                        <label for="name" class="block text-sm/6 font-medium text-zinc-200">Name</label>
                        <input type="text" name="name" id="name"
                               value="{{ old('name', request()->query('name', $connector->name ?? '')) }}"
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                        @error('name') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-3">
                        <label for="slug" class="block text-sm/6 font-medium text-zinc-200">Slug</label>
                        <input type="text" name="slug" id="slug"
                               value="{{ old('slug', request()->query('slug', $connector->slug ?? '')) }}"
                               {{ isset($connector) ? 'readonly' : '' }}
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5 {{ isset($connector) ? 'opacity-50' : '' }}">
                        @error('slug') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-3">
                    <label for="driver" class="block text-sm/6 font-medium text-zinc-200">Driver</label>
                    <select name="driver" id="driver" x-model="driver" @change="updateSettingsFields()"
                            class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none focus:border-white/20 focus:ring-2 focus:ring-white/5"
                            {{ isset($connector) ? 'disabled' : '' }}>
                        <option value="" class="bg-zinc-900">Select a driver...</option>
                        @foreach($drivers as $fqcn => $label)
                            <option value="{{ $fqcn }}" class="bg-zinc-900" {{ old('driver', request()->query('driver', $connector->driver ?? '')) === $fqcn ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if(isset($connector))
                        <input type="hidden" name="driver" value="{{ $connector->driver }}">
                    @endif
                    @error('driver') <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="border-b border-white/10 pb-8">
                <h3 class="text-sm/6 font-medium text-zinc-200 mb-4">Settings</h3>
                <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                    @foreach($settingsFields as $field => $rules)
                        <div class="space-y-3">
                            <label for="settings_{{ $field }}" class="block text-sm/6 font-medium text-zinc-400">{{ $field }}</label>
                            <input type="text" name="connector_settings[{{ $field }}]" id="settings_{{ $field }}"
                                   value="{{ old('connector_settings.' . $field, $connector->connector_settings[$field] ?? '') }}"
                                   class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                            @error('connector_settings.' . $field) <p class="mt-1 text-sm/6 text-red-400">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('admin.connectors.index') }}" class="text-sm/6 font-medium text-zinc-400 hover:text-zinc-200">Cancel</a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200">
                    {{ isset($connector) ? 'Update' : 'Create' }} Connector
                </button>
            </div>
        </form>
    </div>

    <script>
        function connectorForm() {
            return {
                driver: @js(old('driver', request()->query('driver', $connector->driver ?? ''))),
                updateSettingsFields() {
                    if (this.driver) {
                        var name = document.getElementById('name').value;
                        var slug = document.getElementById('slug').value;
                        var url = '{{ route('admin.connectors.create') }}?driver=' + encodeURIComponent(this.driver);
                        if (name) url += '&name=' + encodeURIComponent(name);
                        if (slug) url += '&slug=' + encodeURIComponent(slug);
                        window.location.href = url;
                    }
                }
            }
        }
    </script>
@endsection
