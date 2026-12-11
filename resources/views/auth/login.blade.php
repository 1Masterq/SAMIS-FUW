@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <section class="card samis-card">
            <div class="card-body p-4 p-md-5">
                <p class="text-uppercase small fw-semibold samis-muted mb-2">University Student Affairs</p>
                <h1 class="h3 mb-2">Sign in to SAMIS</h1>
                <p class="samis-muted mb-4">Use your university account to continue.</p>

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                        <label class="form-check-label" for="remember">Remember me on this device</label>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Sign in</button>
                </form>
                <div class="d-flex justify-content-between mt-3">
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                    <a href="{{ route('register') }}">Student registration</a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
