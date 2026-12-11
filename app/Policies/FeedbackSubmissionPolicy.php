<?php

namespace App\Policies;

use App\Models\FeedbackSubmission;
use App\Models\User;

class FeedbackSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('feedback.view')
            || $user->hasPermission('feedback.create');
    }

    public function view(User $user, FeedbackSubmission $submission): bool
    {
        return $user->hasPermission('feedback.view')
            || ($user->hasPermission('feedback.manage') && $submission->assigned_to === $user->id)
            || ($submission->submitted_by === $user->id && ! $submission->is_anonymous);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('feedback.create');
    }

    public function manage(User $user, FeedbackSubmission $submission): bool
    {
        return $user->hasPermission('feedback.manage')
            && ($user->hasPermission('feedback.view')
                || $submission->assigned_to === $user->id
                || $submission->assigned_to === null);
    }
}
