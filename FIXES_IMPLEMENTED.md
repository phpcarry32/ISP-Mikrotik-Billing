# Fixes implemented

Date: 13 December 2026. IDs refer to `FUNCTIONAL_BUG_REPORT.md` (B), `SECURITY_AUDIT_REPORT.md` (S), `UI_UX_EVALUATION_REPORT.md` (U), `RESPONSIVE_DESIGN_REPORT.md` (R) and `DUPLICATE_AND_UNNECESSARY_FEATURES.md` (E, D, F).

## Must be done after updating

1. Back up the database.
2. `composer install` (new package versions).
3. `php artisan migrate`. **Payments through gateways and at the counter fail until this has run.** It only adds tables, columns and indexes and corrects two date columns. No rows are removed.
4. `php artisan db:seed --class=PermissionSeeder`, then give the new permissions to your roles.
5. `npm run build` (the `public/build` folder is not in Git).
6. Keep a queue worker running (`php artisan queue:work`). It retries routers that were offline when a customer paid.

## What changed, by area

| Area | Fixes | Main files |
|---|---|---|
| Payments | B01–B05, B10, S01 | `app/Services/PaymentService.php`, `app/Services/GatewayPaymentService.php`, `app/Models/PaymentIntent.php`, `app/Exceptions/DuplicatePaymentException.php`, `app/Http/Controllers/Payment/*`, `app/Filament/Pages/PayBill.php`, migration `2026_12_13_000001_harden_payment_integrity.php` |
| Monthly billing | B06–B09, B19 | `app/Http/Controllers/ScheduledTasksController.php`, `app/Support/BillingCalendar.php`, `app/Models/BillingInfo.php`, `app/Models/CollectionSummary.php`, `app/Livewire/CollectionEdit.php`, `app/Livewire/PaymentCollection.php` |
| Router connection | B04, B05, B20, B24, S04 | `app/Http/Controllers/MikrotikController.php`, `app/Services/MikrotikApiService.php`, `app/Services/MikrotikSSHService.php`, `app/Jobs/SyncCustomerRouterAccess.php` |
| Router pages and sync | B21–B23, S02 | `app/Livewire/MikrotikSync.php`, `app/Livewire/Mikrotik/*`, `app/Livewire/RouterDashboard.php` |
| Customers | B12–B18, S05, S08 | `app/Livewire/CustomerProfile.php`, `NewCustomer.php`, `EditCustomer.php`, `CustomerList.php`, `Reseller/ResellerCustomerList.php`, `app/Models/CustomersInfo.php`, `app/Rules/ValidPhoneDigits.php`, `app/Providers/AppServiceProvider.php` |
| OLT and network | B25, S09, S10 | `app/Http/Controllers/Network/*`, `app/Services/OltDrivers/*`, `resources/views/network/*` |
| Admin | B26, B27, S02, S03, S06, S07, S13–S16 | `app/Livewire/Admin/*`, `app/Livewire/MainSiteSetup.php`, `app/Http/Middleware/*`, `database/seeders/PermissionSeeder.php`, `routes/web.php`, `bootstrap/app.php` |
| Screens | U01–U11, R01–R09 | `resources/css/portal.css`, `resources/sass/_responsive-fixes.scss`, `resources/sass/guest.scss`, `resources/sass/main-site.scss`, `resources/js/form-labels.js`, `resources/views/layouts/app.blade.php`, `app/Providers/Filament/PortalPanelProvider.php`, `vite.config.js` |
| Performance | P01–P04 | `app/Livewire/CustomerList.php`, `app/Livewire/Reseller/ResellerCustomerList.php`, `app/Http/Controllers/CollectionReportController.php` |
| Packages | S12 | `composer.lock` (about 60 minor and patch updates), `public/js/filament`, `public/css/filament`, `public/fonts/filament` |
| Tests | 16 new test files | `tests/Feature/Billing`, `tests/Feature/Network`, `tests/Feature/Security`, `RouterCoreTest`, `BrokenFeatureRegressionTest`, `phpunit.xml` (more memory) |

To see every changed file: `git diff --stat 7b20968`.

## Behaviour your staff will notice

- Saving expenses, opening Profit & Loss, creating roles, SMS gateway settings and notifications now need the matching permission.
- A reseller needs `delete-customer` to delete customers.
- Entering router details for a new customer needs `mikrotik-user-create`.
- If a router refuses or is offline, suspending or changing a package stops with an error. Payments are still saved, and the router is updated later.
- Enabling a suspended customer only in Winbox no longer marks them active in billing.
- The Hotspot page no longer sends vouchers when it is opened; press the sync button.
- OLT buttons that never worked now say "not supported".
- Suspended resellers are signed out.

## Going back

- Code: `git revert` the commits after `7b20968`.
- Packages: restore the old `composer.lock` from Git, then `composer install`.
- Database: `php artisan migrate:rollback --step=1` (tested), or restore the backup.
