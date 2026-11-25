@php
    $sidebarHome = auth()->user()->hasRole('Reseller') ? route('reseller.dashboard') : route('dashboard');
@endphp
<button class="isp-sidebar-backdrop" type="button" aria-label="{{ __('Close navigation') }}" tabindex="-1"
    data-bs-toggle="collapse" data-bs-target="#navbarVerticalCollapse"></button>
<aside class="navbar navbar-vertical navbar-expand-xl app-sidebar isp-sidebar" data-bs-theme="dark"
    aria-label="{{ __('Main navigation') }}" style="display: none;">
    <div class="sidebar-brand">
        <a class="brand-link" href="{{ $sidebarHome }}" wire:navigate>
            @if (siteUrlSettings('site_icon'))
                <img class="brand-image" src="{{ site_image(siteUrlSettings('site_icon')) }}" alt="" width="34" height="34">
            @else
                <span class="isp-brand-icon"><i class="bi bi-router" aria-hidden="true"></i></span>
            @endif
            <span class="brand-text">{{ siteUrlSettings('site_name') ?? config('app.name') }}</span>
        </a>
        <button class="isp-sidebar-close" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarVerticalCollapse" aria-label="{{ __('Close navigation') }}">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <div class="collapse navbar-collapse" id="navbarVerticalCollapse">
        <div class="isp-sidebar-account">
            <span class="isp-account-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <a href="{{ route('profile.show') }}" wire:navigate>
                <span class="isp-account-name">{{ auth()->user()->name }}</span>
                <span class="isp-account-role">{{ auth()->user()->getRoleNames()->first() ?? __('Account') }}</span>
            </a>
        </div>
        <div class="sidebar-wrapper navbar-vertical-content" tabindex="-1">
            <nav aria-label="{{ __('Administration') }}">
                @include('layouts.partials.sidebarpanel')
            </nav>
        </div>
        <div class="isp-sidebar-footer">
            <a href="{{ route('profile.show') }}" wire:navigate><i class="bi bi-person-circle" aria-hidden="true"></i>{{ __('Profile') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('Log Out') }}</button>
            </form>
        </div>
    </div>
</aside>
