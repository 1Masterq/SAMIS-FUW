@extends('layouts.app')

@section('title', 'Submit feedback')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('feedback.index') }}">Back to feedback</a>
    <h1 class="h2 mt-2">Submit feedback</h1>
    <p class="samis-muted">Choose whether to associate your submission with your account. Anonymous submissions cannot receive personal follow-up.</p>
</div>

<div class="alert alert-info" role="note">Do not use anonymous feedback to request emergency help. Anonymity may limit the office's ability to investigate or respond directly.</div>

<form method="POST" action="{{ route('feedback.store') }}" class="card samis-card">
    @csrf
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="category_id">Feedback category</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->label }}</option>
                    @endforeach
                </select>
                @error('category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="urgency">Urgency</label>
                <select class="form-select" id="urgency" name="urgency">
                    <option value="routine">Routine</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
                @error('urgency')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="my-3">
            <label class="form-label" for="subject">Subject (optional)</label>
            <input class="form-control" id="subject" name="subject" maxlength="255" value="{{ old('subject') }}">
        </div>
        <div class="mb-3">
            <label class="form-label" for="message">Feedback or complaint</label>
            <textarea class="form-control" id="message" name="message" rows="7" minlength="20" maxlength="12000" required>{{ old('message') }}</textarea>
            @error('message')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="form-check mb-4">
            <input class="form-check-input" id="is_anonymous" name="is_anonymous" type="checkbox" value="1" @checked(old('is_anonymous'))>
            <label class="form-check-label" for="is_anonymous">Submit anonymously</label>
        </div>
        <button class="btn btn-primary" type="submit">Submit feedback</button>
    </div>
</form>
@endsection
