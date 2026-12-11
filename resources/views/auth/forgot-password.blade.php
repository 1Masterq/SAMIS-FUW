@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <section class="card samis-card">
            <div class="card-body p-4 p-md-5">
                <h1 class="h3 mb-2">Reset your password</h1>
                <p class="samis-muted mb-4">Enter the email address associated with your account.</p>
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Request reset instructions</button>
                </form>
                <a class="d-inline-block mt-3" href="{{ route('login') }}">Back to sign in</a>
            </div>
        </section>
    </div>
</div>
@endsection
