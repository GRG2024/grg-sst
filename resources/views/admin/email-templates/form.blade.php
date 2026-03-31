@extends('layouts.admin')
@section('title', 'Edit ' . $typeLabel . ' Template')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Edit {{ $typeLabel }} Template</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Customize the {{ strtolower($typeLabel) }} email for {{ $site->name }}.</p>
        </div>
        <a href="{{ route('admin.email-templates.index') }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-white/10 px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-300 hover:bg-white/5">
            Back
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Form --}}
        <div class="lg:col-span-2">
            <form action="{{ route('admin.email-templates.update', $type) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="space-y-6 rounded-lg bg-zinc-900 border border-white/10 p-6">
                    <div>
                        <label for="subject" class="block text-sm font-medium text-zinc-300 mb-1.5">Subject Line</label>
                        <input type="text" name="subject" id="subject"
                               value="{{ old('subject', $template->subject) }}"
                               class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20"
                               required>
                        @error('subject')
                            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="intro_text" class="block text-sm font-medium text-zinc-300 mb-1.5">Introduction</label>
                        <textarea name="intro_text" id="intro_text" rows="4"
                                  class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20"
                                  required>{{ old('intro_text', $template->intro_text) }}</textarea>
                        @error('intro_text')
                            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="body_text" class="block text-sm font-medium text-zinc-300 mb-1.5">Body Content</label>
                        <textarea name="body_text" id="body_text" rows="6"
                                  class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20"
                                  required>{{ old('body_text', $template->body_text) }}</textarea>
                        @error('body_text')
                            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="footer_text" class="block text-sm font-medium text-zinc-300 mb-1.5">Footer Text <span class="text-zinc-500">(optional)</span></label>
                        <textarea name="footer_text" id="footer_text" rows="2"
                                  class="block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-zinc-500 focus:border-white/20 focus:outline-none focus:ring-1 focus:ring-white/20">{{ old('footer_text', $template->footer_text) }}</textarea>
                        @error('footer_text')
                            <p class="mt-1 text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between gap-4 border-t border-white/10 pt-6">
                        <button type="button" onclick="resetToDefaults()" class="text-sm font-medium text-zinc-500 hover:text-zinc-300">
                            Fill with defaults
                        </button>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('admin.email-templates.index') }}"
                               class="rounded-lg border border-white/10 px-3.5 py-2 text-sm font-medium text-zinc-300 hover:bg-white/5">
                                Cancel
                            </a>
                            <button type="submit"
                                    class="rounded-lg bg-white px-3.5 py-2 text-sm font-semibold text-zinc-950 hover:bg-zinc-200">
                                Save Template
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        {{-- Sidebar: Placeholders --}}
        <div>
            <div class="rounded-lg bg-zinc-900 border border-white/10 p-6">
                <h3 class="text-sm font-semibold text-white mb-3">Placeholders</h3>
                <p class="text-xs text-zinc-500 mb-4">Use these variables in your template. They will be replaced with actual values when the email is sent.</p>
                <div class="space-y-2.5">
                    @foreach($placeholders as $placeholder => $description)
                        <div class="flex items-start gap-2">
                            <code class="flex-shrink-0 rounded bg-white/5 px-1.5 py-0.5 font-mono text-xs text-indigo-400">{{ $placeholder }}</code>
                            <span class="text-xs text-zinc-500">{{ $description }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        function resetToDefaults() {
            const defaults = @json($defaults);
            document.getElementById('subject').value = defaults.subject;
            document.getElementById('intro_text').value = defaults.intro_text;
            document.getElementById('body_text').value = defaults.body_text;
            document.getElementById('footer_text').value = defaults.footer_text || '';
        }
    </script>
@endsection
