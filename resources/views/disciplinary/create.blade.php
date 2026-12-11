@extends('layouts.app')

@section('title', 'Submit a disciplinary report')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('disciplinary.index') }}">Back to cases</a>
    <h1 class="h2 mt-2">Submit a disciplinary report</h1>
    <p class="samis-muted">Provide factual information. Submitting a report does not determine responsibility or impose a sanction.</p>
</div>

<div class="alert alert-warning" role="note">
    SAMIS is not an emergency response service. Contact the university's designated emergency service for immediate danger.
    Anonymous reports do not collect your account identity, but the office may be unable to ask follow-up questions or provide personal updates.
</div>

<form method="POST" action="{{ route('disciplinary.store') }}" class="card samis-card">
    @csrf
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label" for="category_id">Report category</label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Select a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->label }}</option>
                @endforeach
            </select>
            @error('category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="incident_at">Incident date and time (if known)</label>
                <input class="form-control" id="incident_at" name="incident_at" type="datetime-local" value="{{ old('incident_at') }}">
                @error('incident_at')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="location">Location (if known)</label>
                <input class="form-control" id="location" name="location" maxlength="255" value="{{ old('location') }}">
                @error('location')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="my-3">
            <label class="form-label" for="description">What happened?</label>
            <textarea class="form-control" id="description" name="description" rows="7" minlength="20" maxlength="10000" required>{{ old('description') }}</textarea>
            <div class="form-text">Avoid including unrelated sensitive personal information.</div>
            @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" id="is_anonymous_report" name="is_anonymous_report" type="checkbox" value="1" @checked(old('is_anonymous_report'))>
            <label class="form-check-label" for="is_anonymous_report">Submit anonymously</label>
        </div>
        <button class="btn btn-primary" type="submit">Submit report</button>
    </div>
</form>
@endsection
