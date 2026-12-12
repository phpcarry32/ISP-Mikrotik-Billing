# Complete feature inventory

Date of inspection: 13 December 2026. Laravel 12, Livewire, Filament customer portal, MikroTik integration.

This document lists every module, page, menu entry, route, component, scheduled task, gateway, API and plugin found in the code, and grades each one. The companion file `DUPLICATE_AND_UNNECESSARY_FEATURES.md` gives a recommendation for everything graded D, E or F. Nothing was removed.

## Status after the fixes (13 December 2026)

The text below describes the state found during the inspection. Since then:

| Status | Items |
|---|---|
| Fixed and tested | E02, E05, E06, E07, E08, E09, E10, E11, E12, E13, E14, E19, F13; the open SMS Bridge pages; the open Notifications page; F03 (Pulse is now for the Super Admin only) |
| Fixed, needs one command | E15: the permissions exist after `php artisan db:seed --class=PermissionSeeder` |
| Made safe, feature still absent | E03 (page closed to everyone), E04 (buttons hidden while the plugin is not installed) |
| Still open | E01, E16, E17, E18, E20, every D item, and the other F items. They need a decision from the owner |

Details are in `FIXES_IMPLEMENTED.md`. The route list now has 212 routes instead of 218, because of E19.

## How to read it

| Class | Meaning |
|---|---|
| A | Essential: the business cannot run without it |
| B | Useful: regularly needed, but not critical |
| C | Optional: fine to keep, few people need it |
| D | Duplicate of another feature |
| E | Broken, or shows something that is not true |
| F | Unnecessary or confusing |

- The first letter is the grade. `B, E06` is a useful feature that has the open fault E06, described in "Findings".
- Users: **Staff** (admin side), **Reseller**, **Customer** (PPPoE user on the portal), **Public** (no login).
- Super Admin passes every permission check (`app/Providers/AppServiceProvider.php`, `Gate::before`), so it is not repeated in the permission column.

## Evidence and limits

- Method: source reading, `php artisan route:list` (218 routes), `php artisan schedule:list`, `migrate:status`, and scripts that compared the code with itself. No page was opened in a browser, no form was submitted, and no router or payment gateway was contacted.
- **Verified** means a read-only command confirmed the fault, such as resolving the route name or reading the table columns. **Not executed** means the conclusion comes from reading the code only.
- Other people were changing the code during the inspection. Line numbers are from the last check. If one is off by a few lines, search for the quoted name.
- Every `wire:click`, `wire:submit`, `wire:model`, `$wire`, `@this` and `entangle` in all component views was compared with the component's public methods and properties. **No call to a missing method or property was found.** The message faults below are of another kind: events that nobody listens for (E06, E07).
- All `@include`, `@extends` and `view()` targets exist, and no sidebar entry points to a missing route.

## Who can enter each area

| Area | Address | Entry rule | Code |
|---|---|---|---|
| Public website | main domain | none | `routes/web.php` |
| Staff and reseller area | `billing.` subdomain | login, verified email, at least one role or permission | `RestrictToProfileIfNoPermissions` |
| `/admin/*` | `billing.` subdomain | never a reseller; a role of Super Admin, Admin, Product Manager, Accountant or Tech, or permission `create-reseller`, `view-user` or `all-customer` | `EnsureAdminAccess` |
| `/network/*` | `billing.` subdomain | `mikrotik-setup`, never a reseller | `EnsureHasAccess` |
| `/reseller/*` | `billing.` subdomain | an active reseller account | `EnsureUserIsReseller` |
| Customer portal | `portal.` subdomain | PPPoE username and password (`ppp` guard) | `PortalPanelProvider` |

---

## 1. Dashboard and navigation

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Admin dashboard | Customer, billing and collection totals, charts, recent collections | `/dashboard`, `dashboard` | `DashboardController` | any staff; collection details need a payment-history permission | Staff | A |
| Admin sidebar | Main menu: Dashboard, Mikrotik, Customers, Finance, Admin | all pages | `layouts/partials/sidebarpanel.blade.php` | none: every entry is shown to every staff user | Staff | A, F06 |
| Reseller sidebar | Reseller menu, filtered by permission | all pages | same file, lines 1-221 | per entry | Reseller | A |
| Network sidebar | Replaces the sidebar on `/network*` | all network pages | `layouts/partials/network-sidebar.blade.php` | `mikrotik-setup` | Staff | B |
| Mobile bottom bar | Home, Collection, Customers, New Customer, Settings/Wallet | all pages | `layouts/partials/mobile-button-nav.blade.php` | reseller entries filtered, staff entries not | Staff, Reseller | B, F06 |
| Top navigation menu | Alternative menu for the Top, Combo and Double Top layouts. Lacks Network Ops, Inventory and Icons | display setting | `layouts/partials/navpanel.blade.php` | staff entries not filtered | Staff, Reseller | D12 |
| Header page search | Finds a sidebar page by name | all pages | `layouts/partials/searchbar.blade.php` | sidebar entries only | Staff, Reseller | B |
| Account menu | Profile, notifications, settings, users, roles, update notice, light/dark/auto, logout | all pages | `layouts/partials/userpanel.blade.php` | per entry | Staff, Reseller | A |
| Display settings panel | Colour scheme, right-to-left, fluid layout, menu position, sidebar style | side panel | `layouts/partials/customize.blade.php` | none | Staff, Reseller | F12 |
| Notifications page | Searchable system notification log, mark as read | `/all-notifications`, `notifications` | `Livewire/NotificationListAll` | no check in the component | Staff | B |
| Notification bell | Header dropdown, not placed on any page | none | `Livewire/NotificationList` | Super Admin, Admin | none | D18 |
| Icon catalogue | Searchable list of Bootstrap icon names | `/admin/icons`, `admin.icons` | `Admin/IconController` | admin area | Staff | F05 |

