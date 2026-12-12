# Duplicate, broken and unnecessary features

Date: 13 December 2026. Companion to `COMPLETE_FEATURE_INVENTORY.md`, which holds the file and line evidence for every ID used here.

**These are recommendations only. Nothing has been removed.** Most conclusions come from reading the code; the inventory says which ones were confirmed by a command. Before deleting anything, back up the project and search once more for references, because other work was under way during the inspection.

## Status after the fixes (13 December 2026)

The text below describes the state found during the inspection. Since then:

| Status | Items |
|---|---|
| Fixed and tested | E02, E05, E06, E07, E08, E09, E10, E11, E12, E13, E14, E19, F13; the open SMS Bridge pages; the open Notifications page; F03 (Pulse is now for the Super Admin only) |
| Fixed, needs one command | E15: the permissions exist after `php artisan db:seed --class=PermissionSeeder` |
| Made safe, feature still absent | E03 (page closed to everyone), E04 (buttons hidden while the plugin is not installed) |
| Still open | E01, E16, E17, E18, E20, every D item, and the other F items. They need a decision from the owner |

Details are in `FIXES_IMPLEMENTED.md`. The route list now has 212 routes instead of 218, because of E19.

## Suggested order

1. **Fix first, because money or customers are affected:** E02, E06, E15, E01.
2. **Remove false information from screens:** E08, E09, E10, E11, E12.
3. **Fix smaller faults:** E04, E05, E07, E13, E14, E19, E20.
4. **Decide the future of unfinished modules:** E16, E17, E18, E03.
5. **Clean up unused code**, one item at a time: D and F.

## E: broken or untrue

| ID | Reason | Impact | Depends on it | Recommendation |
|---|---|---|---|---|
| E01 Gateway settings cannot be saved by Admin | Role name is spelt `admin` instead of `Admin` | Only a Super Admin can change gateway keys | Both gateway settings pages | Decide who may change keys, then use that role or `site-setup` in `config/payment.php` |
| E02 Wrong page after payment | The redirect uses a route name that does not exist | A paid customer sees an error and may pay again | All online payments from the portal | Use `filament.portal.pages.portal-dashboard` in all eight places. Test in gateway sandbox mode |
| E03 Plugin manager in the portal | No customer can have the role it requires, and it uses a removed Filament class | None today. It is risky to keep plugin installation code in the customer portal | Nothing; Site settings has the working version | Remove the page |
| E04 Track in inventory | Written for a plugin that is not installed | The button fails. Purchases do not reach stock | Expense page, inventory table | Connect it to the built-in inventory, or hide the button while the plugin is absent |
| E05 Open Inventory Manager link | Missing route | The stock window cannot be shown | Expense stock window | Link to `admin.inventory` |
| E06 No messages on profile and inventory | The `alert` event has no listener | Staff do not see that a payment failed and may repeat it or assume it worked | Customer profile, Inventory | Use the same message helper as the other pages, or add one shared listener |
| E07 No messages on portal tickets and router logs | The `notify` event has no listener | Customers may send the same ticket twice | Portal tickets, Router Logs | Use Filament notifications in the portal and the shared helper in the admin area |
| E08 Traffic always 0.00 | The rate is never read from the router | Staff may think a working line is dead | Profile, Traffic tab | Read real rates as the portal's live traffic page does, or hide the two figures |
| E09 Invented financial chart | Fixed months and values | Wrong business information | Profile, Billing | Build it from real payments, or remove it |
| E10 Invented document status | Fixed text | Staff may believe that ID documents are stored. This matters for legal checks | Profile | Remove the card until document upload exists |
| E11 Package name and speed missing | Wrong field names | Blank or "N/A" on the main customer page | Profile | Use `plan_label` or `package`, and `speed` |
| E12 Wrong month on the invoice | Field does not exist | An older invoice shows the current month | Printed invoices | Take the month from the payment or bill date |
| E13 Empty reseller badge | Wrong field name | Staff cannot see whose customer it is | Customer list | Use the company name, then the user's name |
| E14 Hotspot time limit cleared | Field does not exist | A voucher without a limit may be sold by mistake | Hotspot vouchers | Keep the entered value, or add a validity field to packages |
| E15 Permissions that cannot be given | They are checked but never created | Only a Super Admin can use support tickets, push customers, or add and edit packages and addresses | Roles page, seven screens | Add them to the permission seeder, or check the existing permissions instead |
| E16 OLT functions unfinished | No real commands for the OLT | Staff must use the OLT's own software | Nothing in billing | Keep the device list. Mark the module "beta" and hide signal check and reboot until a driver for your OLT model is written and tested |
| E17 Plugin events never sent | The calls were never added | Plugins cannot react to payments or new customers | Third-party plugins | Add the calls after the payment or customer is saved, or correct the guide |
| E18 OLT Manager plugin is a shell | Most files are missing | It shows as installed but does nothing | Nothing | Remove it, or restore the full plugin. The built-in module covers the same subject |
| E19 Empty collection report pages | Only the list was written | Blank pages if someone guesses the address | Nothing links to them | Register only the `index` route |
| E20 Comments nobody can read | The inbox was never built | Enquiries from the website are lost | Public home page | Add a simple inbox, or store messages with Purchase Requests |

## D: duplicates

