@extends('admin.layouts.app')

@section('title', 'Overview')
@section('heading', 'Overview')
@section('subheading', 'Live ledger posture — balances remain ledger-backed.')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Users</div>
            <div class="mt-2 font-display text-3xl font-semibold">{{ number_format($total_users) }}</div>
        </div>
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Wallets</div>
            <div class="mt-2 font-display text-3xl font-semibold">{{ number_format($total_wallets) }}</div>
        </div>
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Posted volume</div>
            <div class="mt-2 font-display text-3xl font-semibold">Rs. {{ money_major($total_volume_minor) }}</div>
        </div>
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Recon alerts</div>
            <div class="mt-2 font-display text-3xl font-semibold">{{ number_format($open_recon_alerts) }}</div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3">
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Posted</div>
            <div class="mt-2 text-2xl font-semibold">{{ number_format($posted_transactions) }}</div>
        </div>
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Failed</div>
            <div class="mt-2 text-2xl font-semibold">{{ number_format($failed_transactions) }}</div>
        </div>
        <div class="admin-stat">
            <div class="text-xs font-semibold uppercase tracking-wide text-ink-700/60">Reversals</div>
            <div class="mt-2 text-2xl font-semibold">{{ number_format($reversed_transactions) }}</div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="admin-card overflow-hidden">
            <div class="border-b border-ink-100 px-5 py-4">
                <h2 class="font-display text-lg font-semibold">Recent activity</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Status</th>
                            <th>Posted</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent_transactions as $txn)
                            <tr>
                                <td>
                                    <a class="font-semibold text-ink-800 hover:underline" href="{{ route('admin.transactions.show', $txn) }}">
                                        {{ $txn->reference }}
                                    </a>
                                    @if ($txn->isReversal())
                                        <span class="badge ml-2 bg-brass-400/20 text-brass-600">reversal</span>
                                    @endif
                                </td>
                                <td>{{ $txn->status->value }}</td>
                                <td>{{ $txn->posted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-ink-700/60">No transactions yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-ink-100 px-5 py-4">
                <h2 class="font-display text-lg font-semibold">Reconciliation</h2>
                <form method="POST" action="{{ route('admin.reconciliations.store') }}">
                    @csrf
                    <button class="btn-primary" type="submit">Run now</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Run</th>
                            <th>Status</th>
                            <th>Findings</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent_findings as $run)
                            <tr>
                                <td>
                                    <a class="font-semibold hover:underline" href="{{ route('admin.reconciliations.show', $run) }}">#{{ $run->id }}</a>
                                </td>
                                <td>{{ $run->status->value }}</td>
                                <td>{{ $run->findings_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-8 text-center text-ink-700/60">No reconciliation runs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
