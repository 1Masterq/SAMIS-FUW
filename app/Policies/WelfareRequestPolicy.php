<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WelfareRequest;

class WelfareRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('welfare.view')
            || $user->hasPermission('welfare.request');
    }

    public function view(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.view')
            || $welfareRequest->student_id === $user->id
            || ($user->hasPermission('welfare.assess')
                && $welfareRequest->assigned_officer_id === $user->id);
    }

    public function request(User $user): bool
    {
        return $user->hasPermission('welfare.request')
            || $user->hasPermission('welfare.assess');
    }

    public function assign(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.assess')
            && in_array($welfareRequest->status, ['submitted', 'assessing'], true);
    }

    public function assess(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.assess')
            && $welfareRequest->assigned_officer_id === $user->id
            && in_array($welfareRequest->status, ['assigned', 'assessing'], true);
    }

    public function finalize(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.finalize')
            && $welfareRequest->status === 'recommended'
            && $welfareRequest->assessments()->latest()->value('assessor_id') !== $user->id;
    }

    public function manageAssistance(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.assess')
            && $welfareRequest->assigned_officer_id === $user->id
            && in_array($welfareRequest->status, ['approved', 'assistance_in_progress', 'completed'], true);
    }

    public function confirmAssistance(User $user, WelfareRequest $welfareRequest): bool
    {
        return $welfareRequest->student_id === $user->id
            && $welfareRequest->status === 'assistance_in_progress';
    }

    public function viewNotes(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.notes.view')
            && $welfareRequest->assigned_officer_id === $user->id;
    }

    public function manageNotes(User $user, WelfareRequest $welfareRequest): bool
    {
        return $user->hasPermission('welfare.notes.manage')
            && $welfareRequest->assigned_officer_id === $user->id;
    }
}
