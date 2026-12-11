@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <section class="card samis-card">
            <div class="card-body p-4">
                <h1 class="h3 mb-2">Create account</h1>
                <p class="samis-muted">New accounts start pending activation. Share initial credentials only through a secure channel.</p>
                <form method="POST" action="{{ route('admin.users.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="name">Full name</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="role">Initial role</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="">Select a role</option>
                            @foreach ($roles as $role)
                                @if (!in_array($role->name, ['dean_of_student_affairs', 'welfare_officer', 'counsellor', 'disciplinary_committee_member', 'assigned_investigator', 'security_personnel'], true) || auth()->user()->hasPermission('users.assign_sensitive_roles'))
                                    <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $role->label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3" id="student-number-field">
                        <label class="form-label" for="student_number">Student number <span class="samis-muted">(required for students)</span></label>
                        <input class="form-control" id="student_number" name="student_number" value="{{ old('student_number') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Initial password</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirm initial password</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Create pending account</button>
                    <a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">Cancel</a>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
