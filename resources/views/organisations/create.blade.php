@extends('layouts.app')

@section('title', 'Register organisation')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-9">
        <section class="card samis-card">
            <div class="card-body p-4 p-lg-5">
                <h1 class="h3 mb-2">Organisation registration</h1>
                <p class="samis-muted mb-4">Submissions are reviewed by Student Affairs and require an authorised final decision.</p>
                <form method="POST" action="{{ route('organisations.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="name">Organisation name</label>
                            <input class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="255" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Choose a category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="purpose">Objectives and purpose</label>
                            <textarea class="form-control" id="purpose" name="purpose" rows="5" maxlength="5000" required>{{ old('purpose') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="faculty">Faculty</label>
                            <input class="form-control" id="faculty" name="faculty" value="{{ old('faculty') }}" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="department">Department</label>
                            <input class="form-control" id="department" name="department" value="{{ old('department') }}" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="adviser_name">Adviser or patron</label>
                            <input class="form-control" id="adviser_name" name="adviser_name" value="{{ old('adviser_name') }}" maxlength="255">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button class="btn btn-primary" type="submit">Submit registration</button>
                        <a class="btn btn-outline-secondary" href="{{ route('organisations.index') }}">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
