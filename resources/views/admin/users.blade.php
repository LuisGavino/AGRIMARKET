@extends('layouts.admin')

@section('title', 'Users')
@section('heading', 'Manage Users')

@section('content')
<div class="stats-3 narrow">
    <x-admin.stat-card title="Total Users" :value="number_format($counts['week'])" caption="Last 7 days" />
    <x-admin.stat-card title="New Users" :value="number_format($counts['today'])" caption="Today" />
    <x-admin.stat-card title="Total Users" :value="number_format($counts['all'])" caption="All Time" />
</div>

<section class="table-card">
    <div class="toolbar toolbar--padded">
        <form method="get" action="{{ route('admin.users') }}" class="tools-r">
            <label class="search-box">
                <input type="search" name="q" value="{{ $search }}" placeholder="Search name or email">
                <x-admin.icon name="search" :size="22" />
            </label>
            <button class="filter-btn" type="submit" aria-label="Search"><x-admin.icon name="filter" :size="20" /></button>
        </form>
        <a class="btn btn--primary" href="{{ route('admin.users.create') }}">Add User</a>
    </div>

    <table class="tbl users-tbl">
        <thead>
            <tr><th>User Id</th><th>Name</th><th>Email</th><th>Order Count</th><th>Role</th><th>Action</th></tr>
        </thead>
        <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>#{{ str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->orders_count }}</td>
                    <td><span @class(['st', 'on' => $user->isAdmin(), 'off' => ! $user->isAdmin()])>{{ ucfirst($user->role) }}</span></td>
                    <td>
                        <span class="acts">
                            <a href="{{ route('admin.users.edit', $user) }}" aria-label="Edit"><x-admin.icon name="edit" :size="24" :stroke="1.5" /></a>
                            <form method="post" action="{{ route('admin.users.destroy', $user) }}"
                                  data-confirm="{{ $user->name }} ({{ $user->email }}) will be permanently deleted. This can't be undone." data-confirm-title="Delete this user?">
                                @csrf @method('DELETE')
                                <button type="submit" aria-label="Delete"><x-admin.icon name="trash" :size="24" :stroke="1.5" /></button>
                            </form>
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state :admin="true" icon="users" title="No users found" text="Try a different search term." /></td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="pager-wrap"><x-admin.pagination :paginator="$users" /></div>
</section>
@endsection
