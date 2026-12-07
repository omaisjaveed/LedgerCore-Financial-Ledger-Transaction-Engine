@extends('admin.layouts.app')

@section('title', 'Ledger entries')
@section('heading', 'Ledger entries')
@section('subheading', 'Immutable posted legs — never edited in place.')

@section('content')
    <form method="GET" class="mb-4 flex gap-2">
        <select name="direction" class="rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
            <option value="">All directions</option>
            <option value="debit" @selected(request('direction') === 'debit')>debit</option>
            <option value="credit" @selected(request('direction') === 'credit')>credit</option>
        </select>
        <button class="btn-secondary" type="submit">Filter</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Transaction</th>
                    <th>Account</th>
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
                        <td>{{ $entry->account?->code }}</td>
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
