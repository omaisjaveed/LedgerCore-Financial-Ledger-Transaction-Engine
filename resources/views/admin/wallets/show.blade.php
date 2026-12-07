@extends('admin.layouts.app')

@section('title', 'Wallet #'.$wallet->id)
@section('heading', 'Wallet #'.$wallet->id)
@section('subheading', $wallet->user?->name.' · '.$wallet->currency->value)

@section('content')
    <div class="admin-card grid gap-4 p-5 sm:grid-cols-4">
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Owner</div>
            <div class="mt-1 font-semibold">
                <a class="hover:underline" href="{{ route('admin.users.show', $wallet->user) }}">{{ $wallet->user?->name }}</a>
            </div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Status</div>
            <div class="mt-1 font-semibold">{{ $wallet->status->value }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Balance (cache)</div>
            <div class="mt-1 font-semibold">Rs. {{ money_major($wallet->balance_minor, $wallet->currency) }}</div>
        </div>
        <div>
            <div class="text-xs uppercase tracking-wide text-ink-700/60">Ledger account</div>
            <div class="mt-1 font-semibold">
                @if ($wallet->ledgerAccount)
                    <a class="hover:underline" href="{{ route('admin.ledger-accounts.show', $wallet->ledgerAccount) }}">{{ $wallet->ledgerAccount->code }}</a>
                @else
                    —
                @endif
            </div>
        </div>
    </div>
@endsection
