@extends('admin.layouts.app')

@section('title', $transaction->reference)
@section('heading', $transaction->reference)
@section('subheading', $transaction->description ?: 'Ledger journal detail')

@section('content')
    <div class="admin-card grid gap-4 p-5 sm:grid-cols-4">
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Status</div>
            <div class="mt-1 font-semibold">{{ $transaction->status->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Currency</div>
            <div class="mt-1 font-semibold">{{ $transaction->currency->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Posted at</div>
            <div class="mt-1 font-semibold">{{ $transaction->posted_at?->format('Y-m-d H:i:s') ?? '—' }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Balanced</div>
            <div class="mt-1 font-semibold">{{ $transaction->isBalanced() ? 'yes' : 'no' }}</div>
        </div>
    </div>

    @if ($transaction->isReversal() || $transaction->reversal)
        <div class="admin-card mt-4 p-5 text-sm">
            @if ($transaction->isReversal() && $transaction->reverses)
                Reverses
                <a class="font-semibold hover:underline" href="{{ route('admin.transactions.show', $transaction->reverses) }}">
                    {{ $transaction->reverses->reference }}
                </a>
            @endif
            @if ($transaction->reversal)
                Reversed by
                <a class="font-semibold hover:underline" href="{{ route('admin.transactions.show', $transaction->reversal) }}">
                    {{ $transaction->reversal->reference }}
                </a>
            @endif
        </div>
    @endif

    <div class="admin-card mt-6 overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4 font-display text-lg font-semibold">Entries</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Account</th>
                    <th>Owner</th>
                    <th>Direction</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaction->entries as $entry)
                    <tr>
                        <td>{{ $entry->id }}</td>
                        <td>
                            <a class="font-semibold hover:underline" href="{{ route('admin.ledger-accounts.show', $entry->account) }}">
                                {{ $entry->account?->code }}
                            </a>
                        </td>
                        <td>{{ $entry->account?->wallet?->user?->name ?? '—' }}</td>
                        <td>{{ $entry->direction->value }}</td>
                        <td>Rs. {{ money_major($entry->amount_minor, $entry->currency) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t border-ink-100 px-5 py-3 text-sm text-ink-700">
            Debits Rs. {{ money_major($transaction->totalDebitsMinor(), $transaction->currency) }}
            · Credits Rs. {{ money_major($transaction->totalCreditsMinor(), $transaction->currency) }}
        </div>
    </div>
@endsection
