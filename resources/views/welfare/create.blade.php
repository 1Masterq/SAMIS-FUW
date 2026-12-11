@extends('layouts.app')

@section('title', 'Submit welfare request')

@section('content')
<div class="mb-4">
    <a class="small" href="{{ route('welfare.index') }}">Back to welfare</a>
    <h1 class="h2 mt-2">Submit welfare request</h1>
    <p class="samis-muted">Share only information relevant to the assistance you are requesting.</p>
</div>

<form method="POST" action="{{ route('welfare.store') }}" class="card samis-card">
    @csrf
    <div class="card-body">
        @if ($students->isNotEmpty())
            <div class="mb-3">
                <label class="form-label" for="student_id">Student account</label>
                <select class="form-select" id="student_id" name="student_id" required>
                    <option value="">Select a student</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>{{ $student->name }}</option>
                    @endforeach
                </select>
                @error('student_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        @endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="category_id">Support category</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">Select a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->label }}</option>
                    @endforeach
                </select>
                @error('category_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="urgency">Requested urgency</label>
                <select class="form-select" id="urgency" name="urgency" required>
                    <option value="routine" @selected(old('urgency') === 'routine')>Routine</option>
                    <option value="high" @selected(old('urgency') === 'high')>High</option>
                    <option value="urgent" @selected(old('urgency') === 'urgent')>Urgent</option>
                </select>
                <div class="form-text">Urgency helps prioritize assessment and does not guarantee immediate assistance.</div>
                @error('urgency')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="my-3">
            <label class="form-label" for="requested_amount">Requested amount, if applicable</label>
            <input class="form-control" id="requested_amount" name="requested_amount" type="number" min="0" step="0.01" value="{{ old('requested_amount') }}">
            @error('requested_amount')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-4">
            <label class="form-label" for="description">Describe the support you need</label>
            <textarea class="form-control" id="description" name="description" rows="6" minlength="20" maxlength="10000" required>{{ old('description') }}</textarea>
            @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary" type="submit">Submit confidential request</button>
    </div>
</form>
@endsection
