@extends('layouts.app')

@section('title', 'Account management')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Administration</p>
        <h1 class="h2 mb-0">Account management</h1>
    </div>
    @can('permission', 'users.create')
        <a class="btn btn-primary" href="{{ route('admin.users.create') }}">Create account</a>
    @endcan
</div>

<section class="card samis-card">
    <div class="card-body">
        <form class="row g-2 mb-3" method="GET" action="{{ route('admin.users.index') }}">
            <div class="col">
                <label class="visually-hidden" for="search">Search accounts</label>
                <input class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Search name or email">
            </div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>                <tr><th scope="col">Account</th><th scope="col">Roles</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                @forelse ($users as $account)
                    <tr>
                        <td><strong>{{ $account->name }}</strong><br><span class="small samis-muted">{{ $account->email }}</span></td>
                        <td>
                            {{ $account->roles->pluck('label')->join(', ') ?: 'No roles' }}
                            @if (!$account->hasRole('system_administrator') && $account->id !== auth()->id())
                                @can('permission', 'users.assign_standard_roles')
                                    <details class="mt-2">
                                        <summary class="small">Edit roles</summary>
                                        <form method="POST" action="{{ route('admin.users.roles', $account) }}" class="mt-2">
                                            @csrf
                                            @method('PUT')
                                            @foreach ($roles as $role)
                                                @if (!in_array($role->name, ['dean_of_student_affairs', 'welfare_officer', 'counsellor', 'disciplinary_committee_member', 'assigned_investigator', 'security_personnel'], true) || auth()->user()->hasPermission('users.assign_sensitive_roles'))
                                                    <div class="form-check">
                                                        <input class="form-check-input" id="role-{{ $account->id }}-{{ $role->id }}" name="roles[]" type="checkbox" value="{{ $role->name }}" @checked($account->roles->contains('id', $role->id))>
                                                        <label class="form-check-label small" for="role-{{ $account->id }}-{{ $role->id }}">{{ $role->label }}</label>
                                                    </div>
                                                @endif
                                            @endforeach
                                            <button class="btn btn-sm btn-outline-primary mt-2" type="submit">Save roles</button>
                                        </form>
                                    </details>
                                @endcan
                            @endif
                        </td>
                        <td><span class="badge text-bg-{{ $account->status === 'active' ? 'success' : ($account->status === 'suspended' ? 'danger' : 'secondary') }}">{{ ucfirst($account->status) }}</span></td>
                        <td>
                            @if (!$account->hasRole('system_administrator') && $account->id !== auth()->id())
                                @can('permission', 'users.manage')
                                    <form method="POST" action="{{ route('admin.users.status', $account) }}" class="d-flex gap-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="visually-hidden" for="status-{{ $account->id }}">Account status for {{ $account->name }}</label>
                                        <select class="form-select form-select-sm" id="status-{{ $account->id }}" name="status">
                                            @foreach (\App\Models\User::STATUSES as $status)
                                                <option value="{{ $status }}" @selected($account->status === $status)>{{ ucfirst($status) }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                                    </form>
                                @endcan
                            @else
                                <span class="small samis-muted">Protected account</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="text-center samis-muted py-4" colspan="4">No accounts match your search.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</section>
@endsection
