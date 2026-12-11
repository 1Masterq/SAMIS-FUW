<?php

namespace App\Policies;

use App\Models\DisciplinaryCase;
use App\Models\DisciplinaryDecision;
use App\Models\User;

class DisciplinaryCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('disciplinary.view_all')
            || $user->hasPermission('disciplinary.view_assigned')
            || $user->hasPermission('disciplinary.view_safety')
            || $user->hasPermission('disciplinary.report');
    }

    public function view(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.view_all')
            || ($user->hasPermission('disciplinary.view_assigned')
                && $case->assigned_investigator_id === $user->id)
            || ($user->hasPermission('disciplinary.view_safety')
                && $case->assigned_security_id === $user->id)
            || ($user->hasPermission('disciplinary.decide')
                && in_array($case->status, ['committee_review', 'decision_pending', 'appealed'], true))
            || $case->reported_by === $user->id
            || $case->respondent_id === $user->id;
    }

    public function report(User $user): bool
    {
        return $user->hasPermission('disciplinary.report');
    }

    public function review(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.assign')
            && $case->status === 'reported';
    }

    public function assign(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.assign')
            && in_array($case->status, ['under_review', 'assigned'], true);
    }

    public function investigate(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.investigate')
            && $case->assigned_investigator_id === $user->id
            && in_array($case->status, ['assigned', 'investigation_ongoing', 'awaiting_response'], true);
    }

    public function respond(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.report')
            && $case->respondent_id === $user->id
            && $case->status === 'awaiting_response';
    }

    public function manageHearing(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.assign')
            && in_array($case->status, ['investigation_ongoing', 'awaiting_response', 'hearing_scheduled'], true);
    }

    public function recordHearing(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.assign')
            && $case->status === 'hearing_scheduled';
    }

    public function recommendDecision(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.decide')
            && $case->status === 'committee_review';
    }

    public function finalizeDecision(User $user, DisciplinaryDecision $decision): bool
    {
        return $user->hasPermission('disciplinary.finalize')
            && $decision->approval_status === 'pending'
            && $decision->disciplinaryCase?->status === 'decision_pending';
    }

    public function appeal(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.appeal')
            && $case->respondent_id === $user->id
            && $case->status === 'closed'
            && ! $case->appeals()->where('status', 'pending')->exists();
    }

    public function decideAppeal(User $user, DisciplinaryCase $case): bool
    {
        return $user->hasPermission('disciplinary.appeal.manage')
            && $case->status === 'appealed'
            && $case->appeals()->where('status', 'pending')->exists();
    }
}
