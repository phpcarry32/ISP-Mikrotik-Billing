# Project notes

## Admin theme source

The user identified `C:\xampp\htdocs\ISP-Mikrotik-Billing\ADMIN LTD\dist` as the local template source for the requested AdminLTE admin theme change. Use this supplied template when working on the admin theme. Its CSS and JavaScript headers identify AdminLTE v4.10.2.

The admin sidebar now uses styles extracted from this template, with the existing Laravel routes, permissions and plugin menus retained. Regenerate the extracted stylesheet with `node scripts/build-adminlte-sidebar.cjs` if the supplied template changes. The remainder of the admin theme has not been migrated.

## Icons and branding

The protected icon catalogue is available at `/admin/icons` on the billing host. It uses the installed Bootstrap Icons font. Run `node scripts/build-icon-assets.cjs` to refresh its generated names and fallback router icon after updating Bootstrap Icons.

Use `App\Support\SiteBranding`, `<x-application-logo />` and `<x-site-favicon />` for shared branding. Uploaded logos and favicons take precedence; missing local files fall back to the supplied site icon.

`resources/sass/_adminlte-legacy-shell.scss` bridges the old `navbar-vertical` layout to the full vendored AdminLTE CSS. Its rules are scoped to the legacy sidebar, so native AdminLTE wrappers can coexist.

## Dashboard

The admin dashboard uses the supplied AdminLTE small-box/info-box/card styles and locally bundled Chart.js charts. `resources/js/dashboard.js` handles chart creation, theme updates and cleanup for Livewire navigation. Keep chart data sourced from `DashboardController` and do not add sample sales to an empty database. Customer status segments must be mutually exclusive. Recent collection details require payment-history access.

## Navigation preferences

The user wants a slim, simple header on every admin page. Keep it about 52px high, without a clock, timezone, spinning settings icon or app grid. Profile, notifications, settings and theme choices belong in the account dropdown. The sidebar keeps the brand and navigation; do not restore the duplicate account block or profile/logout footer. Page headings are plain and compact, without decorative corner images or large title cards. The header search finds authorized sidebar destinations.

## Customer directory

The customer list uses compact status tabs and a reseller selector. Preserve the existing filter radio IDs, export column indices and billing/modal actions. DataTables controls are moved outside the horizontal table scroll area after initialization. Clean up the table and its Livewire/event listeners before navigating away, and avoid adding duplicate initialization callbacks.
