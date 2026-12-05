@props(['title' => null, 'description' => 'Discover real customer pain points and validated SaaS opportunities with AI-powered research.'])

@php
    $contactEmail = config('admin.email', 'admin@example.com');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">

    <title>{{ $title ? $title.' · Opportunity Radar' : 'Opportunity Radar' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="site-body">
    <a class="visually-hidden-focusable skip-link" href="#mainContent">Skip to content</a>

    <nav class="navbar navbar-expand-lg site-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand site-brand" href="{{ url('/') }}">
                <span class="site-brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
                <span>Opportunity Radar</span>
            </a>

            <button class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#publicNavbar"
                    aria-controls="publicNavbar"
                    aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="publicNavbar">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ url('/') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/#features') }}">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/#how-it-works') }}">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ url('/#pricing') }}">Pricing</a></li>
                </ul>

                <div class="d-flex flex-column flex-lg-row gap-2">
                    @auth
                        @if (auth()->user()->isAdministrator())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-link site-login-link">Admin</a>
                        @else
                            <a href="{{ route('dashboard') }}" class="btn site-dashboard-btn">
                                Dashboard
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary site-cta-sm w-100">
                                Logout <i class="bi bi-box-arrow-right ms-1" aria-hidden="true"></i>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('register', ['tab' => 'login']) }}" class="btn btn-link site-login-link">Login</a>
                        <a href="{{ route('register') }}" class="btn btn-primary site-cta-sm">
                            Get Started <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    @if (isset($sidebar))
        <div class="member-shell">
            <aside class="member-sidebar">
                {{ $sidebar }}
            </aside>

            <main id="mainContent" class="member-main">
                {{ $slot }}
            </main>
        </div>
    @else
        <main id="mainContent">
            {{ $slot }}
        </main>
    @endif

    <footer class="site-footer">
        <div class="container">
            <div class="row gy-4 align-items-start">
                <div class="col-lg-5">
                    <a class="site-brand site-brand-footer" href="{{ url('/') }}">
                        <span class="site-brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
                        <span>Opportunity Radar</span>
                    </a>
                    <p class="small text-muted mt-3 mb-0">
                        AI-powered research for founders who want to solve real problems.
                    </p>
                </div>

                <div class="col-6 col-lg-2">
                    <h2 class="footer-heading">Product</h2>
                    <a href="{{ url('/#about') }}">About</a>
                    <a href="{{ url('/#features') }}">Features</a>
                    <a href="{{ url('/#pricing') }}">Pricing</a>
                    <a href="mailto:{{ $contactEmail }}">Contact</a>
                </div>

                <div class="col-6 col-lg-2">
                    <h2 class="footer-heading">Legal</h2>
                    <a href="{{ route('privacy-policy') }}">Privacy Policy</a>
                    <a href="{{ route('terms-and-conditions') }}">Terms &amp; Conditions</a>
                </div>

                <div class="col-lg-3">
                    <h2 class="footer-heading">Account</h2>
                    @auth
                        <a href="{{ route('account.show') }}">Account status</a>
                        @if (auth()->user()->isAdministrator())
                            <a href="{{ route('admin.dashboard') }}">Admin dashboard</a>
                        @else
                            <a href="{{ route('dashboard') }}">Member dashboard</a>
                            <a href="{{ route('billing') }}">Billing</a>
                        @endif
                    @else
                        <a href="{{ route('register', ['tab' => 'login']) }}">Member login</a>
                        <a href="{{ route('register') }}">Create account</a>
                        <a href="{{ route('login') }}">Admin login</a>
                    @endauth
                </div>
            </div>

            <div class="site-footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2">
                <span>&copy; {{ now()->year }} Opportunity Radar. All rights reserved.</span>
                <span>Subscriptions are activated manually by an administrator.</span>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/site.js') }}"></script>
</body>
</html>
