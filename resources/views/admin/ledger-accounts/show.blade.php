@extends('admin.layouts.app')

@section('title', $account->code)
@section('heading', $account->code)
@section('subheading', $account->name)

@section('content')
    <div class="admin-card grid gap-4 p-5 sm:grid-cols-4">
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Type</div>
            <div class="mt-1 font-semibold">{{ $account->type->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Currency</div>
            <div class="mt-1 font-semibold">{{ $account->currency->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Status</div>
            <div class="mt-1 font-semibold">{{ $account->status->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Wallet</div>
            <div class="mt-1 font-semibold">
                @if ($account->wallet)
                    <a class="hover:underline" href="{{ route('admin.wallets.show', $account->wallet) }}">#{{ $account->wallet->id }}</a>
                @else
                    —
                @endif
            </div>
        </div>
    </div>

    <div class="admin-card mt-6 overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4 font-display text-lg font-semibold">Recent entries</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Txn</th>
                    <th>Direction</th>
                    <th>Amount</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td>{{ $entry->id }}</td>
                        <td>
                            <a class="font-semibold hover:underline" href="{{ route('admin.transactions.show', $entry->transaction) }}">
                                {{ $entry->transaction?->reference }}
                            </a>
                        </td>
                        <td>{{ $entry->direction->value }}</td>
                        <td>Rs. {{ money_major($entry->amount_minor, $entry->currency) }}</td>
                        <td>{{ $entry->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
@endsection
