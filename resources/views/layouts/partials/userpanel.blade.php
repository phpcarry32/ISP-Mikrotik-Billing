@php
    $signedInUser = auth()->user();
    $systemUpdate = \Illuminate\Support\Facades\Cache::get('core_system_update_check');
@endphp
<div class="dropdown isp-profile ms-auto" x-data="themeToggle()">
    <button class="isp-profile-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Account menu') }}">
        <span class="isp-profile-avatar" aria-hidden="true">{{ mb_substr($signedInUser->name, 0, 1) }}</span>
        <span class="isp-profile-name">{{ $signedInUser->name }}</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-end isp-account-menu">
        <div class="isp-account-summary"><strong>{{ $signedInUser->name }}</strong><span>{{ $signedInUser->email }}</span></div>
        <a class="dropdown-item" href="{{ route('profile.show') }}" wire:navigate><i class="bi bi-person" aria-hidden="true"></i>{{ __('Profile & account') }}</a>
        @if ($signedInUser->hasAnyRole(['Super Admin', 'Admin']) && ! $signedInUser->reseller)
            <a class="dropdown-item" href="{{ route('notifications') }}" wire:navigate><i class="bi bi-bell" aria-hidden="true"></i>{{ __('Notifications') }}</a>
        @endif
        @if (hasAccess(['Super Admin'], ['site-settings', 'site-setup']))
            <a class="dropdown-item" href="{{ route('site-settings') }}" wire:navigate><i class="bi bi-sliders" aria-hidden="true"></i>{{ __('Site settings') }}</a>
        @endif
        @if (hasAccess(['Super Admin'], ['create-user', 'edit-user', 'delete-user']))
            <a class="dropdown-item" href="{{ route('admin-users') }}" wire:navigate><i class="bi bi-people" aria-hidden="true"></i>{{ __('Manage users') }}</a>
        @endif
        @if (hasAccess(['Super Admin'], ['create-user-role', 'edit-user-role', 'view-user-role', 'delete-user-role']))
            <a class="dropdown-item" href="{{ route('admin-roles') }}" wire:navigate><i class="bi bi-shield-lock" aria-hidden="true"></i>{{ __('Manage roles') }}</a>
        @endif
        @if (!empty($systemUpdate['has_update']) && $signedInUser->hasRole('Super Admin'))
            <a class="dropdown-item" href="{{ route('admin.plugins') }}" wire:navigate><i class="bi bi-arrow-up-circle" aria-hidden="true"></i>{{ __('Updates available') }}</a>
        @endif
        <button class="dropdown-item" type="button" data-bs-toggle="offcanvas" data-bs-target="#settings-offcanvas"><i class="bi bi-layout-sidebar" aria-hidden="true"></i>{{ __('Display settings') }}</button>
        <div class="isp-theme-choices" role="group" aria-label="{{ __('Appearance') }}">
            <button type="button" @click.stop="setTheme('light')" :class="{ 'active': theme === 'light' }" :aria-pressed="theme === 'light'">{{ __('Light') }}</button>
            <button type="button" @click.stop="setTheme('dark')" :class="{ 'active': theme === 'dark' }" :aria-pressed="theme === 'dark'">{{ __('Dark') }}</button>
            <button type="button" @click.stop="setTheme('auto')" :class="{ 'active': theme === 'auto' }" :aria-pressed="theme === 'auto'">{{ __('Auto') }}</button>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="isp-logout-form">
            @csrf
            <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>{{ __('Log out') }}</button>
        </form>
    </div>
</div>
