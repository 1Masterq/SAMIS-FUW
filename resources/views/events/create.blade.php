@extends('layouts.app')

@section('title', 'Submit event')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <section class="card samis-card"><div class="card-body p-4 p-lg-5">
            <h1 class="h3 mb-2">Submit an event</h1>
            <p class="samis-muted mb-4">Venue reservations are checked for overlapping submitted and approved events. Approval rules must be confirmed by the university.</p>
            <form method="POST" action="{{ route('events.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-8"><label class="form-label" for="title">Event title</label><input class="form-control" id="title" name="title" value="{{ old('title') }}" required></div>
                    <div class="col-md-4"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id" required><option value="">Choose</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->label }}</option>@endforeach</select></div>
                    <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="4" required>{{ old('description') }}</textarea></div>
                    <div class="col-md-6"><label class="form-label" for="organisation_id">Organisation</label><select class="form-select" id="organisation_id" name="organisation_id"><option value="">Independent event</option>@foreach ($organisations as $organisation)<option value="{{ $organisation->id }}" @selected((string) old('organisation_id') === (string) $organisation->id)>{{ $organisation->name }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="venue_id">Venue</label><select class="form-select" id="venue_id" name="venue_id"><option value="">No physical venue</option>@foreach ($venues as $venue)<option value="{{ $venue->id }}" @selected((string) old('venue_id') === (string) $venue->id)>{{ $venue->building ? $venue->building.' · ' : '' }}{{ $venue->name }}{{ $venue->capacity ? ' (capacity '.$venue->capacity.')' : '' }}</option>@endforeach</select></div>
                    <div class="col-md-6"><label class="form-label" for="starts_at">Starts</label><input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" required></div>
                    <div class="col-md-6"><label class="form-label" for="ends_at">Ends</label><input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}" required></div>
                    <div class="col-md-4"><label class="form-label" for="expected_attendance">Expected attendance</label><input class="form-control" id="expected_attendance" name="expected_attendance" type="number" min="1" value="{{ old('expected_attendance') }}"></div>
                    <div class="col-md-4"><label class="form-label" for="budget">Estimated budget</label><input class="form-control" id="budget" name="budget" type="number" min="0" step="0.01" value="{{ old('budget') }}"></div>
                    <div class="col-md-4"><label class="form-label" for="risk_level">Risk classification</label><input class="form-control" id="risk_level" name="risk_level" value="{{ old('risk_level', 'standard') }}" maxlength="32" required><div class="form-text">Classification is recorded for human review; approval rules are not inferred.</div></div>
                    <div class="col-12"><label class="form-label" for="funding_source">Funding source</label><input class="form-control" id="funding_source" name="funding_source" value="{{ old('funding_source') }}"></div>
                </div>
                <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Submit event</button><a class="btn btn-outline-secondary" href="{{ route('events.index') }}">Cancel</a></div>
            </form>
        </div></section>
    </div>
</div>
@endsection
