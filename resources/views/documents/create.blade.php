@extends('layouts.app')

@section('title', 'Upload a supporting document')

@section('content')
<div class="mb-4">
    <h1 class="h2">Upload a supporting document</h1>
    <p class="samis-muted">Documents are private by default and can only be downloaded through an authorized record page. Upload PDF, image, or Office files up to 10 MB.</p>
</div>

<div class="alert alert-warning" role="note">Do not upload unnecessary sensitive information. Uploaded documents are retained according to the university's records and retention policy.</div>

<form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="card samis-card">
    @csrf
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="documentable_type">Record type</label>
                <select class="form-select" id="documentable_type" name="documentable_type" required>
                    <option value="">Select a record type</option>
                    @foreach ($documentableTypes as $type)
                        <option value="{{ $type }}" @selected(old('documentable_type') === $type)>{{ str($type)->replace('_', ' ')->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="documentable_id">Record ID</label>
                <input class="form-control" id="documentable_id" name="documentable_id" type="number" min="1" value="{{ old('documentable_id') }}" required>
                <div class="form-text">The server verifies your access to this record before accepting the upload.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category">Document category</label>
                <input class="form-control" id="category" name="category" maxlength="60" value="{{ old('category') }}" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="file">File</label>
                <input class="form-control" id="file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" required>
                <div class="form-text">PDF, JPEG, PNG, WebP, DOC/DOCX, and XLS/XLSX. Maximum 10 MB.</div>
            </div>
        </div>
        <button class="btn btn-primary mt-4" type="submit">Upload privately</button>
    </div>
</form>
@endsection
