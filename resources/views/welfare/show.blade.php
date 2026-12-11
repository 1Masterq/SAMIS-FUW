@extends('layouts.app')

@section('title', 'Welfare request '.$welfareRequest->reference)

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('welfare.index') }}">Back to welfare</a>
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mt-2">
        <div>
            <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $welfareRequest->category->label }} · {{ $welfareRequest->reference }}</p>
            <h1 class="h2 mb-1">Welfare request</h1>
            @if (auth()->user()->hasPermission('welfare.view') || $welfareRequest->assigned_officer_id === auth()->id())
                <p class="samis-muted mb-0">Student: {{ $welfareRequest->student->name }}</p>
            @endif
        </div>
        <span class="badge text-bg-secondary fs-6">{{ str($welfareRequest->status)->replace('_', ' ')->title() }}</span>
    </div>
</div>

<section class="card samis-card mb-4">
    <div class="card-body">
        <h2 class="h5">Request details</h2>
        <p><strong>Urgency:</strong> {{ str($welfareRequest->urgency)->title() }}</p>
        <p><strong>Submitted:</strong> {{ $welfareRequest->submitted_at->format('M j, Y g:i A') }}</p>
        @if ($welfareRequest->requested_amount !== null)
            <p><strong>Requested amount:</strong> {{ number_format((float) $welfareRequest->requested_amount, 2) }}</p>
        @endif
        <p class="mb-0 text-break">{!! nl2br(e($welfareRequest->description)) !!}</p>
    </div>
</section>

