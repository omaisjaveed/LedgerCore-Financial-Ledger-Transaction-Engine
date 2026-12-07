@extends('admin.layouts.app')

@section('title', 'Wallets')
@section('heading', 'Wallets')
@section('subheading', 'Cache balances — ledger remains source of truth.')

@section('content')
    <form method="GET" class="mb-4 flex gap-2">
        <select name="status" class="rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
            <option value="">All statuses</option>
            @foreach (['active', 'suspended', 'closed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button class="btn-secondary" type="submit">Filter</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Owner</th>
                    <th>Currency</th>
                    <th>Status</th>
                    <th>Balance</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($wallets as $wallet)
                    <tr>
                        <td>{{ $wallet->id }}</td>
                        <td>{{ $wallet->user?->name }}</td>
                        <td>{{ $wallet->currency->value }}</td>
                        <td>{{ $wallet->status->value }}</td>
                        <td>Rs. {{ money_major($wallet->balance_minor, $wallet->currency) }}</td>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.wallets.show', $wallet) }}">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $wallets->links() }}</div>
@endsection
