<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk Admin — {{ $site->name() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center px-4">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <div class="orb -left-32 -top-32 h-[28rem] w-[28rem] bg-violet-600"></div>
        <div class="orb -right-40 bottom-0 h-[26rem] w-[26rem] bg-fuchsia-600/70"></div>
        <div class="bg-grid absolute inset-x-0 top-0 h-[40rem]"></div>
    </div>

    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500 to-fuchsia-600 shadow-[0_16px_40px_-10px_rgb(168_85_247/0.9)]">
                <x-icon name="bolt" class="h-7 w-7 text-white" />
            </span>
            <h1 class="mt-5 text-2xl font-extrabold text-white">{{ $site->name() }}</h1>
            <p class="mt-1 text-sm text-slate-400">Masuk ke admin panel</p>
        </div>

        <form method="POST" action="{{ route('admin.login.submit') }}" class="glass space-y-5 p-6">
            @csrf

            <div>
                <label for="email" class="label">EMAIL</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" autocomplete="username" autofocus required>
                @error('email') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="label">PASSWORD</label>
                <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
                @error('password') <p class="field-error">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2.5 text-sm text-slate-300">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-white/20 bg-white/5 accent-violet-500">
                Ingat saya
            </label>

            <button class="btn btn-neon w-full">Masuk</button>
        </form>
    </div>
</body>
</html>
