<?php

namespace App\Policies;

use App\Models\DisciplinaryCase;
use App\Models\Document;
use App\Models\Event;
use App\Models\Organisation;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Models\WelfareRequest;

class DocumentPolicy
{
    public function upload(User $user, string $type, int $id): bool
    {
        if (! $user->hasPermission('documents.upload')) {
            return false;
        }

        $documentable = $this->resolveDocumentable($type, $id);
        if ($documentable === null) {
            return false;
        }

        return match (true) {
            $documentable instanceof Organisation => $user->can('update', $documentable),
            $documentable instanceof Event => $documentable->created_by === $user->id
                || $user->hasPermission('events.manage'),
            $documentable instanceof ScholarshipApplication => $documentable->applicant_id === $user->id
                && $documentable->status === 'submitted',
            $documentable instanceof WelfareRequest => $documentable->student_id === $user->id
                || ($user->hasPermission('welfare.assess') && $documentable->assigned_officer_id === $user->id),
            $documentable instanceof DisciplinaryCase => $user->hasPermission('disciplinary.view_all')
                || $documentable->assigned_investigator_id === $user->id
                || ($user->hasPermission('disciplinary.decide')
                    && in_array($documentable->status, ['committee_review', 'decision_pending', 'appealed'], true)),
            default => false,
        };
    }

    public function download(User $user, Document $document): bool
    {
        $documentable = $document->documentable;

        return match (true) {
            $documentable instanceof Organisation => $user->can('view', $documentable),
            $documentable instanceof Event => $user->can('view', $documentable),
            $documentable instanceof ScholarshipApplication => $user->can('view', $documentable),
            $documentable instanceof WelfareRequest => $documentable->student_id === $user->id
                || ($user->hasPermission('welfare.assess') && $documentable->assigned_officer_id === $user->id),
            $documentable instanceof DisciplinaryCase => $user->hasPermission('disciplinary.view_all')
                || $documentable->assigned_investigator_id === $user->id
                || ($user->hasPermission('disciplinary.decide')
                    && in_array($documentable->status, ['committee_review', 'decision_pending', 'appealed'], true)),
            default => false,
        };
    }

    private function resolveDocumentable(string $type, int $id): Organisation|Event|ScholarshipApplication|WelfareRequest|DisciplinaryCase|null
    {
        return match ($type) {
            'organisation' => Organisation::query()->find($id),
            'event' => Event::query()->find($id),
            'scholarship_application' => ScholarshipApplication::query()->find($id),
            'welfare_request' => WelfareRequest::query()->find($id),
            'disciplinary_case' => DisciplinaryCase::query()->find($id),
            default => null,
        };
    }
}
