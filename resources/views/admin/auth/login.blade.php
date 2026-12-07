<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Login · LedgerCore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: { 50:'#f4f7f7', 100:'#e3eceb', 200:'#c5d7d5', 700:'#2f4f4c', 800:'#1f3533', 900:'#142422', 950:'#0b1615' },
                        brass: { 400:'#c4a35a', 500:'#a8843d' },
                    },
                    fontFamily: {
                        display: ['Fraunces', 'Georgia', 'serif'],
                        sans: ['"Source Sans 3"', 'Segoe UI', 'sans-serif'],
                    },
                },
            },
        };
    </script>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top,_#e3eceb,_#f4f7f7_45%,_#d7e4e2)] font-sans text-ink-900 antialiased">
    <div class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-12">
        <div class="mb-8 text-center">
            <div class="font-display text-4xl font-bold tracking-tight text-ink-950">LedgerCore</div>
            <p class="mt-2 text-sm uppercase tracking-[0.25em] text-brass-500">Admin sign in</p>
        </div>

        <form method="POST" action="{{ route('admin.login.store') }}" class="rounded-2xl border border-ink-200 bg-white p-8 shadow-sm">
            @csrf

            <div class="space-y-5">
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
                    @error('email')
                        <p class="mt-1 text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-semibold">Password</label>
                    <input id="password" type="password" name="password" required
                           class="w-full rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
                </div>

                <label class="flex items-center gap-2 text-sm text-ink-700">
                    <input type="checkbox" name="remember" class="rounded border-ink-300 text-ink-900 focus:ring-ink-700">
                    Remember me
                </label>

                <button type="submit" class="w-full rounded-lg bg-ink-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink-800">
                    Sign in
                </button>
            </div>
        </form>
    </div>
</body>
</html>
