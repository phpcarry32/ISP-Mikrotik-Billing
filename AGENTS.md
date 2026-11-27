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

## Multi-agent coordination rules (mandatory)

1. Act as lead agent. Identify the requested page, define scope, divide work into clear non-overlapping tasks.
2. Delegate independent work in parallel: UI/source inspection, business-logic review, Playwright testing.
3. Give each agent exact scope, constraints, expected result, and file ownership.
4. Never let agents edit the same files simultaneously. Coordinate shared-component changes.
5. Keep all agents focused on the requested page or issue — no unrelated work.
6. Run independent checks in parallel; perform dependent changes and live-state operations sequentially.
7. As lead, review and integrate every agent's output, resolve conflicts, and verify the complete user flow.
8. Do not claim completion based only on an agent's report — check the evidence and run final verification.
9. Use a single agent for small tasks where delegation adds unnecessary overhead.
10. If subagents are unavailable, state that clearly — never pretend multiple agents were used.

## Agent working rules (mandatory — follow for every task)

1. Work only on the page, component, or issue identified in the message, URL, or screenshot. If the target is unclear, ask one concise question instead of guessing.
2. Inspect the existing implementation and project instructions before making any change.
3. Complete the requested work on the identified page before starting unrelated work.
4. Change shared files only when necessary. Check other affected pages for regressions.
5. Preserve existing routes, permissions, validation, database relationships, billing calculations, and router integrations unless explicitly asked to change them.
6. Check both appearance and behaviour: buttons, forms, filters, calculations, commands, error handling, and navigation.
7. Before running any command, verify its purpose, working directory, arguments, and side effects. Never run unrelated or destructive commands.
8. Use Playwright with real Chrome to test the affected page on desktop (1280×800) and mobile (390×844). Inspect screenshots, console errors, and failed network requests.
9. Run relevant application tests. Fix problems caused by changes and test again.
10. Do not create live test records, process payments, delete data, deploy, or change router configurations without explicit authorisation.
11. Never claim completion based only on code changes, a successful build, or an API response. Verify the actual user flow.
12. Report what changed, what was tested, and any remaining issue or limitation. If blocked, explain the exact blocker.

Playwright credentials for billing.localhost: ask the user if unknown — do not guess.

## Customer directory

The customer list uses compact status tabs and a reseller selector. Preserve the existing filter radio IDs, export column indices and billing/modal actions. DataTables controls are moved outside the horizontal table scroll area after initialization. Clean up the table and its Livewire/event listeners before navigating away, and avoid adding duplicate initialization callbacks.
