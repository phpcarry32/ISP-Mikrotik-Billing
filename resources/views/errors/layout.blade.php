<!DOCTYPE html>
<html lang="en" data-lte-color-mode="off">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Error') – {{ config('app.name') }}</title>
    @vite(['resources/sass/guest.scss'])
</head>
<body class="login-page bg-body-secondary">
    <main class="login-box">
        <div class="login-logo">
            <a href="/">
                <b>{{ config('app.name') }}</b>
            </a>
        </div>
        <div class="card">
            <div class="card-body login-card-body text-center">
                <h1 class="display-1 fw-bold text-primary">@yield('code', '500')</h1>
                <p class="fs-4 fw-semibold">@yield('title', 'Error')</p>
                <p class="text-muted mb-4">@yield('message', 'An unexpected error occurred.')</p>
                <a href="/" class="btn btn-primary">
                    <i class="bi bi-house me-1"></i> {{ __('Go Back Home') }}
                </a>
            </div>
        </div>
    </main>
</body>
</html>
