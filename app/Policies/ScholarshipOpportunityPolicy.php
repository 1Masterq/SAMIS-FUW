<?php

namespace App\Policies;

use App\Models\ScholarshipOpportunity;
use App\Models\User;

class ScholarshipOpportunityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('scholarships.view')
            || $user->hasPermission('scholarships.apply')
            || $user->hasPermission('scholarships.create');
    }

    public function view(User $user, ScholarshipOpportunity $opportunity): bool
    {
        return $user->hasPermission('scholarships.view')
            || $user->hasPermission('scholarships.create')
            || ($user->hasPermission('scholarships.apply') && $opportunity->status === 'published');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('scholarships.create');
    }

    public function update(User $user, ScholarshipOpportunity $opportunity): bool
    {
        return $user->hasPermission('scholarships.create')
            && in_array($opportunity->status, ['draft', 'published'], true);
    }

    public function publish(User $user, ScholarshipOpportunity $opportunity): bool
    {
        return $user->hasPermission('scholarships.create')
            && $opportunity->status === 'draft';
    }
}
