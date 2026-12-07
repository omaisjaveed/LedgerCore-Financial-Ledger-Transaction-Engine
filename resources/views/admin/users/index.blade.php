@extends('admin.layouts.app')

@section('title', 'Users')
@section('heading', 'Users')
@section('subheading', 'Account holders — passwords never shown.')

@section('content')
    <form method="GET" class="mb-4 flex gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email"
               class="w-full max-w-md rounded-lg border-ink-200 focus:border-ink-700 focus:ring-ink-700">
        <button class="btn-secondary" type="submit">Search</button>
    </form>

    <div class="admin-card overflow-hidden">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Wallets</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->id }}</td>
                        <td class="font-semibold">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge bg-ink-100 text-ink-800">{{ $user->role->value }}</span></td>
                        <td>{{ $user->wallets_count }}</td>
                        <td><a class="text-sm font-semibold text-ink-800 hover:underline" href="{{ route('admin.users.show', $user) }}">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
@endsection
