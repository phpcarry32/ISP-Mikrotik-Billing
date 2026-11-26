@foreach ([false, true] as $comboNavigation)
    <nav class="navbar navbar-top navbar-expand-lg isp-topbar" style="display: none;"
        @if ($comboNavigation) data-move-target="#navbarVerticalNav" data-navbar-top="combo" @endif
        aria-label="{{ __('Page navigation') }}">
        <button class="isp-icon-button isp-sidebar-toggle navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarVerticalCollapse" aria-controls="navbarVerticalCollapse" aria-expanded="false"
            aria-label="{{ __('Toggle navigation') }}">
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        @include('layouts.partials.searchbar')
        @if ($comboNavigation)
            <div class="isp-combo-menu d-none d-lg-block">@include('layouts.partials.navpanel')</div>
        @endif
        @include('layouts.partials.userpanel')
    </nav>
@endforeach
