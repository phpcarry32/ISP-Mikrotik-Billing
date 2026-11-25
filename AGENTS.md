# Project notes

## Admin theme source

The user identified `C:\xampp\htdocs\ISP-Mikrotik-Billing\ADMIN LTD\dist` as the local template source for the requested AdminLTE admin theme change. Use this supplied template when working on the admin theme. Its CSS and JavaScript headers identify AdminLTE v4.10.2.

The admin sidebar now uses styles extracted from this template, with the existing Laravel routes, permissions and plugin menus retained. Regenerate the extracted stylesheet with `node scripts/build-adminlte-sidebar.cjs` if the supplied template changes. The remainder of the admin theme has not been migrated.
