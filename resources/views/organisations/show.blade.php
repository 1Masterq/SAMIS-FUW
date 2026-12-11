@extends('layouts.app')

@section('title', $organisation->name)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-4">
    <div>
        <p class="text-uppercase small fw-semibold samis-muted mb-1">{{ $organisation->registration_code }} · {{ $organisation->category->label }}</p>
        <h1 class="h2 mb-2">{{ $organisation->name }}</h1>
        <span class="badge text-bg-secondary">{{ str($organisation->status)->replace('_', ' ')->title() }}</span>
    </div>
    <a class="btn btn-outline-secondary align-self-start" href="{{ route('organisations.index') }}">Back to organisations</a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Organisation profile</h2>
                <p>{{ $organisation->purpose }}</p>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Faculty</dt><dd class="col-sm-8">{{ $organisation->faculty ?: 'Not provided' }}</dd>
                    <dt class="col-sm-4">Department</dt><dd class="col-sm-8">{{ $organisation->department ?: 'Not provided' }}</dd>
                    <dt class="col-sm-4">Adviser</dt><dd class="col-sm-8">{{ $organisation->adviser_name ?: 'Not provided' }}</dd>
                    <dt class="col-sm-4">Registered</dt><dd class="col-sm-8">{{ $organisation->approved_at?->toDateString() ?: 'Pending approval' }}</dd>
                </dl>
                @can('update', $organisation)
                    <details class="mt-4">
                        <summary class="fw-semibold">Edit organisation details</summary>
                        <form class="mt-3" method="POST" action="{{ route('organisations.update', $organisation) }}">
                            @csrf
                            @method('PUT')
                            <div class="mb-3"><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" value="{{ old('name', $organisation->name) }}" required></div>
                            <div class="mb-3"><label class="form-label" for="purpose">Purpose</label><textarea class="form-control" id="purpose" name="purpose" rows="4" required>{{ old('purpose', $organisation->purpose) }}</textarea></div>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="faculty">Faculty</label><input class="form-control" id="faculty" name="faculty" value="{{ old('faculty', $organisation->faculty) }}"></div>
                                <div class="col-md-6"><label class="form-label" for="department">Department</label><input class="form-control" id="department" name="department" value="{{ old('department', $organisation->department) }}"></div>
                                <div class="col-md-6"><label class="form-label" for="adviser_name">Adviser</label><input class="form-control" id="adviser_name" name="adviser_name" value="{{ old('adviser_name', $organisation->adviser_name) }}"></div>
                            </div>
                            <button class="btn btn-primary mt-3" type="submit">Save changes</button>
                        </form>
                    </details>
                @endcan
            </div>
        </section>

        @if ($documents->isNotEmpty() || $canUploadDocuments)
            <section class="card samis-card mb-4"><div class="card-body">
                <h2 class="h5">Organisation documents</h2>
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
                        <input type="hidden" name="documentable_type" value="organisation">
                        <input type="hidden" name="documentable_id" value="{{ $organisation->id }}">
                        <div class="col-md-4"><label class="form-label" for="org-document-category">Document category</label><input class="form-control" id="org-document-category" name="category" maxlength="60" required></div>
                        <div class="col-md-6"><label class="form-label" for="org-document-file">Supporting file (max 10 MB)</label><input class="form-control" id="org-document-file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required></div>
                        <div class="col-auto d-flex align-items-end"><button class="btn btn-outline-primary" type="submit">Upload privately</button></div>
                    </form>
                @endif
            </div></section>
        @endif

        <section class="card samis-card mb-4">
            <div class="card-body">
                <h2 class="h5">Executive team</h2>
                <ul class="list-group list-group-flush">
                    @forelse ($organisation->executives as $executive)
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span>{{ $executive->user->name }} <span class="samis-muted">· {{ $executive->position }}</span></span>
                            <span class="badge text-bg-light">{{ ucfirst($executive->status) }}</span>
                        </li>
                    @empty
                        <li class="list-group-item px-0 samis-muted">No executive records have been added.</li>
                    @endforelse
                </ul>
                @can('manageExecutives', $organisation)
                    <details class="mt-3">
                        <summary class="fw-semibold">Add or update an executive</summary>
                        <form class="row g-2 mt-2" method="POST" action="{{ route('organisations.executives.store', $organisation) }}">
                            @csrf
                            <div class="col-12"><label class="form-label" for="user_id">Student account</label><select class="form-select" id="user_id" name="user_id" required><option value="">Choose a student</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }}</option>@endforeach</select></div>
                            <div class="col-md-6"><label class="form-label" for="position">Position</label><input class="form-control" id="position" name="position" maxlength="100" required></div>
                            <div class="col-md-3"><label class="form-label" for="starts_at">Term starts</label><input class="form-control" id="starts_at" name="starts_at" type="date"></div>
                            <div class="col-md-3"><label class="form-label" for="ends_at">Term ends</label><input class="form-control" id="ends_at" name="ends_at" type="date"></div>
                            <div class="col-12"><button class="btn btn-outline-primary" type="submit">Save executive</button></div>
                        </form>
                    </details>
                @endcan
            </div>
        </section>

        @if ($memberships->isNotEmpty() || $canManageMemberships)
            <section class="card samis-card mb-4">
                <div class="card-body">
                    <h2 class="h5">Membership</h2>
                    @if (auth()->user()->can('join', $organisation) && (!$userMembership || $userMembership->status === 'rejected'))
                        <form class="mb-3" method="POST" action="{{ route('organisations.memberships.store', $organisation) }}">
                            @csrf
                            <button class="btn btn-outline-primary" type="submit">Request membership</button>
                        </form>
                    @elseif ($userMembership)
                        <p class="small samis-muted">Your request status: {{ ucfirst($userMembership->status) }}</p>
                    @endif
                    @foreach ($memberships as $membership)
                        <div class="d-flex justify-content-between align-items-center border-top py-2">
                            <span>{{ $membership->user->name }} <span class="samis-muted">· {{ ucfirst($membership->status) }}</span></span>
                            @if ($membership->status === 'pending' && auth()->user()->can('manageMembership', $membership))
                                <div class="d-flex gap-2">
                                    @foreach (['active' => 'Approve', 'rejected' => 'Decline'] as $decision => $label)
                                        <form method="POST" action="{{ route('organisations.memberships.decision', [$organisation, $membership]) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="decision" value="{{ $decision }}">
                                            <button class="btn btn-sm btn-outline-primary" type="submit">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <div class="col-12 col-lg-5">
        @can('review', $organisation)
            @if (in_array($organisation->status, ['submitted', 'changes_requested'], true))
                <section class="card samis-card mb-4"><div class="card-body">
                    <h2 class="h5">Officer review</h2>
                    <form method="POST" action="{{ route('organisations.review', $organisation) }}">
                        @csrf
                        <label class="form-label" for="review-decision">Review outcome</label>
                        <select class="form-select mb-3" id="review-decision" name="decision"><option value="recommend">Recommend for Dean approval</option><option value="changes_requested">Request changes</option></select>
                        <label class="form-label" for="review-comments">Comments</label>
                        <textarea class="form-control mb-3" id="review-comments" name="comments" rows="3"></textarea>
                        <button class="btn btn-primary" type="submit">Record review</button>
                    </form>
                </div></section>
            @endif
        @endcan

        @can('approve', $organisation)
            @if ($organisation->status === 'awaiting_approval')
                <section class="card samis-card mb-4"><div class="card-body">
                    <h2 class="h5">Final decision</h2>
                    <form method="POST" action="{{ route('organisations.decision', $organisation) }}">
                        @csrf
                        <label class="form-label" for="decision">Decision</label>
                        <select class="form-select mb-3" id="decision" name="decision"><option value="approved">Approve registration</option><option value="rejected">Reject registration</option></select>
                        <label class="form-label" for="decision-comments">Decision notes</label>
                        <textarea class="form-control mb-3" id="decision-comments" name="comments" rows="3"></textarea>
                        <button class="btn btn-primary" type="submit">Save decision</button>
                    </form>
                </div></section>
            @endif
        @endcan

        @can('submitRenewal', $organisation)
            <section class="card samis-card mb-4"><div class="card-body">
                <h2 class="h5">Annual renewal</h2>
                <form method="POST" action="{{ route('organisations.renewals.store', $organisation) }}">
                    @csrf
                    <label class="form-label" for="academic_year">Academic year</label>
                    <input class="form-control mb-3" id="academic_year" name="academic_year" maxlength="32" placeholder="Use the university's academic-year format" required>
                    <button class="btn btn-outline-primary" type="submit">Submit renewal</button>
                </form>
            </div></section>
        @endcan

        @can('review', $organisation)
            @if (in_array($organisation->status, ['approved', 'suspended'], true))
                <section class="card samis-card mb-4"><div class="card-body">
                    <h2 class="h5">Organisation status</h2>
                    <form method="POST" action="{{ route('organisations.status', $organisation) }}">
                        @csrf @method('PUT')
                        <label class="form-label" for="organisation-status">Change status</label>
                        <select class="form-select mb-3" id="organisation-status" name="status"><option value="suspended">Suspend</option><option value="deregistered">Deregister</option></select>
                        <button class="btn btn-outline-danger" type="submit">Confirm status change</button>
                    </form>
                </div></section>
            @endif
        @endcan

        @if ($reviews->isNotEmpty())
            <section class="card samis-card"><div class="card-body">
                <h2 class="h5">Review history</h2>
                @foreach ($reviews as $review)
                    <article class="border-top py-2">
                        <div class="d-flex justify-content-between"><strong>{{ str($review->decision)->replace('_', ' ')->title() }}</strong><span class="small samis-muted">{{ $review->created_at->format('Y-m-d H:i') }}</span></div>
                        <p class="small samis-muted mb-1">{{ $review->stage }} · {{ $review->reviewer->name }}</p>
                        @if ($review->comments)<p class="mb-0">{{ $review->comments }}</p>@endif
                    </article>
                @endforeach
            </div></section>
        @endif
    </div>
</div>
@endsection
