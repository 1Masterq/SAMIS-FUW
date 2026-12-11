@extends('layouts.app')

@section('title', 'Student registration')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-9 col-lg-6">
        <section class="card samis-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-2">Student account registration</h1>
                <p class="samis-muted mb-4">Your account will remain pending until an authorised administrator activates it.</p>
                <form method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="name">Full name</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">University email address</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="student_number">Student number</label>
                        <input class="form-control" id="student_number" name="student_number" value="{{ old('student_number') }}" autocomplete="off" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                        <div class="form-text">Use at least 12 characters with upper- and lowercase letters, a number, and a symbol.</div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirm password</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Submit registration</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
