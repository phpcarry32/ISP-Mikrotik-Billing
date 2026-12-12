# Final QA report

Date: 13 December 2026. Project: ISP MikroTik billing (Laravel 12.77, Livewire 4.4, Filament 5.12, PHP 8.3, MariaDB).

## Result

The main workflows now work and are covered by tests. The software is **not ready for a live server until the four steps under "Before going live" are done.** This audit does not prove that the software is free of bugs or security weaknesses.

## Before going live

1. Back up the database, then run `composer install`, `php artisan migrate` and `npm run build`. Payments fail until the migration has run.
2. Run `php artisan db:seed --class=PermissionSeeder` and review each role.
3. In `.env` set `APP_ENV=production` and `APP_DEBUG=false`. Change the Super Admin password if it is still the same as the email address. Set `memory_limit = 256M` in PHP.
4. Try one real router, one sandbox payment per gateway and one real SMS. Keep the scheduler and a queue worker running.

## Summary of the 16 requested points

1. **Architecture.** One Laravel application with four areas: public site, staff and reseller area (`billing.`), customer portal (`portal.`, Filament). Routers are reached through the RouterOS API, with SSH as the second choice. Payments pass through one service (`PaymentService`). Bills, suspensions and router sync run on a schedule.
2. **Modules inspected.** 193 features in 18 groups; see `COMPLETE_FEATURE_INVENTORY.md`.
3. **Tests executed.** 260 automated tests; 94 pages in four browser engines (Chrome at 14 sizes, the others at 2); 73 addresses as three kinds of user; customer workflows in the browser with a simulated router; page timing at 107, 507, 1,007 and 5,007 customers; parallel payments; migration up, down and up.
4. **Passed.** 255 of 260.
5. **Failed.** 0. Five are skipped: four gallery tests written for an older page, and one that only applies when registration is switched off.
6. **Bugs found.** 29 functional entries, several covering more than one fault, plus 11 interface and 9 layout problems.
7. **Bugs fixed.** All of those, with two parts only made safe: the plugin-based stock tracking and the portal plugin page are hidden or closed, not built.
8. **Remaining issues.** See "Open" in `FUNCTIONAL_BUG_REPORT.md` (O1–O8).
9. **Security.** 16 weaknesses fixed, 8 open; see `SECURITY_AUDIT_REPORT.md`. The PHP and JavaScript package audits report no known weakness.
10. **Performance.** Customer list at 5,007 customers 13.8 s → 3.7 s. No page adds queries as data grows. See `PERFORMANCE_REPORT.md`.
11. **MikroTik.** Router errors are no longer read as success. When a router refuses or is off, suspension and package changes stop and nothing changes; payments are kept and the router is updated later.
12. **Database.** Duplicate transactions and invoice numbers are now impossible by design, unless old duplicates already exist. In that case the migration writes a warning to the log, and they must be cleaned by hand.
13. **Responsive.** 29 views were too wide before, none now; see `RESPONSIVE_DESIGN_REPORT.md`.
14. **Files modified.** By area in `FIXES_IMPLEMENTED.md`; complete list with `git diff --stat 7b20968`.
15. **Not executed, and why.**
    - Real RouterOS and OLT: no test device, and production routers must not be touched. A small simulator was used for PPPoE users; firewall, hotspot and VPN commands were tested only with mocks.
    - Live or sandbox gateways and real SMS: no test accounts.
    - Online payment from the portal, hotspot vouchers and reseller commission in a browser: automated tests only.
    - Real phones, Mac and iPhone: not available.
    - Many simultaneous users: the test server handles one request at a time.
    - The real local database was only read. The new migration is **pending** there.
16. **Deployment.** See "Before going live". Also schedule a daily database backup, and repair the MySQL tools in XAMPP: `mysql.exe` is an empty file, so Restore cannot work.

## Decisions needed from the owner

| Question | Reference |
|---|---|
| Is VAT a percentage or a fixed amount? | O2 |
| Should a customer who pays only part of the bill become inactive? Should someone who paid anything this month be safe from suspension? | O3, O4 |
| Commission on the package price or on the amount paid? | O5 |
| Who may change payment gateway keys? | O6 |
| Build or remove the unfinished OLT, plugin and comment functions? | O7 |
| Remove the duplicates and unnecessary features? Nothing was removed. | `DUPLICATE_AND_UNNECESSARY_FEATURES.md` |

## Where the first brief's reports are

| Requested | File |
|---|---|
| AUDIT_REPORT.md, TEST_RESULTS.md | this file |
| BUG_REPORT.md | `FUNCTIONAL_BUG_REPORT.md` |
| SECURITY_REPORT.md | `SECURITY_AUDIT_REPORT.md` |
| PERFORMANCE_REPORT.md | `PERFORMANCE_REPORT.md` |
