@extends('layouts.admin')
@section('title', 'Email Templates')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
        <div>
            <h1 class="text-2xl/8 font-semibold text-white sm:text-xl/8">Email Templates</h1>
            <p class="mt-2 text-sm/6 text-zinc-400">Customize the emails sent for {{ $site->name }}.</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach($templates as $type => $data)
            <div class="rounded-lg bg-zinc-900 border border-white/10 p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-semibold text-white">{{ $data['label'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500 truncate">
                            Subject: {{ $data['template']->subject }}
                        </p>
                    </div>
                    @if($data['template']->exists)
                        <span class="inline-flex items-center rounded-md bg-indigo-500/20 px-1.5 py-0.5 text-xs font-medium text-indigo-400">Custom</span>
                    @else
                        <span class="inline-flex items-center rounded-md bg-white/10 px-1.5 py-0.5 text-xs font-medium text-zinc-400">Default</span>
                    @endif
                </div>

                <div class="mt-4 rounded-lg bg-white/5 p-3">
                    <p class="text-xs text-zinc-400 line-clamp-3">{{ Str::limit($data['template']->intro_text, 120) }}</p>
                </div>

                <div class="mt-4 flex items-center gap-3">
                    <a href="{{ route('admin.email-templates.edit', $type) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-white/10 px-3 py-1.5 text-sm font-medium text-zinc-300 hover:bg-white/5">
                        Edit
                    </a>
                    @if($data['template']->exists)
                        <form action="{{ route('admin.email-templates.reset', $type) }}" method="POST"
                              onsubmit="return confirm('Reset this template to defaults?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-zinc-500 hover:text-zinc-300">
                                Reset to default
                            </button>
                        </form>
                    @endif
                </div>

                <div class="mt-4 border-t border-white/5 pt-3">
                    <p class="text-xs text-zinc-600 mb-1.5">Available placeholders:</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($data['placeholders'] as $placeholder => $description)
                            <span class="inline-flex rounded bg-white/5 px-1.5 py-0.5 font-mono text-xs text-zinc-500" title="{{ $description }}">{{ $placeholder }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
