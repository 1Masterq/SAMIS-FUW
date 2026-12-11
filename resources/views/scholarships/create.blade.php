@extends('layouts.app')

@section('title', 'Create scholarship opportunity')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('scholarships.index') }}">Back to opportunities</a>
    <h1 class="h2 mt-2">Create scholarship opportunity</h1>
    <p class="samis-muted">Eligibility criteria are provided by the university and are assessed by authorized reviewers.</p>
</div>

<form method="POST" action="{{ route('scholarships.store') }}" class="card samis-card">
    @csrf
    <div class="card-body">
        <div class="mb-3">
            <label class="form-label" for="title">Opportunity title</label>
            <input class="form-control" id="title" name="title" maxlength="255" value="{{ old('title') }}" required>
        </div>
        <div class="mb-3">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Select a category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4" minlength="20" maxlength="8000" required>{{ old('description') }}</textarea>
        </div>
        <div class="mb-3">
            <label class="form-label" for="eligibility_criteria">University-approved eligibility criteria</label>
            <textarea class="form-control" id="eligibility_criteria" name="eligibility_criteria" rows="4" minlength="10" maxlength="8000" required>{{ old('eligibility_criteria') }}</textarea>
            <div class="form-text">Do not publish criteria that have not been approved by the university.</div>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="award_amount">Published award amount (optional)</label>
                <input class="form-control" id="award_amount" name="award_amount" type="number" min="0" step="0.01" value="{{ old('award_amount') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="academic_session">Academic session</label>
                <input class="form-control" id="academic_session" name="academic_session" maxlength="40" value="{{ old('academic_session') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="opens_at">Applications open</label>
                <input class="form-control" id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="closes_at">Applications close</label>
                <input class="form-control" id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at') }}" required>
            </div>
        </div>
        <button class="btn btn-primary mt-4" type="submit">Save as draft</button>
    </div>
</form>
@endsection