## 2. Customers

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Customer list | Status tabs, reseller filter, search, export columns | `/customers`, `customers.index`; data from `customers.data` | `Livewire/CustomerList` | `all-customer` | Staff | A, E13 |
| Edit customer window | Opens the edit form over the list | event `open-edit-customer` | `CustomerList`, `EditCustomer` | `edit-customer` | Staff | A |
| Update bill window | Changes rent, discount and dates | event `open-bill-modal` | `CustomerList::updateBill` | `update-bill` | Staff | A |
| Enable a pending or disabled customer | Re-activates the customer on the router | event `enable-customer` | `CustomerList::enableCustomer` | `enable-pending-customer` | Staff | A |
| Delete customer, single and bulk | Removes the customer | event `delete-customer` | `CustomerList::deleteCustomer` | `delete-customer` | Staff | A |
| Push customers to the router | Re-creates PPP accounts, one or all | events `push-customer`, `push-all-customers` | `CustomerList` | `push-customers` | Staff | B, E15 |
| Old "new customers" address | Same list under another address, no link | `/new/customers`, `customers-new` | `CustomerList` | `all-customer` | Staff | D02 |
| New customer wizard | Personal, package, server, official and billing steps | `/create-customer`, `new-customer` | `Livewire/NewCustomer` | `create-customer` | Staff | A |
| Edit customer page | Full edit page with ping and session reset buttons | `/customers/{id}/edit`, `customers.edit` | `Livewire/EditCustomer` | `edit-customer` | Staff | B, D09 |
| Customer profile: header and overview | Contact, package, status, totals | `/customers/{id}`, `customers.show` | `Livewire/CustomerProfile` | `all-customer`, `view-customer` or `edit-customer` | Staff, Reseller (own customers) | A, E11 |
| Profile: billing ledger | Payments with date filter | tab | same | view | same | A |
| Profile: financial chart | Billed against collected, six months | tab | `CustomerProfile::render` | view | same | E09 |
| Profile: MikroTik connection | Live session, reveal password, disconnect | tab | same | `edit-customer` or `mikrotik-user-edit` to disconnect | same | A |
| Profile: live traffic | "Current" download and upload rate, login log | tab | `customer-profile.blade.php` | view | same | E08 |
| Profile: optical | Last stored ONU signal | tab | same | view | same | C |
| Profile: diagnostics | Step-by-step check of billing, router record and ONU | button and tab | `runDiagnostics` | view | same | B |
| Profile: tickets | Ticket list and New Ticket window | tab | `submitTicket` | `edit-customer` for actions | same | B |
| Profile: equipment | Assign, return or mark damaged | tab | `saveAssignEquipment` and others | `edit-customer` or `manage-inventory` | Staff | B |
| Profile: notifications | Messages that mention this customer | tab | `render` | view | same | B |
| Profile: activity | Change log for the customer | tab | `render` | view | same | B |
| Profile: documents card | Fixed text about files that are not stored | tab | `customer-profile.blade.php` | view | same | E10 |
| Profile: record payment window | Collects a payment | window | `submitPayment` | `payment-collection` | same | B, D14 |
| Profile: change package window | Changes package, rent and router profile | window | `submitPackageChange` | `edit-customer` | same | A |
| Excel import | Imports customers, collections or a month's bills | `/import-form`, `import.form`; posts to `/import-store`, `/collection-form`, `/monthly-bill-form` | `ImportController` | per import type, never a reseller | Staff | B, F16 |
| Kick session and ping | Buttons on the edit form | `network.kick-session.fallback`, `network.ping-customer.fallback` | `NetworkDiagnosticController` | staff permission, never a reseller | Staff | B |
| Router health data | JSON answer that no page uses | `/network/router-health` | `NetworkDiagnosticController::routerHealth` | staff permission | none | F02 |
| Old customer list code | Earlier list, create, edit and delete code with no route. One method, `customerEnable`, is still used by Payment Collection | none | `CustomersController`, `views/customers.blade.php` | not applicable | none | D08 |

## 3. Billing and collection

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Payment collection | Find a customer, collect, optional SMS | `/payment-collection`, `payment-collection` | `Livewire/PaymentCollection` | `payment-collection` | Staff, Reseller | A |
| Collection edit | Correct or delete a collection | `/payment-collection-edit`, `collection-edit` | `Livewire/CollectionEdit` | `payment-collection-edit` | Staff, Reseller | A |
| Payment invoice | Printable invoice for one customer | `/payment-invoice`, `payment-invoice` | `Livewire/Payment/Invoice` | `payment-collection-invoice` | Staff, Reseller | A, E12 |
| Shared customer search box | Keyboard search used by four billing pages | partial | `livewire/partials/customer-search.blade.php` | page rule | Staff, Reseller | A |
| Payment recording service | One place that credits a payment | none | `Services/PaymentService` | caller | System | A |
| Gateway payment service | Starts and confirms online payments | none | `Services/GatewayPaymentService` | caller | System | A |

## 4. Reports

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Collections report | Filter by date and collector, export | `/collection-report`, `collection-report.index` | `CollectionReportController@index` | `payment-collection-report` | Staff, Reseller | A |
| Collection report create, view, edit, save, delete | Six registered addresses with empty code | `collection-report.create/store/show/edit/update/destroy` | `CollectionReportController` | `payment-collection-report` | Staff | E19 |
| Customer summary | Full payment history, including deleted customers | `/customer-summary`, `customer-summary` | `Livewire/CustomerSummary` | `payment-collection-report` | Staff | B |
| DIS summary | Subscriber list in the regulator's format | `/report/dis-report`, `dis-report`; data from `dis-report-table` | `Livewire/Report/DisReport` | `all-customer` | Staff | B |
| Profit and loss | Income against expenses per month | `/admin/profit-summary`, `admin.profit-summary` | `Admin/ProfitSummaryController` | Super Admin, Accountant or `view-profit-summary` | Staff | B |

