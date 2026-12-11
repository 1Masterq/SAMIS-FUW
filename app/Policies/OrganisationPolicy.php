<?php

namespace App\Policies;

use App\Models\Organisation;
use App\Models\OrganisationMembership;
use App\Models\OrganisationRenewal;
use App\Models\User;

class OrganisationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('organisations.view')
            || $user->hasPermission('organisations.manage')
            || $user->hasPermission('organisations.manage_own');
    }

    public function view(User $user, Organisation $organisation): bool
    {
        return $user->hasPermission('organisations.view')
            || $user->hasPermission('organisations.manage')
            || $user->hasPermission('organisations.approve')
            || $organisation->created_by === $user->id
            || $this->isExecutive($user, $organisation)
            || $user->organisationsAsMember()
                ->whereKey($organisation->id)
                ->wherePivot('status', 'active')
                ->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('organisations.create')
            || $user->hasPermission('organisations.manage');
    }

    public function update(User $user, Organisation $organisation): bool
    {
        return $user->hasPermission('organisations.manage')
            || ($organisation->created_by === $user->id
                && in_array($organisation->status, ['submitted', 'changes_requested'], true))
            || ($organisation->status !== 'deregistered' && $this->isExecutive($user, $organisation));
    }

    public function review(User $user, Organisation $organisation): bool
    {
        return $user->hasPermission('organisations.manage');
    }

    public function approve(User $user, Organisation $organisation): bool
    {
        return $user->hasPermission('organisations.approve');
    }

    public function submitRenewal(User $user, Organisation $organisation): bool
    {
        return $organisation->status === 'approved'
            && ($user->hasPermission('organisations.manage') || $this->isExecutive($user, $organisation));
    }

    public function decideRenewal(User $user, OrganisationRenewal $renewal): bool
    {
        return $user->hasPermission('organisations.approve');
    }

    public function join(User $user, Organisation $organisation): bool
    {
        return $user->hasRole('student') && $organisation->status === 'approved';
    }

    public function manageMembership(User $user, OrganisationMembership $membership): bool
    {
        return $user->hasPermission('organisations.manage') || $this->isExecutive($user, $membership->organisation);
    }

    public function manageExecutives(User $user, Organisation $organisation): bool
    {
        return $user->hasPermission('organisations.manage');
    }

    private function isExecutive(User $user, Organisation $organisation): bool
    {
        return $user->organisationsAsExecutive()
            ->whereKey($organisation->id)
            ->wherePivot('status', 'active')
            ->exists();
    }
}
