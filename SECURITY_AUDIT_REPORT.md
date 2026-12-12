# Security audit report

Date: 13 December 2026. Method: code review, automated tests, dependency audit, and requests to 73 addresses as limited staff, reseller and visitor. This is not a guarantee that no other weakness exists.

## Fixed

| ID | Severity | Weakness | Fix | Evidence |
|---|---|---|---|---|
| S01 | Critical | Payment callbacks could be forged | Matched with a recorded payment and confirmed by the gateway | `GatewayCallbackTest` |
| S02 | Critical | Many admin actions checked permission only when the page opened, or only hid the button. An open page kept working after access was removed | Checked on every action | `Admin*Test`, `Customer*Test`, `RouterSetupTest` |
| S03 | Critical | Staff could give themselves stronger roles, or edit a Super Admin | Nobody can grant more than they hold | `AdminUsersAndRolesTest` |
| S04 | High | Text typed into a form could change the command sent to a router | All values are quoted or limited to safe characters | `RouterCoreTest`, `RouterSetupTest` |
| S05 | High | A reseller could reach another reseller's customers by changing the ID or the search | Every query is limited to the reseller's own customers | `CustomerListSecurityTest` |
| S06 | High | Router, OLT and PPPoE passwords were sent to the browser | No longer sent; PPPoE passwords only to staff who may edit | `AdminPagesTest`, `CustomerProfileSecurityTest` |
| S07 | High | The plugin installer and `.env` settings were reachable with a weak permission | Super Admin or `plugin-manager` only; paths refused | `AdminPlatformTest` |
| S08 | High | Customer names could run script in staff tables | Escaped | `customer_text_is_escaped…` |
| S09 | High | Router kick and ping addresses worked without login | Login and permission required | `GatewayCallbackTest`, `CustomerNetworkAccessTest` |
| S10 | High | A portal customer could choose which router interface to watch | Only their own line | `CustomerNetworkAccessTest` |
| S11 | High | Any signed-in user could open the SMS gateway keys | Needs `sms-setup` | `GatewayCallbackTest` |
| S12 | High | 84 published weaknesses in 22 PHP packages | Updated within the allowed versions (Laravel 12.77, Filament 5.12.6, Livewire 4.4.12 and others) | `composer audit`: none left. `npm audit`: 0 |
| S13 | Medium | SVG uploads could carry script | Refused | `AdminPlatformTest` |
| S14 | Medium | A suspended reseller stayed signed in | Signed out everywhere | `AdminPagesTest` |
| S15 | Medium | The server monitor (`/pulse`) was open to visitors while `APP_ENV=local` | Super Admin only | `AdminPagesTest`; visitor now gets 403 |
| S16 | Medium | Notifications and imports had no permission check | Added | `AdminPagesTest` |

## Direct address test

| Visitor | Opened | Refused or sent to login |
|---|---|---|
| Staff with `view-customer` and `payment-collection` only | dashboard, customer profile, payment collection, import page, own profile | all other admin, router, network and settings pages |
| Reseller | own area only | all admin, network and other customers' pages |
| Not signed in | none | all |

`/pulse` was open in this run. It was fixed and checked again afterwards (S15).

## Open

| Severity | Issue | Recommendation |
|---|---|---|
| **High** | `SuperAdminSeeder` creates a Super Admin whose password is the same as the email address | Change that password now, and never run the seeder on the live server |
| **High** | `.env` has `APP_ENV=local` and `APP_DEBUG=true` | On the live server use `production` and `false`. Debug pages show secrets |
| Medium | Anyone can register a staff account. It has no rights, but it can create API tokens | Switch registration off and create staff under Users |
| Medium | Someone with `edit-user` can reset the password of a user who has more permissions (not a Super Admin) | Give `edit-user` only to trusted people |
| Medium | PPPoE passwords must be readable for the router, so they are encrypted, not hashed | Protect `APP_KEY` and the database backups |
| Medium | No scheduled database backup | Add a daily backup and test a restore |
| Low | Two packages are abandoned (`dragon-code/*`); they come with the translation tool used in development | Replace when convenient |
| Low | Accepted role names for the admin area do not all match the seeded roles | Review with the role list |

## Not tested

Live gateways, a real RouterOS device, the live server's TLS, firewall and headers, and attacks from outside.
