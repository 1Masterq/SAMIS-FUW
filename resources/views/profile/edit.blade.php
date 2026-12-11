@extends('layouts.app')

@section('title', 'My profile')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <section class="card samis-card">
            <div class="card-body p-4">
                <h1 class="h3 mb-4">My profile</h1>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="name">Name</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="email">Email address</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Save profile</button>
                    <a class="btn btn-outline-secondary" href="{{ route('profile.password.edit') }}">Change password</a>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
