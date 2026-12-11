@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">Your account</p>
        <h1 class="h2 mb-0">Notifications</h1>
    </div>
    @if (auth()->user()->unreadNotifications->isNotEmpty())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            @method('PUT')
            <button class="btn btn-outline-primary" type="submit">Mark all as read</button>
        </form>
    @endif
</div>

<section class="card samis-card">
    <div class="card-body">
        @forelse ($notifications as $notification)
            <article class="border-bottom py-3 {{ $notification->read_at ? '' : 'border-start border-3 ps-3' }}">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                    <div>
                        <h2 class="h6 mb-1">{{ $notification->data['title'] ?? 'Account update' }}</h2>
                        <p class="mb-1">{{ $notification->data['message'] ?? 'There is an update for your account.' }}</p>
                        <time class="small samis-muted" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y g:i A') }}</time>
                    </div>
                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="align-self-start">
                            @csrf
                            @method('PUT')
                            <button class="btn btn-sm btn-outline-primary" type="submit">Open and mark read</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="samis-muted mb-0">You have no in-system notifications.</p>
        @endforelse
        {{ $notifications->links() }}
    </div>
</section>
@endsection