## 5. Finance and inventory

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Expense management | Add, edit, delete, filter expenses; printed voucher | `/admin/expenses`, `admin.expenses` | `Livewire/Admin/ExpenseManager` | admin area; changes need Super Admin, Accountant or `manage-expenses` | Staff | A |
| Expense: commission payout | Records a payout and debits the reseller wallet | form option | `ExpenseManager::save` | same | Staff | A |
| Expense: track in inventory | Adds purchased items to stock | windows | `ExpenseManager::openTrackInventory` | same | Staff | E04 |
| Expense: open inventory manager | Link inside the stock window | button | `expense-manager.blade.php` | same | Staff | E05 |
| Inventory and assets | Item list, stock adjustment, low stock | `/admin/inventory`, `admin.inventory` | `Livewire/Admin/InventoryManager` | admin roles or `view-inventory`; changes need `manage-inventory` | Staff | B, E06 |

## 6. Resellers (admin side)

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Reseller list, create, edit, delete | Account, commission, packages, permissions, voucher rules | `/admin/resellers*`, `admin.resellers.*` | `Admin/ResellerController` | Super Admin, Admin or `create-reseller` | Staff | A, E15 |
| Adjust wallet window | Credit or debit a wallet with a reason | `admin.resellers.adjust-balance` | same | same | Staff | A |
| Wallet ledger window | Transactions with date filter | `admin.resellers.transactions` (JSON) | same | same | Staff | A |
| Reseller voucher audit | Every voucher from every reseller | `/admin/vouchers`, `admin.vouchers` | `Livewire/Admin/AdminVoucherList` | `all-customer` | Staff | B |
| Commission calculation | Commission credited when a customer pays | event `PackagePurchased` | `GenerateResellerCommission`, `ResellerCommissionService` | system | System | A |

## 7. Reseller area

| Feature | What it does | URL / route | Code | Permission | Users | Class |
|---|---|---|---|---|---|---|
| Reseller dashboard | Own customers, wallet and sales | `/reseller/dashboard`, `reseller.dashboard` | `Reseller/ResellerDashboardController` | active reseller | Reseller | A |
| Customer list | Own customers, edit and delete windows | `/reseller/customers`, `reseller.customers.index`, `.data` | `Livewire/Reseller/ResellerCustomerList` | active reseller; menu needs a customer permission | Reseller | A |
| New customer | Same wizard, fewer steps | `/reseller/customers/create` | `Livewire/NewCustomer` | `create-customer` or Reseller role | Reseller | A |
| Edit customer page | Full page with no link; the list uses a window | `/reseller/customers/{id}/edit` | `Livewire/EditCustomer` | own customer | Reseller | D09 |
| Packages | Own and assigned packages | `/reseller/packages` | `Livewire/Reseller/ResellerPackageManagement` | active reseller; menu needs `package-setup` | Reseller | A |
| Vouchers | Generate and cancel recharge vouchers | `/reseller/vouchers` | `Livewire/Reseller/ResellerVoucherManagement` | active reseller | Reseller | A |
| Wallet and earnings | Balance and transactions | `/reseller/wallet` | `Livewire/Reseller/ResellerWalletManagement` | active reseller | Reseller | A |

## 8. MikroTik

Users: staff. All pages need `mikrotik-setup` and exclude resellers (`RequiresRouterSetupAccess`).

| Feature | What it does | URL / route | Code | Class |
|---|---|---|---|---|
| Router dashboard | CPU, memory, sessions and logs per router | `/mikrotik/dashboard/{id?}` | `Livewire/RouterDashboard` | A |
| Mikrotik sync | Add, edit, delete, connect routers; sync users | `/mikrotik`, `mikrotik-sync` | `Livewire/MikrotikSync` | A |
| IP and pool | Addresses, pools, DHCP servers and networks | `/mikrotik-setup/ip` | `Livewire/Mikrotik/IpSetup` | B |
| PPPoE server | Servers, profiles, secrets, OpenVPN, active sessions | `/mikrotik-setup/pppoe` | `Livewire/Mikrotik/PppoeSetup` | A |
| RADIUS | RADIUS client entries on the router | `/mikrotik-setup/radius` | `Livewire/Mikrotik/RadiusSetup` | C |
| Firewall | Filter, NAT, mangle, address lists, rule order | `/mikrotik-setup/firewall` | `Livewire/Mikrotik/FirewallSetup` | B |
| Walled garden | Sites open to expired users; redirects expired users | `/mikrotik-setup/walled-garden` | `Livewire/Mikrotik/WalledGardenSetup` | A |
| Queues | Simple queues and queue tree | `/mikrotik-setup/queue` | `Livewire/Mikrotik/QueueSetup` | B |
| VPN server | L2TP, PPTP, SSTP | `/mikrotik-setup/vpn` | `Livewire/Mikrotik/VpnSetup` | C |
| Interfaces and VLAN | Interfaces, VLANs, bridges | `/mikrotik-setup/interface` | `Livewire/Mikrotik/InterfaceSetup` | B |
| Live traffic | Live graph per interface | `/mikrotik-setup/traffic` | `Livewire/Mikrotik/TrafficMonitor` | B |
| Router logs | Live or stored router log, clear old logs | `/mikrotik-setup/logs` (menu: Logs and Audits) | `Livewire/Mikrotik/RouterLogViewer` | B, E07 |
| Router backup and restore | Creates, downloads, restores router backups | `/mikrotik-setup/backup` | `Livewire/Mikrotik/BackupManager` | A |
| Hotspot manager | Users, sessions, profiles, vouchers, income, report | `/mikrotik-setup/hotspot-manager` | `Livewire/Mikrotik/HotspotManager` | B, E14 |
| Old hotspot address | Same page under another address, no link | `/mikrotik-setup/hotspot`, `mikrotik-hotspot-setup` | same | D01 |
| Separate OpenVPN page | No route; replaced by the PPPoE page's OpenVPN tab | none | `Livewire/Mikrotik/OvpnSetup` | D03 |
| Setup service wrapper | Passes calls to the controller; nothing uses it | none | `Services/MikrotikSetupService` | D17 |
| Router connection code | API and SSH access, shared by all of the above | none | `MikrotikController`, `MikrotikApiService`, `MikrotikSSHService` | A |

