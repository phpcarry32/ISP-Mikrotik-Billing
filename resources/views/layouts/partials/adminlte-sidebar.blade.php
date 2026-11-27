@php
    $sidebarHome = auth()->user()->hasRole('Reseller') ? route('reseller.dashboard') : route('dashboard');
@endphp
<button class="isp-sidebar-backdrop" type="button" aria-label="{{ __('Close navigation') }}" tabindex="-1"
    data-bs-toggle="collapse" data-bs-target="#navbarVerticalCollapse"></button>
<aside class="navbar navbar-vertical navbar-expand-xl app-sidebar isp-sidebar" data-bs-theme="dark"
    aria-label="{{ __('Main navigation') }}" style="display: none;">
    <div class="sidebar-brand">
        <a class="brand-link" href="{{ $sidebarHome }}" wire:navigate>
            <x-application-logo />
        </a>
        <button class="isp-sidebar-close" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarVerticalCollapse" aria-label="{{ __('Close navigation') }}">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <div class="collapse navbar-collapse" id="navbarVerticalCollapse">
        <div class="sidebar-wrapper navbar-vertical-content" tabindex="-1">
            <nav aria-label="{{ __('Administration') }}">
                @if (request()->is('network*'))
                    @include('layouts.partials.network-sidebar')
                @else
                    @include('layouts.partials.sidebarpanel')
                @endif
            </nav>
        </div>
    </div>
</aside>
