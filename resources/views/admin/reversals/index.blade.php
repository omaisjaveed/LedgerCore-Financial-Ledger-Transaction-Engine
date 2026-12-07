@extends('admin.layouts.app')

@section('title', 'Reversals')
@section('heading', 'Reversals')
@section('subheading', 'Compensating journals — originals stay immutable.')

@section('content')
    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Reversal</th>
                    <th>Original</th>
                    <th>Status</th>
                    <th>Posted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reversals as $reversal)
                    <tr>
                        <td class="font-semibold">{{ $reversal->reference }}</td>
                        <td>
                            @if ($reversal->reverses)
                                <a class="hover:underline" href="{{ route('admin.transactions.show', $reversal->reverses) }}">
                                    {{ $reversal->reverses->reference }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $reversal->status->value }}</td>
                        <td>{{ $reversal->posted_at?->format('Y-m-d H:i') }}</td>
                        <td><a class="font-semibold hover:underline" href="{{ route('admin.transactions.show', $reversal) }}">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-700/60">No reversals yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reversals->links() }}</div>
@endsection
