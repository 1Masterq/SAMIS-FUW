<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\WorkflowUpdate;

class WorkflowNotifier
{
    public function send(
        ?User $recipient,
        string $title,
        string $message,
        string $url,
        string $type,
    ): void {
        if ($recipient === null) {
            return;
        }

        $recipient->notify(new WorkflowUpdate($title, $message, $url, $type));
    }

    public function sendToPermission(
        string $permission,
        string $title,
        string $message,
        string $url,
        string $type,
    ): void {
        User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->whereHas('roles.permissions', fn ($query) => $query->where('permissions.name', $permission))
            ->each(fn (User $user) => $this->send($user, $title, $message, $url, $type));
    }
}
