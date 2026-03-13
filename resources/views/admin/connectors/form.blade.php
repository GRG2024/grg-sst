@extends('layouts.admin')
@section('title', isset($connector) ? 'Edit Connector' : 'Add Connector')

@section('content')
    <div class="max-w-2xl">
        <h1 class="text-2xl font-bold mb-6">{{ isset($connector) ? 'Edit Connector' : 'Add Connector' }}</h1>

        <form action="{{ isset($connector) ? route('admin.connectors.update', $connector) : route('admin.connectors.store') }}"
              method="POST"
              class="bg-white shadow rounded-lg p-6 space-y-6"
              x-data="connectorForm()">
            @csrf
            @if(isset($connector))
                @method('PUT')
            @endif

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                <input type="text" name="name" id="name"
                       value="{{ old('name', request()->query('name', $connector->name ?? '')) }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border px-3 py-2">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="slug" class="block text-sm font-medium text-gray-700">Slug</label>
                <input type="text" name="slug" id="slug"
                       value="{{ old('slug', request()->query('slug', $connector->slug ?? '')) }}"
                       {{ isset($connector) ? 'readonly' : '' }}
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border px-3 py-2 {{ isset($connector) ? 'bg-gray-100' : '' }}">
                @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="driver" class="block text-sm font-medium text-gray-700">Driver</label>
                <select name="driver" id="driver" x-model="driver" @change="updateSettingsFields()"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border px-3 py-2"
                        {{ isset($connector) ? 'disabled' : '' }}>
                    <option value="">Select a driver…</option>
                    @foreach($drivers as $fqcn => $label)
                        <option value="{{ $fqcn }}" {{ old('driver', request()->query('driver', $connector->driver ?? '')) === $fqcn ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if(isset($connector))
                    <input type="hidden" name="driver" value="{{ $connector->driver }}">
                @endif
                @error('driver') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div id="settings-fields">
                <h3 class="text-sm font-medium text-gray-700 mb-3">Settings</h3>
                <div class="space-y-4">
                    @foreach($settingsFields as $field => $rules)
                        <div>
                            <label for="settings_{{ $field }}" class="block text-sm font-medium text-gray-600">{{ $field }}</label>
                            <input type="text" name="connector_settings[{{ $field }}]" id="settings_{{ $field }}"
                                   value="{{ old('connector_settings.' . $field, $connector->connector_settings[$field] ?? '') }}"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm border px-3 py-2">
                            @error('connector_settings.' . $field) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between pt-4 border-t">
                <a href="{{ route('admin.connectors.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
                <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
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