## 9. Network operations (OLT)

Users: staff with `mikrotik-setup`; never a reseller. This module was being changed during the inspection, see "Corrected during the inspection".

| Feature | What it does | URL / route | Code | Class |
|---|---|---|---|---|
| Network dashboard | OLT, PON and ONU counts, alarms, jobs | `/network`, `network.dashboard` | `Network/NetworkDashboardController` | C |
| OLT devices | Register, view, edit, delete | `/network/olts*`, `network.olts.*` | `Network/OltDeviceController` | B |
| Test connection, sync | Checks that the OLT answers. Sync reads no ports or ONUs | `network.olts.test`, `network.olts.sync` | same | C, E16 |
| PON ports | List and detail. No code creates ports | `/network/pons*` | `Network/PonPortController` | C, E16 |
| ONU list and detail | Filter by status and signal | `/network/onus*` | `Network/OnuController` | C, E16 |
| Pending registration | Links an ONU to a customer. New ONUs are never discovered | `/network/onus/pending`, `network.onus.register` | same | C, E16 |
| Signal check and reboot buttons | Answer "not supported"; nothing is sent | `network.onus.signal-check`, `network.onus.reboot` | same, `Services/OltDrivers/*` | E16 |
| Customer diagnostics | Search a customer or ONU | `/network/diagnostics` | `Network/CustomerDiagnosticsController` | C, D19 |
| Signal and alarms | Alarm list, clear an alarm. Nothing raises alarms automatically | `/network/alarms` | `Network/NetworkAlarmController` | C, E16 |
| Config and audit jobs | Log of tests and reboots | `/network/jobs` | `Network/ConfigJobController` | C |

## 10. Admin setup

Users: staff.

| Feature | What it does | URL / route | Code | Permission | Class |
|---|---|---|---|---|---|
| Address setup | Address fields, order, batch replace and merge windows | `/address`, `address-setup` | `Livewire/AddressSetup` | `address-setup`; add, edit, delete buttons need `address-setup-create/edit/delete` | A, E15 |
| Package setup | Packages, order, import from the router | `/packages`, `package-list-setup` | `Livewire/PackageListSetup` | `package-setup`; buttons need `package-setup-create/edit/delete` | A, E15 |
| Purchase requests | Leads from the website: status, notes, delete | `/admin/purchase-requests` | `Livewire/Admin/ManagePurchaseRequests` | admin area; changes need Super Admin, Admin or `manage-purchase-requests` | B |
| Customer reviews | Show, hide, edit, delete portal reviews | `/admin/reviews` | `Livewire/Admin/ManageReviews` | `all-customer` | B |
| Support tickets | Reply, change status, optional SMS | `/support-tickets`, `admin-tickets` | `Livewire/Admin/ManageTickets` | `manage-tickets` or `view-tickets` | A, E15 |
| Users | Staff accounts and their roles | `/admin-users` | `Livewire/Admin/ManageUser` | `create-user`, `edit-user` or `view-user` | A |
| Roles and permissions | Create roles, tick permissions | `/admin-roles` | `Livewire/Admin/ManageRole` | a role permission | A, F15 |
| Activity logs | Who changed what, detail window | `/admin/activity-logs` | `Livewire/Admin/ActivityLogViewer` | `all-customer` | B |
| Login logs | Staff and portal logins | `/admin/login-logs` | `Livewire/Admin/LoginLogViewer` | `all-customer` | B |
| System logs | Application log files, clear, delete | `/admin/system-logs` | `Livewire/Admin/SystemLogViewer` | `all-customer` (rule `viewLogViewer`) | B |

## 11. Site settings

One page for staff: `/site-settings`, `site-settings`, `Livewire/MainSiteSetup`, permission `site-setup`. The open tab is remembered in the browser.

| Tab or tool | What it does | Class |
|---|---|---|
| Identity | Names, logo, favicon, language, maintenance mode, portal registration switch | A |
| Theme | Portal colours and presets, reset | C |
| Contact | Address, phone, social links | B |
| Content | Every section of the public website | B |
| Billing | Customer ID and invoice prefix, logo, colour, terms, signature | A |
| Payment | Gateway keys, switch on and off, sandbox, default gateway | A, E01 |
| Security | Security options | B |
| Logs | Router log settings and a log preview | B, D15 |
| Utilities | Clear cache, storage link, cron help, database backup, download, restore | A |
| Plugins | Marketplace, ZIP, Git and Composer install, licence, updates, changelog (`Livewire/Admin/PluginManager`, permission `plugin-manager`) | B |
| Database backup download: `/system/db-backup/download/{filename}` | Super Admin only | A |
| Old settings address: `/main-site-setup` | Redirects to `/site-settings` | D16 |

## 12. SMS

| Feature | What it does | URL / route | Code | Permission | Class |
|---|---|---|---|---|---|
| Templates | Edit text, switch templates on and off | `/sms`, `sms-setup` | `Livewire/SMSSetup` | `sms-setup` | A |
| Bulk send | Send to a group or chosen customers through a queue | same | `SMSSetup::sendBulkSms` | `sms-setup` | B |
| SMS Bridge | Gateway accounts: add, test, balance, switch, delete | `/sms-bridge*`, `sms-bridge.*` | package `codepagol/sms-bridge` | **login only**, see "Access gaps" | A |
| Supported SMS gateways | ADN, Alpha SMS, Banglalink, BulkSMS, ElitBuzz, eSMS, Grameenphone, Greenweb, Infobip, MiMSMS, Robi, SMSNOC, SSL, log only | none | `vendor/codepagol/sms-bridge/src/Gateways` | none | B |
| Automatic messages | Payment, deletion and monthly bill texts, sent by billing code | none | `SMSController` | caller | A |

