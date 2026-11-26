@php
    $siteName = siteUrlSettings('site_name') ?: config('app.name');
    $brandLogo = \App\Support\SiteBranding::resolve('site_logo');
@endphp
<span {{ $attributes->class(['application-brand', 'application-brand-logo' => (bool) $brandLogo]) }}>
    <img class="application-brand-image" src="{{ $brandLogo ?? \App\Support\SiteBranding::asset() }}"
        alt="{{ $brandLogo ? $siteName : '' }}" width="{{ $brandLogo ? 176 : 34 }}" height="{{ $brandLogo ? 44 : 34 }}"
        onerror="this.onerror=null; this.src='{{ asset('images/site-icon.svg') }}'; this.closest('.application-brand').classList.remove('application-brand-logo');">
    <span class="application-brand-name">{{ $siteName }}</span>
</span>
