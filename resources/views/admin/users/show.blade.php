@extends('admin.layouts.app')

@section('title', $user->name)
@section('heading', $user->name)
@section('subheading', $user->email)

@section('content')
    <div class="admin-card p-5">
        <dl class="grid gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-700/60">Role</dt>
                <dd class="mt-1 font-semibold">{{ $user->role->value }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-700/60">Joined</dt>
                <dd class="mt-1 font-semibold">{{ $user->created_at?->format('Y-m-d H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs uppercase tracking-wide text-ink-700/60">Wallets</dt>
                <dd class="mt-1 font-semibold">{{ $user->wallets->count() }}</dd>
            </div>
        </dl>
    </div>

    <div class="admin-card mt-6 overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4 font-display text-lg font-semibold">Wallets</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Currency</th>
                    <th>Status</th>
                    <th>Balance</th>
                    <th>Account</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($user->wallets as $wallet)
                    <tr>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.wallets.show', $wallet) }}">#{{ $wallet->id }}</a></td>
                        <td>{{ $wallet->currency->value }}</td>
                        <td>{{ $wallet->status->value }}</td>
                        <td>Rs. {{ money_major($wallet->balance_minor, $wallet->currency) }}</td>
                        <td>{{ $wallet->ledgerAccount?->code ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-700/60">No wallets.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