| ID | Reason | Impact | Depends on it | Recommendation |
|---|---|---|---|---|
| D01 Second hotspot address | Left over from a merge | None | Possibly bookmarks | Redirect to the main address |
| D02 `/new/customers` | Same list | None | Possibly bookmarks | Redirect to `/customers` |
| D03 Separate OpenVPN page | Replaced by a tab | Extra code to maintain | `tests/Feature/Network/RouterSetupTest.php` tests it | Remove, together with its test lines |
| D04 Second gateway settings page | Comes with the payment package | Two places for secret keys | The Site settings form posts to this package's save address | Keep the save address, hide only the page |
| D05 Older payment controllers | PayBridge covers the same gateways | Every payment fix must be made twice | Fallback in Pay bill; callback addresses registered with gateways | Keep until PayBridge is proven in live use, then retire |
| D06 Voucher page on two hosts | Serves visitors and portal customers | None, shared code | Public menu, portal menu | Keep both |
| D07 Repeated payment routes | Needed when the site is opened on another host | Longer route list | PayBridge builds its callback from a `.fallback` name | Keep |
| D08 Old customer list code | Replaced by `CustomerList` | Confusing for developers | **Payment Collection calls `CustomersController::customerEnable`** to re-enable a customer after payment | Remove the view and the unused methods only. Keep `customerEnable`, or move it to a service first |
| D09 Full-page customer edit | The list uses a window | Two ways to edit | The profile links to the staff page | Keep the staff page. Remove the reseller one if no one uses it |
| D10 Old profile page | Replaced by `/user/profile` | None | Nothing | Remove |
| D11 Old home page | Replaced by `main-site` | None | Nothing | Remove |
| D12 Unused menus and the top menu | Menu written more than once | The top menu lacks three entries | Display settings (F12) | Remove the two unused files. Build the top menu from the sidebar list, or drop it |
| D13 Two form components | Copy of each other | Fixes must be made twice | New customer, edit customer and role forms | Merge, with screenshots before and after |
| D14 Two places to record a payment | Convenience | None, shared service | Daily work | Keep both |
| D15 Router log preview in settings | Convenience | Slower settings page | Log settings | Keep the settings, replace the preview with a link |
| D16 Old settings address | Redirect | None | Possibly bookmarks | Keep |
| D17 Unused router service | Never adopted | None | Nothing | Remove |
| D18 Unused notification bell | The slim header has no bell | None | `tests/Feature/Security/AdminPagesTest.php` tests it | Remove, together with its test lines |
| D19 Diagnostics in several places | Built at different times | Staff may get different answers | Support work | Keep the profile as the main place and link to it from the network module |
| D20 Comment form in the admin area | Same form as the website | None | Nothing | Remove the route |

## F: unnecessary or confusing

| ID | Reason | Impact | Depends on it | Recommendation |
|---|---|---|---|---|
| F01 Teams | Billing does not use teams | Confusing pages reachable by address | User creation and tables may create a personal team | Switch off the feature after checking user creation. Keep the tables |
| F02 Router health address | No page calls it | None | Two test files; possibly an outside monitor | Ask, then remove with its tests |
| F03 Pulse | No rule says who may see it | Cannot be opened on a live server | Its own tables | Add a Super Admin rule, or remove the package |
| F04 `inspire` task | Laravel example | None | Nothing | Remove |
| F05 Icon catalogue in the menu | Developer tool | Longer menu for staff | Added on request, see `AGENTS.md` | Keep the page. Ask before removing the menu entry |
| F06 Menu shows everything to all staff | Entries are not filtered | Staff click and are refused | Header search reads the same menu | Filter each entry with the same permission as its page |
| F07 Raised visitor counters | 2000 and 5000 are added | Visitors see untrue figures | Public pages | Show real numbers, or hide the counters |
| F08 Empty and unused components | Left over from generators | None | Nothing found | Remove |
| F09 Unused portal widgets | Never registered | None | Nothing | Remove |
| F10 Unused payment pages | Only the list is registered | None | Nothing | Remove |
| F11 Unused model and views | No table or no caller | None | Nothing | Remove |
| F12 Extra layout switches | Not part of the agreed slim design | More combinations to test | Top menu (D12) | Keep light, dark and auto. Consider removing the rest |
| F13 Dead social icons | Placeholders | Looks unfinished | Nothing | Remove |
| F14 Invented testimonials | Shown until real ones exist | Can mislead visitors | Home page | Hide the section when it is empty |
| F15 Permissions without effect | Nothing checks them | An owner may believe an action is blocked when it is not | Existing roles | Hide them from the role form first, delete later |
| F16 Hidden import page | No menu entry | Staff cannot find it | Nothing | Add it under Customers |
| F17 Open staff registration | Standard feature left on | Strangers can create accounts. They can also reach SMS Bridge | Login page link | Switch off; create staff in Users |
| F18 Telescope remains | The package is not installed | None | Nothing. The `viewLogViewer` rule beside it is used by System Logs and must stay | Remove the Telescope provider only |
| F19 Unused packages | No use in `app/` | Longer updates | Possibly a plugin | Check configuration, then remove one at a time |

## Security points to handle first

They are not duplicates, but they belong to the same decision round.

- **SMS Bridge** opens for anyone who is logged in. Combined with open registration (F17), a stranger who verifies an email address could reach SMS gateway settings. Add `sms-setup` to the package's routes.
- **Notifications page** has no permission check. Add one, and exclude resellers.
- **Database backup** is manual only. Add a daily scheduled backup and test a restore.
