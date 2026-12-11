<?php

namespace App\Policies;

use App\Models\ScholarshipApplication;
use App\Models\User;

class ScholarshipApplicationPolicy
{
    public function view(User $user, ScholarshipApplication $application): bool
    {
        return $application->applicant_id === $user->id
            || $user->hasPermission('scholarships.review')
            || $user->hasPermission('scholarships.approve');
    }

    public function submit(User $user): bool
    {
        return $user->hasPermission('scholarships.apply');
    }

    public function review(User $user, ScholarshipApplication $application): bool
    {
        return $user->hasPermission('scholarships.review')
            && in_array($application->status, ['submitted', 'under_review'], true);
    }

    public function decide(User $user, ScholarshipApplication $application): bool
    {
        return $user->hasPermission('scholarships.approve')
            && in_array($application->status, ['under_review', 'submitted'], true);
    }
}