## 13. Online payment and gateways

| Feature | What it does | URL / route | Code | Users | Class |
|---|---|---|---|---|---|
| PayBridge payments | Starts a payment and checks it with the gateway | `payment.paybridge.callback`, `payment.success/fail/cancel/webhook` | `PayBridgePaymentController`, `GatewayPaymentService` | Customer | A, E02 |
| PayBridge gateways | bKash tokenized, bKash PWG, Nagad, Rocket, Upay, SSLCommerz, aamarPay, SurjoPay, SonaliPay, PortPay, EPS, Stripe, PayPal, Binance Pay, NOWPayments, Bangla QR. All are switched off in the inspected database | none | `vendor/codepagol/pay-bridge/src/Drivers` | Customer | B |
| Older bKash, Nagad, SSLCommerz code | Separate version of the same three gateways | `payment.bkash.*`, `payment.nagad.*`, `payment.sslcommerz.*` | `BkashPaymentController`, `NagadPaymentController`, `SslCommerzPaymentController` | Customer | D05, E02 |
| Second gateway settings page | Same settings as Site settings, Payment; no menu link | `/admin/payment-gateways`, `paybridge.admin.*` | package `codepagol/pay-bridge` | Staff | D04, E01 |
| Quick pay | Pay by customer ID, mobile or username, no login | `/quick-pay`, `quick.pay`, `quick.pay.initiate` | `QuickPayController` | Public | A |
| Repeated payment routes | Same quick pay and payment addresses on every host | `*.fallback` | same controllers | Public | D07 |
| Payment simulator | Fake checkout, local and testing environments only | `/payment/mock/submit` | `BkashPaymentController::mockSubmit` | Developer | C |
| Active gateway list | JSON list of active gateways | `/api/payment-gateways/active` | package | Public | C |
| bKash notification | Server-to-server payment notice | `POST /api/payment/bkash/ipn` | `WebhookPaymentController` | Gateway | B |
| Payment SMS receiver | Credits a payment from a forwarded SMS; needs an API token and `payment-collection` | `POST /api/payment/mfs/sms-receiver` | `WebhookPaymentController` | Staff phone | C |

## 14. Customer portal

Users: customers. Every page except login and registration needs a portal login. Code is in `app/Filament`.

| Feature | What it does | URL | Code | Class |
|---|---|---|---|---|
| Login, registration, logout | PPPoE sign-in; registration can be switched off | `/login`, `/register`, `/logout` | `Pages/Auth/Login`, `Register` | A |
| Dashboard | Package, days left, live status, review window | `/portal-dashboard` | `Pages/PortalDashboard` | A |
| Live traffic | Own live speed graph | `/live-traffic` | `Pages/LiveTraffic`, `Livewire/Portal/PortalTrafficMonitor` | B |
| Bill details | Current bill | `/bill-details` | `Pages/BillDetails` | A |
| Pay bill | Choose amount and gateway, QR support | `/pay-bill` | `Pages/PayBill` | A, E02 |
| Payments summary | Payment list with invoice view | `/payments-summary` | `Resources/PaymentSummaries` | A |
| Recharge via voucher | Menu link to the voucher page on this host | `/recharge/voucher` | `PortalVoucherController` | A, D06 |
| Support tickets | Create, edit, view, close | `/support-tickets` | `Pages/SupportTickets` | A, E07 |
| Change password | Can be switched off | `/change-password` | `Pages/ChangePassword` | A |
| Profile | Edit own details | `/profile` | `Pages/Auth/EditProfile` | B |
| Plugin manager page | Nobody can open it | `/plugin-manager-page` | `Pages/PluginManagerPage` | E03 |
| Portal widgets | Bill and data usage boxes, not used anywhere | none | `Widgets/BillSummaryWidget`, `DataUsageWidget` | F09 |
| Payment create, edit, view pages | Page classes with no route | none | `PaymentSummaries/Pages` | F10 |

## 15. Public website

| Feature | What it does | URL / route | Code | Class |
|---|---|---|---|---|
| Home page | Content from Site settings, gallery window | `/`, `welcome` | `MainSiteController@index`, `main-site.blade.php` | B, F14 |
| All packages | Package list | `/all-packages` | `MainSiteController@allPackages` | B |
| Package request window | Sends a lead to Purchase Requests | event `open-purchase-modal` | `Livewire/PackagePurchaseForm` | B |
| Contact and comment form | Saves a message that staff can never read | home page | `Livewire/CommentSubmit` | E20 |
| Comment form inside the admin area | Same form, no link | `/submit-comment`, `submit.comment` | same | D20 |
| Visitor counters | Add 2000 and 5000 to the real numbers | home page, all packages | `MainSiteController` | F07 |
| Language switch | English and Bengali | `/lang/{locale}` | `routes/web.php` | B |
| Expired customer page | Where expired users are redirected | `/warning` | `routes/web.php`, `warning.blade.php` | A |
| Voucher recharge | Redeem a voucher without login | `/recharge/voucher`, `welcome.voucher.*` | `PortalVoucherController` | A |
| Portal and billing shortcuts | Redirect to the subdomains, always over https | `/portal`, `/billing` | `routes/web.php` | B |
| Terms and privacy | Legal pages | `/terms-of-service`, `/privacy-policy` | Jetstream | B |
| Maintenance page | Shown when the site is switched off | all public addresses | `CheckSiteStatus` | B |
| Old home page template | Unused, sample text | none | `welcome.blade.php` | D11 |

