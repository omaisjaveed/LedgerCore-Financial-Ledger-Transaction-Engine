<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · LedgerCore Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            ink: {
                                50: '#f4f7f7',
                                100: '#e3eceb',
                                200: '#c5d7d5',
                                700: '#2f4f4c',
                                800: '#1f3533',
                                900: '#142422',
                                950: '#0b1615',
                            },
                            brass: {
                                400: '#c4a35a',
                                500: '#a8843d',
                                600: '#8a6a2f',
                            },
                        },
                        fontFamily: {
                            display: ['Fraunces', 'Georgia', 'serif'],
                            sans: ['"Source Sans 3"', 'Segoe UI', 'sans-serif'],
                        },
                    },
                },
            };
        </script>
        <style type="text/tailwindcss">
            @layer components {
                .admin-card { @apply rounded-xl border border-ink-200/80 bg-white shadow-sm; }
                .admin-stat { @apply admin-card p-5; }
                .admin-table { @apply min-w-full text-sm; }
                .admin-table th { @apply px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-ink-700/70; }
                .admin-table td { @apply px-4 py-3 align-middle text-ink-900; }
                .admin-table tbody tr { @apply border-t border-ink-100; }
                .btn-primary { @apply inline-flex items-center justify-center rounded-lg bg-ink-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-ink-800; }
                .btn-secondary { @apply inline-flex items-center justify-center rounded-lg border border-ink-200 bg-white px-4 py-2 text-sm font-semibold text-ink-800 transition hover:bg-ink-50; }
                .badge { @apply inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold; }
            }
        </style>
    @endif
</head>
<body class="min-h-screen bg-ink-50 font-sans text-ink-900 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_1fr]">
        <aside class="border-b border-ink-200 bg-ink-950 text-ink-50 lg:border-b-0 lg:border-r lg:border-ink-800">
            <div class="px-5 py-6">
                <a href="{{ route('admin.dashboard') }}" class="block">
                    <div class="font-display text-2xl font-bold tracking-tight text-white">LedgerCore</div>
                    <div class="mt-1 text-xs uppercase tracking-[0.2em] text-brass-400">Admin Console</div>
                </a>
            </div>
            <nav class="space-y-1 px-3 pb-6 text-sm">
                @php
                    $links = [
                        ['admin.dashboard', 'Overview', null],
                        ['admin.users.index', 'Users', 'admin.users.*'],
                        ['admin.wallets.index', 'Wallets', 'admin.wallets.*'],
                        ['admin.ledger-accounts.index', 'Ledger accounts', 'admin.ledger-accounts.*'],
                        ['admin.transactions.index', 'Transactions', 'admin.transactions.*'],
                        ['admin.ledger-entries.index', 'Ledger entries', 'admin.ledger-entries.*'],
                        ['admin.reversals.index', 'Reversals', 'admin.reversals.*'],
                        ['admin.reconciliations.index', 'Reconciliation', 'admin.reconciliations.*'],
                        ['admin.audit-logs.index', 'Audit logs', 'admin.audit-logs.*'],
                    ];
                @endphp
                @foreach ($links as [$route, $label, $pattern])
                    @php $active = $pattern ? request()->routeIs($pattern) : request()->routeIs($route); @endphp
                    <a href="{{ route($route) }}"
                       class="block rounded-lg px-3 py-2 transition {{ $active ? 'bg-white/10 text-white' : 'text-ink-200 hover:bg-white/5 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="flex min-w-0 flex-col">
            <header class="flex items-center justify-between gap-4 border-b border-ink-200 bg-white/80 px-6 py-4 backdrop-blur">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-ink-900">@yield('heading')</h1>
                    @hasSection('subheading')
                        <p class="mt-1 text-sm text-ink-700/70">@yield('subheading')</p>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <div class="hidden text-right sm:block">
                        <div class="font-semibold">{{ auth()->user()->name }}</div>
                        <div class="text-ink-700/60">{{ auth()->user()->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary">Logout</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-6 py-6">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-brass-400/40 bg-brass-400/10 px-4 py-3 text-sm text-ink-800">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
