<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SAMIS') · {{ config('app.name', 'SAMIS') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<nav class="navbar navbar-expand-lg samis-topbar" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">SAMIS</a>
        <button class="navbar-toggler border-light" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavigation">
            @auth
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    @can('permission', 'organisations.view')
                        <li class="nav-item"><a class="nav-link" href="{{ route('organisations.index') }}">Organisations</a></li>
                    @endcan
                    @if (auth()->user()->hasPermission('events.view') || auth()->user()->hasPermission('events.submit'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}">Events</a></li>
                    @endif
                    @if (auth()->user()->hasPermission('disciplinary.view_all')
                        || auth()->user()->hasPermission('disciplinary.view_assigned')
                        || auth()->user()->hasPermission('disciplinary.view_safety')
                        || auth()->user()->hasPermission('disciplinary.report'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('disciplinary.index') }}">Discipline</a></li>
                    @endif
                    @if (auth()->user()->hasPermission('scholarships.view')
                        || auth()->user()->hasPermission('scholarships.apply')
                        || auth()->user()->hasPermission('scholarships.create'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('scholarships.index') }}">Scholarships</a></li>
                    @endif
                    @if (auth()->user()->hasPermission('welfare.view')
                        || auth()->user()->hasPermission('welfare.assess')
                        || auth()->user()->hasPermission('welfare.request'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('welfare.index') }}">Welfare</a></li>
                    @endif
                    @if (auth()->user()->hasPermission('counselling.appointments.view')
                        || auth()->user()->hasPermission('counselling.book'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('counselling.index') }}">Counselling</a></li>
                    @endif
                    @can('permission', 'feedback.create')
                        <li class="nav-item"><a class="nav-link" href="{{ route('feedback.index') }}">Feedback</a></li>
                    @elsecan('permission', 'feedback.view')
                        <li class="nav-item"><a class="nav-link" href="{{ route('feedback.index') }}">Feedback</a></li>
                    @endcan
                    @can('permission', 'documents.upload')
                        <li class="nav-item"><a class="nav-link" href="{{ route('documents.create') }}">Documents</a></li>
                    @endcan
                    @can('permission', 'notifications.view')
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('notifications.index') }}">
                                Notifications
                                @if (auth()->user()->unreadNotifications()->count() > 0)
                                    <span class="badge text-bg-light">{{ auth()->user()->unreadNotifications()->count() }}</span>
                                @endif
                            </a>
                        </li>
                    @endcan
                    @can('permission', 'reports.view')
                        <li class="nav-item"><a class="nav-link" href="{{ route('reports.index') }}">Reports</a></li>
                    @endcan
                    @if (auth()->user()->hasPermission('counselling.appointments.view')
                        || auth()->user()->hasPermission('counselling.book'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('counselling.index') }}">Counselling</a></li>
                    @endif
                    @can('permission', 'users.view')
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.index') }}">Accounts</a></li>
                    @endcan
                    @can('permission', 'settings.manage')
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.venues.index') }}">Venues</a></li>
                    @endcan
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a class="nav-link" href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-outline-light btn-sm" type="submit">Sign out</button>
                    </form>
                </div>
            @else
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Sign in</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('register') }}">Student registration</a></li>
                </ul>
            @endauth
        </div>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" aria-labelledby="validation-heading">
            <h2 class="h6 alert-heading" id="validation-heading">Please correct the following:</h2>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
