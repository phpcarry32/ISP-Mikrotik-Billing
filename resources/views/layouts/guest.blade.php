<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-lte-color-mode="off">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark" />

    <title>{{ siteUrlSettings('site_title') ?? config('app.name') }}</title>

    <x-site-favicon />

    @vite(['resources/sass/guest.scss', 'resources/js/app.js'])

    @php
        $tz = config('app.timezone', 'Asia/Dhaka');
        $phoneCountry = 'bd';
        if (class_exists('IntlTimeZone')) {
            $region = \IntlTimeZone::getRegion($tz);
            if ($region && strlen($region) === 2) {
                $phoneCountry = strtolower($region);
            }
        }
    @endphp
    <script>window.sitePhoneCountry = '{{ $phoneCountry }}';</script>

    @livewireStyles
</head>
<body class="login-page bg-body-secondary">
    {{ $slot }}
    @livewireScripts
</body>
</html>
