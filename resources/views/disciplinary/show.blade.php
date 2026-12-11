@extends('layouts.app')

@section('title', 'Case '.$case->reference)

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('disciplinary.index') }}">Back to cases</a>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-2 mt-2">
        <div>
            <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $case->category->label }}</p>
            <h1 class="h2 mb-1">Case {{ $case->reference }}</h1>
        </div>
        <span class="badge text-bg-secondary fs-6">{{ str($case->status)->replace('_', ' ')->title() }}</span>
    </div>
</div>

@if ($isSafetyOnly)
    <section class="card samis-card mb-4" aria-labelledby="safety-summary">
        <div class="card-body">
            <h2 class="h5" id="safety-summary">Limited safety summary</h2>
            <dl class="row mb-0">
                <dt class="col-sm-4">Reported category</dt><dd class="col-sm-8">{{ $case->category->label }}</dd>
                <dt class="col-sm-4">Incident time</dt><dd class="col-sm-8">{{ $case->incident_at?->format('M j, Y g:i A') ?? 'Not recorded' }}</dd>
                <dt class="col-sm-4">Location</dt><dd class="col-sm-8">{{ $case->location ?: 'Not recorded' }}</dd>
                <dt class="col-sm-4">Current status</dt><dd class="col-sm-8">{{ str($case->status)->replace('_', ' ')->title() }}</dd>
            </dl>
            <p class="small samis-muted mb-0">Narrative, respondent, investigation, hearing, and decision records are restricted to other authorized roles.</p>
        </div>
    </section>
@else
    <section class="card samis-card mb-4" aria-labelledby="case-details-heading">
        <div class="card-body">
            <h2 class="h5" id="case-details-heading">Case details</h2>
            <dl class="row mb-0">
                <dt class="col-sm-4">Incident date and time</dt><dd class="col-sm-8">{{ $case->incident_at?->format('M j, Y g:i A') ?? 'Not recorded' }}</dd>
                <dt class="col-sm-4">Location</dt><dd class="col-sm-8">{{ $case->location ?: 'Not recorded' }}</dd>
                @unless ($isRespondent || $isReporter)
                    <dt class="col-sm-4">Investigator</dt><dd class="col-sm-8">{{ $case->investigator?->name ?? 'Not assigned' }}</dd>
                    <dt class="col-sm-4">Due date</dt><dd class="col-sm-8">{{ $case->due_at?->format('M j, Y') ?? 'Not set' }}</dd>
                @endunless
                <dt class="col-sm-4">Report</dt><dd class="col-sm-8 text-break">{!! nl2br(e($case->description)) !!}</dd>
            </dl>
        </div>
    </section>
@endif

@if (! $isRespondent && ! $isReporter && ! $isSafetyOnly && ($documents->isNotEmpty() || $canUploadDocuments))
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Restricted case documents</h2>
        @foreach ($documents as $document)
            <p class="border-bottom py-2">
                {{ $document->original_name }} · {{ $document->category }} · {{ number_format($document->size_bytes / 1024, 0) }} KB
                @can('download', $document)
                    · <a href="{{ route('documents.download', $document) }}">Download</a>
                @endcan
            </p>
        @endforeach
        @if ($canUploadDocuments)
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <input type="hidden" name="documentable_type" value="disciplinary_case">
                <input type="hidden" name="documentable_id" value="{{ $case->id }}">
                <div class="col-md-4"><label class="form-label" for="case-document-category">Evidence category</label><input class="form-control" id="case-document-category" name="category" maxlength="60" required></div>
                <div class="col-md-6"><label class="form-label" for="case-document-file">Restricted case file (max 10 MB)</label><input class="form-control" id="case-document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required></div>
                <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary" type="submit">Upload evidence</button></div>
            </form>
        @endif
    </div></section>
@endif

