<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('events.view')
            || $user->hasPermission('events.create')
            || $user->hasPermission('events.submit');
    }

    public function view(User $user, Event $event): bool
    {
        return $user->hasPermission('events.view')
            || $event->created_by === $user->id
            || ($event->organisation !== null && $user->organisationsAsExecutive()
                ->whereKey($event->organisation_id)
                ->wherePivot('status', 'active')
                ->exists());
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('events.create') || $user->hasPermission('events.submit');
    }

    public function review(User $user, Event $event): bool
    {
        return $user->hasPermission('events.manage');
    }

    public function approve(User $user, Event $event): bool
    {
        return $user->hasPermission('events.approve');
    }

    public function complete(User $user, Event $event): bool
    {
        return $event->status === 'approved'
            && ($user->hasPermission('events.manage')
                || $event->created_by === $user->id
                || ($event->organisation !== null && $user->organisationsAsExecutive()
                    ->whereKey($event->organisation_id)
                    ->wherePivot('status', 'active')
                    ->exists()));
    }

    public function cancel(User $user, Event $event): bool
    {
        return ! in_array($event->status, ['completed', 'cancelled'], true)
            && $event->starts_at->isFuture()
            && ($user->hasPermission('events.manage')
                || $event->created_by === $user->id
                || ($event->organisation !== null && $user->organisationsAsExecutive()
                    ->whereKey($event->organisation_id)
                    ->wherePivot('status', 'active')
                    ->exists()));
    }
}
