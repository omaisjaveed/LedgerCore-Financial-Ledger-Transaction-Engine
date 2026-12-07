@extends('admin.layouts.app')

@section('title', 'Ledger accounts')
@section('heading', 'Ledger accounts')
@section('subheading', 'Chart of accounts linked to wallets.')

@section('content')
    <form method="GET" class="mb-4 flex gap-2">
        <select name="type" class="rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
            <option value="">All types</option>
            @foreach (['asset', 'liability', 'equity', 'revenue', 'expense'] as $type)
                <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <button class="btn-secondary" type="submit">Filter</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Owner</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($accounts as $account)
                    <tr>
                        <td class="font-semibold">{{ $account->code }}</td>
                        <td>{{ $account->name }}</td>
                        <td>{{ $account->type->value }}</td>
                        <td>{{ $account->status->value }}</td>
                        <td>{{ $account->wallet?->user?->name ?? '—' }}</td>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.ledger-accounts.show', $account) }}">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