@if (! $isRespondent && ! $isReporter && ! $isSafetyOnly)
    @if ($canReview)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Initial review</h2>
                <form method="POST" action="{{ route('disciplinary.review', $case) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="review-decision">Action</label>
                        <select class="form-select" id="review-decision" name="decision" required>
                            <option value="advance">Advance to review</option>
                            <option value="dismiss">Dismiss report</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="review-comments">Internal review comments</label>
                        <textarea class="form-control" id="review-comments" name="comments" rows="2" maxlength="4000"></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Record review</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($canAssign)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Assignment</h2>
                <form method="POST" action="{{ route('disciplinary.assign', $case) }}" class="row g-3 mb-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="investigator_id">Investigator</label>
                        <select class="form-select" id="investigator_id" name="investigator_id" required>
                            <option value="">Select investigator</option>
                            @foreach ($investigators as $investigator)
                                <option value="{{ $investigator->id }}" @selected($case->assigned_investigator_id === $investigator->id)>{{ $investigator->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="due_at">Assignment due date</label>
                        <input class="form-control" id="due_at" name="due_at" type="datetime-local" value="{{ $case->due_at?->format('Y-m-d\TH:i') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="respondent_id">Respondent account (optional)</label>
                        <select class="form-select" id="respondent_id" name="respondent_id">
                            <option value="">Not assigned</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected($case->respondent_id === $student->id)>{{ $student->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-outline-primary" type="submit">Save assignment</button></div>
                </form>
                @if ($securityPersonnel->isNotEmpty())
                    <form method="POST" action="{{ route('disciplinary.assign-security', $case) }}" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="security_personnel_id">Limited safety contact</label>
                            <select class="form-select" id="security_personnel_id" name="security_personnel_id" required>
                                <option value="">Select security contact</option>
                                @foreach ($securityPersonnel as $person)
                                    <option value="{{ $person->id }}" @selected($case->assigned_security_id === $person->id)>{{ $person->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Assign safety contact</button></div>
                    </form>
                @endif
            </div>
        </section>
    @endif

    @if ($canInvestigate)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Investigation record</h2>
                <form method="POST" action="{{ route('disciplinary.investigation', $case) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label" for="entry_type">Record type</label>
                        <select class="form-select" id="entry_type" name="entry_type">
                            <option value="progress">Progress update</option>
                            <option value="awaiting_response">Request written response</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="investigation-content">Internal findings or request details</label>
                        <textarea class="form-control" id="investigation-content" name="content" rows="3" minlength="5" maxlength="8000" required></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Save investigation record</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($canManageHearing)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Hearing</h2>
                <form method="POST" action="{{ route('disciplinary.hearings.store', $case) }}" class="row g-3">
                    @csrf
                    <div class="col-md-5">
                        <label class="form-label" for="scheduled_at">Schedule date and time</label>
                        <input class="form-control" id="scheduled_at" name="scheduled_at" type="datetime-local" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="hearing-location">Location</label>
                        <input class="form-control" id="hearing-location" name="location" maxlength="255">
                    </div>
                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary" type="submit">Schedule</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($canRecordHearing)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Record hearing attendance</h2>
                <form method="POST" action="{{ route('disciplinary.hearings.update', $case) }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label" for="hearing-status">Hearing outcome</label>
                        <select class="form-select" id="hearing-status" name="status">
                            <option value="held">Held</option>
                            <option value="adjourned">Adjourned</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="attendance_notes">Attendance and record notes</label>
                        <textarea class="form-control" id="attendance_notes" name="attendance_notes" rows="2" maxlength="4000"></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-outline-primary" type="submit">Save hearing record</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($canRecommendDecision)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Committee recommendation</h2>
                <p class="samis-muted">This recommendation does not take effect until an authorized final reviewer records a decision.</p>
                <form method="POST" action="{{ route('disciplinary.decisions.store', $case) }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="proposed_outcome">Proposed outcome</label>
                        <textarea class="form-control" id="proposed_outcome" name="proposed_outcome" rows="3" minlength="3" maxlength="4000" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="reasoning">Reasoning</label>
                        <textarea class="form-control" id="reasoning" name="reasoning" rows="3" minlength="10" maxlength="8000" required></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Submit recommendation</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($pendingDecision && auth()->user()->can('finalizeDecision', $pendingDecision))
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Final decision review</h2>
                <p><strong>Committee recommendation:</strong> {{ $pendingDecision->proposed_outcome }}</p>
                <p><strong>Reasoning:</strong> {{ $pendingDecision->reasoning }}</p>
                <form method="POST" action="{{ route('disciplinary.decisions.finalize', $pendingDecision) }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label" for="final-decision">Decision</label>
                        <select class="form-select" id="final-decision" name="decision">
                            <option value="approve">Approve and close</option>
                            <option value="return">Return to committee</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="approved_outcome">Authorized outcome (required when approving)</label>
                        <textarea class="form-control" id="approved_outcome" name="approved_outcome" rows="2" maxlength="4000"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="approval_notes">Decision notes</label>
                        <textarea class="form-control" id="approval_notes" name="approval_notes" rows="2" maxlength="4000"></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Record final decision</button></div>
                </form>
            </div>
        </section>
    @endif

    @if ($isRespondent && $case->status === 'awaiting_response' && auth()->user()->can('respond', $case))
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Submit a written response</h2>
                <form method="POST" action="{{ route('disciplinary.response', $case) }}">
                    @csrf
                    <label class="form-label" for="respondent-content">Your response</label>
                    <textarea class="form-control mb-3" id="respondent-content" name="content" rows="4" minlength="5" maxlength="8000" required></textarea>
                    <button class="btn btn-primary" type="submit">Submit response</button>
                </form>
            </div>
        </section>
    @endif

    @if ($canAppeal)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Appeal this decision</h2>
                <form method="POST" action="{{ route('disciplinary.appeals.store', $case) }}">
                    @csrf
                    <label class="form-label" for="grounds">Grounds for appeal</label>
                    <textarea class="form-control mb-3" id="grounds" name="grounds" rows="4" minlength="10" maxlength="8000" required></textarea>
                    <button class="btn btn-outline-primary" type="submit">Submit appeal</button>
                </form>
            </div>
        </section>
    @endif

    @if ($canDecideAppeal && $pendingAppeal)
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Appeal review</h2>
                <p><strong>Grounds:</strong> {{ $pendingAppeal->grounds }}</p>
                <form method="POST" action="{{ route('disciplinary.appeals.update', $case) }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-4">
                        <label class="form-label" for="appeal-decision">Decision</label>
                        <select class="form-select" id="appeal-decision" name="decision">
                            <option value="uphold">Uphold original decision</option>
                            <option value="allow">Allow and return to committee</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="appeal-outcome">Reasoned outcome</label>
                        <textarea class="form-control" id="appeal-outcome" name="outcome" rows="2" minlength="5" maxlength="4000" required></textarea>
                    </div>
                    <div class="col-12"><button class="btn btn-primary" type="submit">Record appeal decision</button></div>
                </form>
            </div>
        </section>
    @endif
@endif

@if ($isRespondent && $case->decisions->isNotEmpty())
    <section class="card samis-card mb-4">
        <div class="card-body">
            <h2 class="h5">Authorized decision</h2>
            @foreach ($case->decisions as $decision)
                <p class="mb-1"><strong>Outcome:</strong> {{ $decision->approved_outcome }}</p>
                <p class="mb-0"><strong>Decision date:</strong> {{ $decision->decided_at?->format('M j, Y') ?? 'Not recorded' }}</p>
            @endforeach
        </div>
    </section>
@endif

@if (! $isRespondent && ! $isReporter && ! $isSafetyOnly)
    <section class="card samis-card mb-4">
        <div class="card-body">
            <h2 class="h5">Investigation history</h2>
            @forelse ($case->investigations as $record)
                <article class="border-bottom py-3">
                    <div class="d-flex justify-content-between gap-2">
                        <strong>{{ str($record->entry_type)->replace('_', ' ')->title() }}</strong>
                        <time class="small samis-muted" datetime="{{ $record->created_at->toIso8601String() }}">{{ $record->created_at->format('M j, Y g:i A') }}</time>
                    </div>
                    <p class="mb-1">{{ $record->content }}</p>
                    <span class="small samis-muted">Recorded by {{ $record->author->name }}</span>
                </article>
            @empty
                <p class="samis-muted mb-0">No investigation records have been added.</p>
            @endforelse
        </div>
    </section>

    <section class="card samis-card mb-4">
        <div class="card-body">
            <h2 class="h5">Hearings, decisions, and appeals</h2>
            @foreach ($case->hearings as $hearing)
                <p class="mb-2">Hearing: {{ $hearing->scheduled_at->format('M j, Y g:i A') }} · {{ str($hearing->status)->title() }} · {{ $hearing->location ?: 'Location not set' }}</p>
                @if ($hearing->attendance_notes)<p class="small samis-muted">{{ $hearing->attendance_notes }}</p>@endif
            @endforeach
            @foreach ($case->decisions as $decision)
                <article class="border-top py-3">
                    <p class="mb-1"><strong>Recommendation:</strong> {{ $decision->proposed_outcome }}</p>
                    <p class="mb-1">{{ $decision->reasoning }}</p>
                    <p class="small samis-muted mb-1">Status: {{ str($decision->approval_status)->title() }}</p>
                    @if ($decision->approved_outcome)<p class="mb-0"><strong>Authorized outcome:</strong> {{ $decision->approved_outcome }}</p>@endif
                </article>
            @endforeach
            @foreach ($case->appeals as $appeal)
                <article class="border-top py-3">
                    <p class="mb-1"><strong>Appeal:</strong> {{ $appeal->grounds }}</p>
                    <p class="mb-0">Status: {{ str($appeal->status)->title() }}@if ($appeal->outcome) · {{ $appeal->outcome }}@endif</p>
                </article>
            @endforeach
        </div>
    </section>
@endif
@endsection
