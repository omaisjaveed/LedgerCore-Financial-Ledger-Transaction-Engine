@extends('admin.layouts.app')

@section('title', 'Transactions')
@section('heading', 'Transactions')
@section('subheading', 'Posted journals and compensating reversals.')

@section('content')
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="status" class="rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
            <option value="">All statuses</option>
            @foreach (['pending', 'posted', 'failed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-2 rounded-lg border border-ink-200 bg-white px-3 text-sm">
            <input type="checkbox" name="reversals_only" value="1" @checked(request()->boolean('reversals_only')) class="rounded border-ink-300 text-ink-900 focus:ring-ink-700">
            Reversals only
        </label>
        <button class="btn-secondary" type="submit">Filter</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th>Currency</th>
                    <th>Posted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $txn)
                    <tr>
                        <td>{{ $txn->id }}</td>
                        <td class="font-semibold">
                            {{ $txn->reference }}
                            @if ($txn->isReversal())
                                <span class="badge ml-1 bg-brass-400/20 text-brass-600">reversal</span>
                            @elseif ($txn->isReversed())
                                <span class="badge ml-1 bg-ink-100 text-ink-700">reversed</span>
                            @endif
                        </td>
                        <td>{{ $txn->status->value }}</td>
                        <td>{{ $txn->currency->value }}</td>
                        <td>{{ $txn->posted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.transactions.show', $txn) }}">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $transactions->links() }}</div>
@endsection
