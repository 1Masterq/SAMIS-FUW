@extends('layouts.app')

@section('title', 'Change password')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <section class="card samis-card">
            <div class="card-body p-4">
                <h1 class="h3 mb-4">Change password</h1>
                <form method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Current password</label>
                        <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">New password</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirm new password</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Update password</button>
                    <a class="btn btn-outline-secondary" href="{{ route('profile.edit') }}">Back to profile</a>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
