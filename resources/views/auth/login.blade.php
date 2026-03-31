<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — GRG SST</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-full items-center justify-center bg-zinc-950 px-4 py-12">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <svg class="mx-auto h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
            </svg>
            <h1 class="mt-3 text-lg/7 font-semibold text-white">Sign in to GRG SST</h1>
            <p class="mt-1 text-sm/5 text-zinc-400">Server-Side Tracking Platform</p>
        </div>

        <div class="rounded-lg bg-zinc-900 p-6 shadow-sm ring-1 ring-white/10">
            @if($errors->any())
                <div class="mb-5 flex items-center gap-3 rounded-lg border border-red-500/20 bg-red-500/10 p-3">
                    <svg class="h-5 w-5 flex-shrink-0 text-red-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <p class="text-sm text-red-300">{{ $errors->first() }}</p>
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm/6 font-medium text-zinc-200">Email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                           class="mt-2 block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                </div>

                <div>
                    <label for="password" class="block text-sm/6 font-medium text-zinc-200">Password</label>
                    <input type="password" name="password" id="password" required
                           class="mt-2 block w-full rounded-lg border border-white/10 bg-white/5 px-3 py-1.5 text-sm/6 text-white shadow-sm outline-none placeholder-zinc-500 focus:border-white/20 focus:ring-2 focus:ring-white/5">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="remember" id="remember"
                           class="h-4 w-4 rounded border-zinc-600 bg-zinc-800 text-white focus:ring-white/10">
                    <label for="remember" class="text-sm/6 text-zinc-400">Remember me</label>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-white px-3.5 py-2.5 text-sm/6 font-semibold text-zinc-950 shadow-sm hover:bg-zinc-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Sign in
                </button>
            </form>
        </div>
    </div>
</body>
</html>
