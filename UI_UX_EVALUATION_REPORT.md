# UI and UX evaluation

Date: 13 December 2026. 94 pages were opened in real Chrome as Super Admin (66), reseller (7), portal customer (8) and visitor (13). The existing design was kept: slim header, AdminLTE sidebar, same colours.

## Before and after

| Measure (94 pages, Chrome) | Before | After |
|---|---|---|
| Pages with a browser error | 75 | 0 |
| Pages with a failed file or request | 75 | 0 |
| Form fields without a name for screen readers | 168 | 23 |
| Pages without a main heading (`h1`) | 62 | 29 |
| Buttons or links without a name | 10 | 10 |
| Very small buttons (under 24px) | 57 | 36 |

The counts are for unique elements per page. Many of the small "buttons" are hidden radio inputs behind normal-sized tabs.

## Found and fixed

| ID | Severity | Problem | Root cause | Fix |
|---|---|---|---|---|
| U01 | High | **Customer portal on phones:** the menu covered the left side of every page | An older Tailwind reset overrode Filament's styles | Separate portal stylesheet in a lower layer (`resources/css/portal.css`) |
| U02 | High | Portal login, registration and profile fields had no visible border, and the "Remember me" box was invisible | Same cause | Same fix |
| U03 | High | Icons were missing on all staff pages at a domain root | Fixed folder name inside the build | Relative paths |
| U04 | High | Many actions gave no message | Event without a listener | Pop-up messages with the real result, including router errors |
| U05 | High | The customer profile showed invented figures | Fixed sample values | Real records or "Not available" |
| U06 | Medium | Excel, PDF and Print buttons in the reseller list and DIS report were dark with unreadable text | Default table style | Same style as the main customer list |
| U07 | Medium | Outstanding dues were shown as a negative number on the dashboard | Wrong sign | Positive amount |
| U08 | Medium | Select boxes: the arrow covered the text | Padding removed by compact styles | Space restored |
| U09 | Medium | Labels were not linked to their fields | Missing `for`/`id` | Linked automatically (`resources/js/form-labels.js`) |
| U10 | Low | Staff pages had no page name in the browser tab and no heading | Layout | Added for pages that define a title |
| U11 | Low | Social icons on the profile page led nowhere | Placeholders | Removed |

## Workflows checked in the browser

Run on a test copy of the database with a simulated router.

| Workflow | Result |
|---|---|
| Register a customer with a PPPoE user | Customer saved as pending, user created on the router as disabled |
| Record a payment | Receipt saved, due 800 → 0, message shown |
| Change package | Router profile, bill and package all changed |
| Change package while the router refuses or is off | Clear error, nothing changed |
| Suspend and reactivate | Router and billing changed together |
| Suspend or reactivate while the router refuses, and suspend while it is off | Nothing changed, error shown |

## Recommended, not done

| Priority | Suggestion | Why it was left |
|---|---|---|
| High | Show staff only the menu entries they may open (F06). Pages are protected, but people click and are refused | About 40 separate rules; a mistake would hide a working page. Needs the owner's role list |
| Medium | Fold the customer registration form into fewer visible fields | It is long, but changing it affects daily habits |
| Medium | Remove invented testimonials (F14) and raised visitor counters (F07) from the website | Owner's decision |
| Low | Name the last icon buttons (customer edit, hotspot, interfaces) and the row checkboxes | Minor |
| Low | The review pop-up covers the portal dashboard until it is closed | Owner's decision |
