# Functional bug report

Date: 13 December 2026. Covers billing, payments, MikroTik, customers, resellers, the portal and the admin area.

Severity: **Critical** = wrong money, lost service or lost data. **High** = a main task fails or misleads. **Medium** = a smaller task fails. **Low** = cosmetic.

Unless a row says otherwise, the bug is fixed and an automated test covers it. File lists are in `FIXES_IMPLEMENTED.md`.

## Payments and billing

| ID | Severity | Bug | Root cause | Fix | Test |
|---|---|---|---|---|---|
| B01 | Critical | A payment callback could be forged, or sent twice, and credit a customer | The callback's own customer and amount were trusted | Each payment is recorded first (`payment_intents`). A callback must match that record and the gateway's own confirmation | `GatewayCallbackTest` |
| B02 | Critical | The same transaction could be credited more than once when two requests arrived together | No lock and no unique rule | Row locks, plus a unique index on the transaction ID | `PaymentIntegrityTest`; also 10 parallel processes on MariaDB: 1 credited, 9 refused |
| B03 | Critical | Two payments could get the same invoice number | The number was "highest + 1" without a lock | A locked counter table | 10 parallel payments: 11 receipts, 11 different numbers |
| B04 | Critical | A router failure could lose a payment, or show a customer as enabled when they were not | Money and router work were one step | Money is saved first. Router access is retried by a queued job | `a_router_outage_keeps_the_payment…` |
| B05 | Critical | Suspension could be recorded although the router refused | The router's error reply was read as success | Error replies now stop the change | `nobody_is_marked_suspended_when_the_router_refuses` |
| B06 | Critical | Month-end could charge twice, or stop for everyone when one customer failed | No record of the billed month, one loop for all | The billed month is stored. Each customer is handled alone | `MonthEndTest` |
| B07 | High | Discounts were charged again the next month, and overpayments were lost | Balance carried over wrongly | Corrected carry-over | `MonthEndTest` |
| B08 | High | Expiry could skip a month for dates such as the 31st | Plain month addition | `BillingCalendar` | `expiry_never_skips_a_month` |
| B09 | High | Editing a receipt moved its date to today | MariaDB updated the timestamp column by itself | Column definition corrected in the migration | Migration run up, down and up on a restored copy |
| B10 | High | After paying online the customer saw an error page | Redirect to a page that does not exist (E02) | Correct page | `GatewayCallbackTest` |
| B11 | Medium | Invoices always showed the current month | Field does not exist (E12) | Month of the bill is used | `BrokenFeatureRegressionTest` |

## Customers

| ID | Severity | Bug | Root cause | Fix | Test |
|---|---|---|---|---|---|
| B12 | Critical | **Each portal login replaced the customer's PPPoE password in billing with a hash.** Pushing that customer to a router later would set a wrong password and cut them off | Laravel 11+ re-hashes passwords at login; the PPPoE password has to stay readable | Re-hashing is off for portal accounts. An account already damaged is repaired at the customer's next successful login | `a_portal_login_keeps_the_pppoe_password_readable` |
| B13 | High | Every new customer's phone was saved with the country code twice (`8888017…`), so SMS could not arrive | `88` was added to a number that already had it | Numbers are stored through the phone library | `phone_numbers_are_stored_with_one_country_code`; confirmed in the browser before the fix |
| B14 | High | Two people adding customers at once could get the same customer ID, or reuse a deleted one | "Highest + 1" without protection | Retry with the next free ID | `CustomerCreateSecurityTest` |
| B15 | High | Setting a suspended customer to "Free" did not reconnect them | The router step was skipped for that status | Reconnects. If the router refuses, nothing changes | `free_reconnects_a_suspended_customer` |
| B16 | High | Profile and Inventory pages showed no success or error message, even for a failed payment | Messages were sent to a listener that does not exist (E06) | Normal pop-up messages | `BrokenFeatureRegressionTest`; seen in the browser |
| B17 | High | The financial chart, traffic figures, document status and warranty on the profile were invented | Fixed sample values (E08–E11) | Real records, or "Not available" | same |
| B18 | Medium | Stock could be given out when there was none | No stock check | One guarded update | `equipment_without_stock_cannot_be_assigned` |
| B19 | Medium | Static-IP customers were never suspended or enabled on the router | Only PPPoE was handled | Their queue is switched | `MonthEndTest`, `CustomerListSecurityTest` |

## MikroTik

| ID | Severity | Bug | Root cause | Fix | Test |
|---|---|---|---|---|---|
| B20 | Critical | Router errors, lost SSH sessions and missing users were reported as success | The API library returns errors as normal data | They are now failures | `RouterCoreTest` |
| B21 | Critical | Sync switched suspended customers back to active | The router's state overrode billing | Billing decides. Unusable replies change nothing | `MikrotikSyncTest` |
| B22 | High | Firewall buttons could act on the wrong rule | Rules were addressed by position | Addressed by ID; refused when the list has changed | `RouterSetupTest` |
| B23 | High | Opening the Hotspot page pushed vouchers to the router | Work done on page load | Only on a click, in limited batches | `RouterSetupTest` |
| B24 | Medium | One dead router slowed every page | It was dialled for every read | Not dialled again for 10 seconds | `RouterCoreTest` |
| B25 | Medium | Four network pages failed to open because their views were missing. OLT pages showed invented signal values | Unfinished module | Pages added. Unsupported actions say so | `OltModuleTest` |

## Other

| ID | Severity | Bug | Fix |
|---|---|---|---|
| B26 | High | Database restore reported success while restoring nothing. On this PC `C:\xampp\mysql\bin\mysql.exe` is an empty file | The program is checked first. **Repair or reinstall the XAMPP MySQL tools** |
| B27 | High | Several permissions were checked but could not be given to anyone (E15) | Added to `PermissionSeeder` |
| B28 | Medium | Icons were missing when the site ran at a domain root | Build paths are now relative |
| B29 | Low | Support tickets and router logs gave no confirmation (E07); wrong reseller badge (E13); hotspot time limit cleared (E14); blank report pages (E19) | Fixed |

## Open

| ID | Severity | Issue | What is needed |
|---|---|---|---|
| O1 | High | If the 23:45 month-end run is missed (server off), that month is not billed | Decide whether it should catch up the next day |
| O2 | Medium | VAT is a percentage in the bill editor but a fixed amount in month-end and voucher code | Tell us which is right |
| O3 | Medium | A part payment of at least one month's rent makes an active customer `inactive`, unless partial activation is on | Confirm the rule |
| O4 | Medium | Anyone who paid anything this month is never suspended automatically | Confirm the rule |
| O5 | Medium | Commission is calculated on the package price, not the amount paid. Cancelling a voucher refunds its face value | Confirm the rule |
| O6 | Medium | Gateway settings can only be saved by a Super Admin, because the role is written `admin` instead of `Admin` (E01) | Decide who may change gateway keys |
| O7 | Medium | OLT functions, plugin events and the website comment inbox are unfinished (E16, E17, E18, E20) | Decide whether to build or remove them |
| O8 | Medium | Customers switched on by mistake by older syncs are not corrected automatically | Compare the active list with unpaid bills once |