@if ($canAssign)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Assign welfare officer</h2>
        <form method="POST" action="{{ route('welfare.assign', $welfareRequest) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-6">
                <label class="form-label" for="officer_id">Officer</label>
                <select class="form-select" id="officer_id" name="officer_id" required>
                    <option value="">Select welfare officer</option>
                    @foreach ($officers as $officer)
                        <option value="{{ $officer->id }}" @selected($welfareRequest->assigned_officer_id === $officer->id)>{{ $officer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-primary" type="submit">Save assignment</button></div>
        </form>
    </div></section>
@endif

@if ($canAssess)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Welfare assessment</h2>
        <form method="POST" action="{{ route('welfare.assessment', $welfareRequest) }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="recommendation">Recommendation</label>
                <select class="form-select" id="recommendation" name="recommendation">
                    <option value="recommend">Recommend assistance</option>
                    <option value="do_not_recommend">Do not recommend assistance</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="recommended_amount">Recommended amount, if applicable</label>
                <input class="form-control" id="recommended_amount" name="recommended_amount" type="number" min="0" step="0.01">
            </div>
            <div class="col-12">
                <label class="form-label" for="summary">Assessment summary</label>
                <textarea class="form-control" id="summary" name="summary" rows="3" minlength="5" maxlength="6000" required></textarea>
                <div class="form-text">Visible only to the assigned welfare officer.</div>
            </div>
            <div class="col-12">
                <label class="form-label" for="confidential_note">Confidential case note, optional</label>
                <textarea class="form-control" id="confidential_note" name="confidential_note" rows="2" maxlength="8000"></textarea>
                <div class="form-text">Not visible to the student, Dean, or general system administrators.</div>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Submit assessment</button></div>
        </form>
    </div></section>
@endif

@if ($latestAssessment && $canFinalize)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Assessment recommendation</h2>
        <p><strong>Recommendation:</strong> {{ str($latestAssessment->recommendation)->replace('_', ' ')->title() }}</p>
        @if ($latestAssessment->recommended_amount !== null)
            <p class="mb-0"><strong>Recommended amount:</strong> {{ number_format((float) $latestAssessment->recommended_amount, 2) }}</p>
        @endif
    </div></section>
@endif

@if ($canFinalize)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Final decision</h2>
        <form method="POST" action="{{ route('welfare.decision', $welfareRequest) }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="decision">Decision</label>
                <select class="form-select" id="decision" name="decision">
                    <option value="approve">Approve</option>
                    <option value="reject">Reject</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="approved_amount">Approved amount (required when approving)</label>
                <input class="form-control" id="approved_amount" name="approved_amount" type="number" min="0.01" step="0.01">
            </div>
            <div class="col-12">
                <label class="form-label" for="decision_reason">Decision reason</label>
                <textarea class="form-control" id="decision_reason" name="decision_reason" rows="2" minlength="5" maxlength="4000" required>{{ old('decision_reason') }}</textarea>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Record decision</button></div>
        </form>
    </div></section>
@endif

@if ($welfareRequest->decision_reason)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Decision update</h2>
        <p class="mb-1">{{ $welfareRequest->decision_reason }}</p>
        @if ($welfareRequest->approved_amount !== null)
            <p class="mb-0"><strong>Approved amount:</strong> {{ number_format((float) $welfareRequest->approved_amount, 2) }}</p>
        @endif
    </div></section>
@endif

@if ($documents->isNotEmpty() || $canUploadDocuments)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Supporting documents</h2>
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
                <input type="hidden" name="documentable_type" value="welfare_request">
                <input type="hidden" name="documentable_id" value="{{ $welfareRequest->id }}">
                <div class="col-md-4"><label class="form-label" for="welfare-document-category">Document category</label><input class="form-control" id="welfare-document-category" name="category" maxlength="60" required></div>
                <div class="col-md-6"><label class="form-label" for="welfare-document-file">Supporting file (max 10 MB)</label><input class="form-control" id="welfare-document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required></div>
                <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary" type="submit">Upload privately</button></div>
            </form>
        @endif
    </div></section>
@endif

@if ($canManageAssistance)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Record assistance</h2>
        <form method="POST" action="{{ route('welfare.assistance.store', $welfareRequest) }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="assistance_type">Assistance type</label>
                <input class="form-control" id="assistance_type" name="assistance_type" maxlength="80" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="assistance_amount">Amount, if applicable</label>
                <input class="form-control" id="assistance_amount" name="amount" type="number" min="0" step="0.01">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="assistance_description">Description</label>
                <input class="form-control" id="assistance_description" name="description" maxlength="3000" required>
            </div>
            <div class="col-12"><button class="btn btn-outline-primary" type="submit">Record allocation</button></div>
        </form>
    </div></section>
@endif

<section class="card samis-card mb-4"><div class="card-body">
    <h2 class="h5">Assistance delivery</h2>
    @forelse ($welfareRequest->assistance as $assistance)
        <article class="border-bottom py-3">
            <p class="mb-1"><strong>{{ $assistance->assistance_type }}</strong> · {{ str($assistance->status)->title() }}</p>
            <p class="mb-1">{{ $assistance->description }}</p>
            @if ($assistance->amount !== null)<p class="mb-1"><strong>Amount:</strong> {{ number_format((float) $assistance->amount, 2) }}</p>@endif
            @if ($assistance->delivered_at)<p class="small samis-muted mb-2">Delivered {{ $assistance->delivered_at->format('M j, Y') }}</p>@endif
            @if ($canManageAssistance && $assistance->status === 'planned')
                <form method="POST" action="{{ route('welfare.assistance.delivery', [$welfareRequest, $assistance]) }}">
                    @csrf
                    @method('PUT')
                    <button class="btn btn-sm btn-outline-primary" type="submit">Mark delivered</button>
                </form>
            @elseif ($welfareRequest->student_id === auth()->id() && $assistance->status === 'delivered')
                <form method="POST" action="{{ route('welfare.assistance.receipt', [$welfareRequest, $assistance]) }}">
                    @csrf
                    @method('PUT')
                    <button class="btn btn-sm btn-outline-primary" type="submit">Confirm receipt</button>
                </form>
            @elseif ($assistance->status === 'received')
                <span class="small text-success">Receipt confirmed</span>
            @endif
        </article>
    @empty
        <p class="samis-muted mb-0">No assistance has been allocated.</p>
    @endforelse
</div></section>

@if ($canViewNotes)
    <section class="card samis-card mb-4"><div class="card-body">
        <h2 class="h5">Confidential welfare notes</h2>
        @foreach ($notes as $note)
            <article class="border-bottom py-2">
                <p class="mb-1">{{ $note->content }}</p>
                <span class="small samis-muted">{{ $note->author->name }} · {{ $note->created_at->format('M j, Y g:i A') }}</span>
            </article>
        @endforeach
        @if ($notes->isEmpty())<p class="samis-muted">No confidential notes recorded.</p>@endif
        @if ($canManageNotes)
            <form method="POST" action="{{ route('welfare.notes.store', $welfareRequest) }}" class="mt-3">
                @csrf
                <label class="form-label" for="note-content">Add confidential note</label>
                <textarea class="form-control mb-2" id="note-content" name="content" rows="3" minlength="5" maxlength="8000" required></textarea>
                <button class="btn btn-outline-secondary" type="submit">Save note</button>
            </form>
        @endif
    </div></section>
@endif

@if ($canViewPrivateAssessment)
    <section class="card samis-card"><div class="card-body">
        <h2 class="h5">Confidential assessment history</h2>
        @foreach ($welfareRequest->assessments->sortByDesc('created_at') as $assessment)
            <article class="border-bottom py-3">
                <p class="mb-1"><strong>{{ str($assessment->recommendation)->replace('_', ' ')->title() }}</strong>@if ($assessment->recommended_amount !== null) · {{ number_format((float) $assessment->recommended_amount, 2) }}@endif</p>
                <p class="mb-1">{{ $assessment->summary }}</p>
                <span class="small samis-muted">{{ $assessment->assessor->name }} · {{ $assessment->created_at->format('M j, Y g:i A') }}</span>
            </article>
        @endforeach
    </div></section>
@endif
@endsection