## 16. Staff account and security

| Feature | What it does | URL / route | Code | Class |
|---|---|---|---|---|
| Login, logout | Staff and reseller sign-in with attempt limit | `/login`, `/logout` | Fortify | A |
| Forgot and reset password | Email link | `/forgot-password`, `/reset-password/{token}` | Fortify | A |
| Two-factor sign-in | Enable, confirm, recovery codes | `/two-factor-challenge`, `/user/two-factor-*` | Fortify | B |
| Email verification, confirm password | Standard security steps | `/email/verify*`, `/user/confirm-password` | Fortify | B |
| Staff registration | Anyone can create an account; it has no access until a role is given | `/register` | Fortify | F17 |
| My profile | Details, password, two-factor, sessions, delete account | `/user/profile`, `profile.show` | Jetstream | A, F13 |
| Older profile page | No route | none | `user_profile/index.blade.php` | D10 |
| API tokens | Create tokens. Needed only for the payment SMS receiver; no menu link | `/user/api-tokens` | Jetstream | C |
| Teams | Create teams and invite members; billing code never uses teams | `/teams/*`, `/team-invitations/*`, `/current-team` | Jetstream | F01 |

## 17. Scheduled tasks, jobs and commands

Defined in `routes/console.php`. Most of the work is in `ScheduledTasksController`.

| Task | When | What it does | Class |
|---|---|---|---|
| `create-monthly-bill` | last day of the month, 23:45 | Creates next month's bills | A |
| `monthly-bill-sms` | 1st, 10:00 | Sends bill messages | A |
| `create-alert` | daily, 08:00 | Warns customers before expiry | A |
| `user-disable` | daily, 08:30 | Disables expired customers on the router | A |
| `mikrotik-all-sync` | daily, 00:00 | Copies users from routers | A |
| `poll-router-logs` | every minute | Stores router logs, only when switched on | B |
| `expire-realtime-hotspot-users` | every minute | Ends expired hotspot vouchers | A |
| `prune-old-logs` | daily, 04:00 | Deletes old router logs | B |
| `inspire` | daily, 00:00 | Prints a quotation; a Laravel example | F04 |
| `network:poll-signals` command | never scheduled | Meant to read ONU signals | E16 |
| `plugin:install`, `plugin:list`, `plugin:make` commands | by hand | Plugin developer tools | C |
| `SendBulkSmsJob` | queue | Bulk SMS | B |
| `SyncCustomerRouterAccess` | queue | Applies a payment to the router, with retries | A |

A queue worker must be running (`QUEUE_CONNECTION=database`). Without one, queued messages and router retries wait.

## 18. Plugins and technical tools

| Feature | What it does | Where | Class |
|---|---|---|---|
| Plugin loader | Finds and starts plugins | `Support/PluginManager`, `PluginServiceProvider`, `config/plugins.php` | B |
| Plugin menu support | Adds plugin entries to the menus | `Support/PluginNav`, `plugin-sidebar-items`, `plugin-navbar-*` | B |
| Plugin events | Meant to let plugins react to payments and customer changes | `Support/Hooks` | E17 |
| OLT Manager plugin | Description and main file only; the rest is missing | `plugins/olt-manager` | E18 |
| Inventory Manager plugin | Offered in the marketplace, not installed. Expenses expects it (E04) | `marketplace.json` | C |
| Pulse | Server performance page; no menu link | `/pulse` | F03 |
| Health check | Answers "up" for monitoring | `/up` | C |
| Framework routes | Debugbar, error solutions, Livewire, Filament, storage, Sanctum. The first two are development tools | `_debugbar/*`, `livewire-*`, `filament/*`, `storage/*`, `sanctum/*`, `/api/user` | C |
| Telescope remains | Provider for a package that is not installed | `app/Providers/TelescopeServiceProvider.php` | F18 |
| Unused packages | Pennant, Scout, Socialite and Backup Server have no use in `app/` | `composer.json` | F19 |
| Unused view components | Empty or uncalled components | `resources/views/components` | F08 |
| Unused model and views | No table or no caller | `app/Models/InternetUsers.php`, two views | F11 |
| Two nearly identical form components | Form fields on the customer and role forms | `components/mikrotik/form-group`, `form-input` | D13 |

---

## Findings: broken or untrue (E)

Paths: controllers are in `app/Http/Controllers/Payment/` unless another folder is given.

