@extends('admin.layouts.app')

@section('title', 'Recon #'.$run->id)
@section('heading', 'Reconciliation #'.$run->id)
@section('subheading', 'Status: '.$run->status->value)

@section('content')
    <div class="admin-card grid gap-4 p-5 sm:grid-cols-4">
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Findings</div>
            <div class="mt-1 font-semibold">{{ $run->findings_count }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Wallets checked</div>
            <div class="mt-1 font-semibold">{{ $run->wallets_checked }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Journals checked</div>
            <div class="mt-1 font-semibold">{{ $run->journals_checked }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Triggered by</div>
            <div class="mt-1 font-semibold">{{ $run->triggeredBy?->name ?? '—' }}</div>
        </div>
    </div>

    <div class="admin-card mt-6 overflow-hidden">
        <div class="border-b border-ink-100 px-5 py-4 font-display text-lg font-semibold">Findings</div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Entity</th>
                    <th>Message</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($run->findings as $finding)
                    <tr>
                        <td class="font-semibold">{{ $finding->code?->value ?? $finding->code }}</td>
                        <td>{{ $finding->entity_type }} #{{ $finding->entity_id }}</td>
                        <td>{{ $finding->message }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-8 text-center text-ink-700/60">Clean — no findings.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
