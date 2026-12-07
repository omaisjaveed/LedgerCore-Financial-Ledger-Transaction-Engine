@extends('admin.layouts.app')

@section('title', 'Reconciliation')
@section('heading', 'Reconciliation')
@section('subheading', 'Detect-only integrity checks — never silent rewrites.')

@section('content')
    <form method="POST" action="{{ route('admin.reconciliations.store') }}" class="mb-4">
        @csrf
        <button type="submit" class="btn-primary">Run reconciliation</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Status</th>
                    <th>Findings</th>
                    <th>Triggered by</th>
                    <th>Finished</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($runs as $run)
                    <tr>
                        <td>#{{ $run->id }}</td>
                        <td>{{ $run->status->value }}</td>
                        <td>{{ $run->findings_count }}</td>
                        <td>{{ $run->triggeredBy?->name ?? '—' }}</td>
                        <td>{{ $run->finished_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.reconciliations.show', $run) }}">Report</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-700/60">No runs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $runs->links() }}</div>
@endsection