| ID | Problem | Evidence | Checked |
|---|---|---|---|
| E01 | Saving gateway settings needs the role `admin` in small letters, but the role is called `Admin`. An Admin, or staff with only `site-setup`, can open the Payment tab but is refused when saving | `config/payment.php:193`; form at `resources/views/livewire/main-site-setup.blade.php:1781` | Not executed |
| E02 | After a successful payment the customer is sent to `filament.portal.pages.dashboard`, which does not exist. The real name is `filament.portal.pages.portal-dashboard`. The payment is already saved, but the customer sees a server error or a "payment failed" message and may pay twice | `BkashPaymentController.php:191,202,236`; `NagadPaymentController.php:248,255`; `SslCommerzPaymentController.php:282,310`; `PayBridgePaymentController.php:135` | Route verified missing. Payment not executed |
| E03 | The portal's plugin manager page can be opened by nobody, and its code uses a Filament class that no longer exists | `app/Filament/Pages/PluginManagerPage.php:11,405` | Class verified missing |
| E04 | "Track in Inventory" needs a plugin that is not installed and a missing table, `inventory_categories`. The window fails when opened | `app/Livewire/Admin/ExpenseManager.php:451`, then `478,500,532,564` | Class and table verified missing. Click not executed |
| E05 | "Open Inventory Manager" uses a route that does not exist. The built-in page is `admin.inventory` | `resources/views/livewire/admin/expense-manager.blade.php:907` | Route verified missing |
| E06 | Two pages send an `alert` event that nothing listens for. Users get no success or failure message, including "Payment failed" and "Disconnect failed" | `app/Livewire/CustomerProfile.php:169,181,184,252,256,298,439,444,558,587,598`; `app/Livewire/Admin/InventoryManager.php:152,169,211,222,227` | No listener in `resources/`; not executed |
| E07 | Same fault with a `notify` event: ticket created, updated or closed, and logs cleared | `app/Filament/Pages/SupportTickets.php:129,171,192`; `app/Livewire/Mikrotik/RouterLogViewer.php:83` | No listener in `resources/`; not executed |
| E08 | The Traffic tab always shows 0.00 Mbps. No code sets `rx_rate` or `tx_rate` | `resources/views/livewire/customer-profile.blade.php:641,650` | Not executed |
| E09 | The financial chart is not real data. Months are always July to December, and billed is the current rent repeated | `app/Livewire/CustomerProfile.php:655-664` | Not executed |
| E10 | Fixed text claims that a registration form is "Verified on file" and an ID photo is "Stored encrypted" for every customer. No such files are stored. The Notifications tab likewise always says "Test Messages Suppressed" | `customer-profile.blade.php:1062,1069,1009` | Not executed |
| E11 | Package name and speed are blank or "N/A", because the fields are called `plan_label`, `package` and `speed`, not `name` and `bandwidth` | `customer-profile.blade.php:92,218,356,643,652,1323` | Columns verified missing |
| E12 | The invoice always shows the current month as the billing month. The field `billing_month` does not exist | `resources/views/livewire/payment/invoice.blade.php:118` | Column verified missing |
| E13 | The reseller badge in the customer list is empty. Resellers have `company` and a linked user, not `name` | `app/Livewire/CustomerList.php:134` | Column verified missing |
| E14 | Choosing a hotspot package clears the time limit instead of filling it. Packages have no `validity` field | `app/Livewire/Mikrotik/HotspotManager.php:1134` | Column verified missing |
| E15 | These permissions are checked but cannot be given to anyone, because neither the database nor the seeder contains them: `address-setup-create/edit/delete`, `package-setup-create/edit/delete`, `create-reseller`, `manage-tickets`, `view-tickets`, `push-customers`, `view-user-role`. Support Tickets, for example, opens only for a Super Admin | `resources/views/livewire/address-setup.blade.php:12,219,225`; `package-list-setup.blade.php:12,222,227`; `app/Livewire/PackageListSetup.php:107,234`; `app/Http/Controllers/Admin/ResellerController.php:38`; `app/Livewire/Admin/ManageTickets.php:39`; `app/Livewire/CustomerList.php:269`; `app/Livewire/Admin/ManageRole.php:39` | Compared with the `permissions` table and `database/seeders` |
| E16 | The OLT module cannot read ports, ONUs or signals, discover new ONUs, or reboot one. The screens say so, but the functions are unfinished. The polling command is never scheduled, so no automatic alarms appear | `app/Services/OltDrivers/GenericSnmpDriver.php:88-108`; `app/Console/Commands/PollOltSignalsCommand.php:14` | Not executed |
| E17 | Plugins are told they can react to payments, new customers and more, but the application never sends those events. Only menu and page-layout hooks work | `app/Support/Hooks.php:68` has no caller; promised in `PLUGIN_DEVELOPMENT.md:329,563-565` | Verified by search |
| E18 | The OLT Manager plugin loads, but its pages, widgets, models and services are missing | `plugins/olt-manager/Plugin.php:50,51,64,76,77,146,181,216`; the folder holds two files | Classes verified missing |
| E19 | Six collection report addresses open a blank page or do nothing | `app/Http/Controllers/CollectionReportController.php:144-184`; `routes/web.php:135` | Not executed |
| E20 | Messages from the website's comment form are saved, but no page shows them | `app/Livewire/CommentSubmit.php:58`; no other use of `CommentList` | Verified by search |

## Findings: duplicate (D)

| ID | Duplicate | Keeps working through | Evidence |
|---|---|---|---|
| D01 | `/mikrotik-setup/hotspot` | `/mikrotik-setup/hotspot-manager` | `routes/web.php`, both use `HotspotManager` |
| D02 | `/new/customers` | `/customers` | `routes/web.php`, both use `CustomerList` |
| D03 | Separate OpenVPN component | OpenVPN tab of the PPPoE page | `app/Livewire/Mikrotik/OvpnSetup.php` has no route; `PppoeSetup::loadOvpn`, `saveOvpn` |
| D04 | `/admin/payment-gateways` page | Site settings, Payment | route `paybridge.admin.index` has no link |
| D05 | Older bKash, Nagad and SSLCommerz controllers | PayBridge drivers | `app/Filament/Pages/PayBill.php:164-176` uses them only as a fallback |
| D06 | Voucher page on two hosts | either host, same controller | `welcome.voucher.*` and `portal.voucher.*` |
| D07 | `*.fallback` quick pay and payment routes | portal routes | end of `routes/web.php` |
| D08 | `customers.blade.php` and all of `CustomersController` except `customerEnable` | `CustomerList` | no route; the view calls missing routes at lines 387, 425, 514. `customerEnable` is in use at `app/Livewire/PaymentCollection.php:213` |
| D09 | Full-page customer edit | edit window in the lists | `reseller.customers.edit` has no link; `customers.edit` is linked only from `customer-profile.blade.php:53` |
| D10 | `user_profile/index.blade.php` | `/user/profile` | no controller; missing routes at lines 61, 65, 131, 182, 248 |
| D11 | `welcome.blade.php` | `main-site.blade.php` | no `view('welcome')` call |
| D12 | `navigation-menu` and `layouts/partials/navbar` (unused), `navpanel` (top menu) | sidebar | missing routes in `navigation-menu.blade.php:20,64,68` |
| D13 | `form-group` and `form-input` components | either one | nearly identical; `form-group.blade.php:135` names a missing class, `App\Models\Product` |
| D14 | Record payment on the profile and on Payment Collection | both use `PaymentService` | `CustomerProfile::submitPayment`, `PaymentCollection` |
| D15 | Router log preview in Site settings | Router Logs page | Logs tab of `main-site-setup.blade.php` |
| D16 | `/main-site-setup` | `/site-settings` | `routes/web.php`, redirect |
| D17 | `MikrotikSetupService` | `MikrotikController` | no caller |
| D18 | `NotificationList` bell | Notifications page | the component is on no page |
| D19 | Customer diagnostics in the network module | Diagnostics on the customer profile, ping on the edit form | `CustomerDiagnosticsController`, `CustomerProfile::runDiagnostics` |
| D20 | `/submit-comment` | form on the home page | `routes/web.php` |

