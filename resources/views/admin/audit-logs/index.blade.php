@extends('admin.layouts.app')

@section('title', 'Audit logs')
@section('heading', 'Audit logs')
@section('subheading', 'Admin and financial operation trail — no secrets stored.')

@section('content')
    <form method="GET" class="mb-4 flex gap-2">
        <input type="search" name="action" value="{{ request('action') }}" placeholder="Filter by action prefix"
               class="w-full max-w-md rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
        <button class="btn-secondary" type="submit">Filter</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Entity</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $log->actor?->name ?? 'system' }}</td>
                        <td class="font-semibold">{{ $log->action }}</td>
                        <td>
                            @if ($log->entity_type)
                                {{ class_basename($log->entity_type) }} #{{ $log->entity_id }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-700/60">No audit events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
