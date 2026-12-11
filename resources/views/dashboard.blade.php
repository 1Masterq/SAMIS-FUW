@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Student Affairs Management</p>
        <h1 class="h2 mb-1">Welcome, {{ $user->name }}</h1>
        <p class="samis-muted mb-0">Your account is active.</p>
    </div>
    <a class="btn btn-outline-primary" href="{{ route('profile.edit') }}">Manage profile</a>
</div>

<section class="card samis-card mb-4" aria-labelledby="account-role-heading">
    <div class="card-body">
        <h2 class="h5" id="account-role-heading">Your access</h2>
        <div class="d-flex flex-wrap gap-2">
            @forelse ($roles as $role)
                <span class="badge text-bg-secondary">{{ $role->label }}</span>
            @empty
                <p class="mb-0">No roles are assigned. Contact a system administrator.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="card samis-card" aria-labelledby="workflows-heading">
    <div class="card-body">
        <h2 class="h5" id="workflows-heading">Student Affairs services</h2>
        <p class="samis-muted mb-3">Work and services available to your role are summarized below. Confidential counselling notes and restricted case records are not included.</p>
        @if ($cards)
            <div class="row g-3">
                @foreach ($cards as $card)
                    <div class="col-sm-6 col-xl-4">
                        <a class="card samis-card h-100 text-decoration-none" href="{{ $card['url'] }}">
                            <div class="card-body">
                                <p class="small samis-muted mb-1">{{ $card['label'] }}</p>
                                <p class="display-6 fw-semibold mb-0">{{ number_format($card['value']) }}</p>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-4">
                <h3 class="h6">No workflow summaries yet</h3>
                <p class="samis-muted mb-0">Services will appear here when they are enabled for your role.</p>
            </div>
        @endif
        @if ($user->hasPermission('notifications.view'))
            <a class="btn btn-outline-primary mt-3" href="{{ route('notifications.index') }}">
                Notifications
                @if ($unreadNotificationCount > 0)
                    <span class="badge text-bg-primary">{{ $unreadNotificationCount }}</span>
                @endif
            </a>
        @endif
    </div>
</section>
@endsection