## Findings: unnecessary or confusing (F)

All are from reading the code; not executed.

| ID | Item | Evidence |
|---|---|---|
| F01 | Teams | `config/jetstream.php:64`; linked only from the unused `navigation-menu` |
| F02 | Router health address that nothing calls | `NetworkDiagnosticController::routerHealth` |
| F03 | Pulse page. No `viewPulse` rule is defined, so it opens only in local development | `/pulse`; no `viewPulse` in `app/` |
| F04 | Daily `inspire` task | `routes/console.php:48-50` |
| F05 | Icon catalogue in the admin menu; a developer tool | `sidebarpanel.blade.php:617` |
| F06 | Staff see every menu entry and are refused when they click one they may not use | `sidebarpanel.blade.php:222-700` has no permission check; `mobile-button-nav.blade.php:55-93` |
| F07 | Visitor counters start at 2000 and 5000 | `app/Http/Controllers/MainSiteController.php:34-35,57-58` |
| F08 | Three empty component files and unused Jetstream pieces | `components/admin/⚡manage-purchase-requests`, `components/mikrotik/⚡backup-manager`, `⚡walled-garden-setup`; `banner`, `button`, `dropdown`, `dropdown-link`, `responsive-nav-link`, `welcome`, `mikrotik/dashboard-card` |
| F09 | Two portal widgets never shown. One reads `total_due_amount`, which does not exist | `app/Filament/Widgets/BillSummaryWidget.php`, `DataUsageWidget.php` |
| F10 | Create, edit and view pages of payment summaries | `PaymentSummaryResource::getPages` registers only the list |
| F11 | `InternetUsers` model without a table; `mikrotik/ppp-secrets` and `filament/application-logo` views without a caller | `app/Models/InternetUsers.php` |
| F12 | Menu position, sidebar style and right-to-left switches, which offer layouts outside the agreed slim design | `layouts/partials/customize.blade.php:60-108` |
| F13 | Social icons on the staff profile that lead nowhere | `resources/views/profile/show.blade.php:31-34` |
| F14 | Invented testimonials appear until real ones are entered; some links lead nowhere | `resources/views/main-site.blade.php:867-900` |
| F15 | About 36 permissions can be ticked but control nothing, for example `payment-delete`, `disable-customer`, `delete-mikrotik`, `create-product` | all permission checks compared with the `permissions` table |
| F16 | The Excel import has no menu entry, so staff cannot find it | no link to `import.form` in the menus |
| F17 | Open staff registration | link in `resources/views/auth/login.blade.php:58` |
| F18 | Telescope provider without the package. It is skipped at start-up, so it does no harm | `app/Providers/TelescopeServiceProvider.php`; `app/Providers/AppServiceProvider.php:27` |
| F19 | Four installed packages without use in `app/` | `composer.json:23,26,27,36` |

## Unfinished work

- **No scheduled database backup.** A backup is made only by pressing a button in Site settings. The older scheduled version is commented out (`ScheduledTasksController.php:29`).
- **Pending database change.** `2026_12_13_000001_harden_payment_integrity` has not been run on the inspected database. Until it is, the new payment code has no `payment_intents` table, so gateway payments cannot start.
- **Permissions added to the seeder but not to the inspected database**, because the seeder has not been run: `payment-collection-edit/-report/-invoice`, `manage-expenses`, `manage-inventory`, `view-inventory`, `view-profit-summary`, `manage-purchase-requests`, `plugin-manager`, `site-setup`.
- **OLT hardware functions** (E16), **plugin events** (E17) and an **inbox for website comments** (E20).

## Access gaps

These features work, but the check is weaker than the menu suggests. Read from code, not executed.

- **SMS Bridge** (`/sms-bridge*`) needs only a login. Any signed-in reseller, or a newly registered account without a role, can reach the gateway accounts, because the package's routes skip the staff checks.
- **Notifications page** (`NotificationListAll`) has no permission check. A reseller who knows the address can open it.

## Corrected during the inspection

Other work on the same files fixed these faults, so they are not counted. They should be confirmed in a browser.

- The "Updates available" entry in the account menu linked to a missing route, which could have broken every page for a Super Admin.
- The expense page failed as soon as one expense existed, because it loaded stock items from a plugin that is not installed.
- Missing pages for OLT view, OLT edit, ONU view and PON view.
- Customer diagnostics search, which used a relation that does not exist.
- Invented optical readings and false "reboot accepted" messages in the OLT drivers.
- Customer profile: live session, disconnect and package change never reached the router; a router was reported "reachable" without a check; the Notifications tab listed other customers' messages.
- Permission checks in Expenses, Purchase Requests and Profit and Loss that showed a message but did not stop the action.
- Missing permission checks on the customer profile, Excel import, network diagnostics, walled garden and router logs, and a collection report that showed resellers other people's collections.
