# Responsive design report

Date: 13 December 2026. Tool: Playwright with real Chrome.

Sizes tested: 320×568, 360×800, 375×812, 390×844, 414×896, 430×932, 768×1024, 820×1180, 1024×768, 1280×800, 1366×768, 1440×900, 1600×900, 1920×1080.

| | Before | After |
|---|---|---|
| Pages | 94 | 94 |
| Views (page × size) | 1,316 | 1,316 |
| Views wider than the screen | 29 | 0 |

The full "after" run still showed 10 wide views, on two pages (R08 and R09). Both were fixed, and those pages and three others were measured again at all 14 sizes: 70 views, none too wide.

## Fixed

| ID | Severity | Page | Sizes | Root cause | Fix |
|---|---|---|---|---|---|
| R01 | High | All portal pages | Phones | Menu stayed open over the content | `resources/css/portal.css` |
| R02 | Medium | Website home page | All phones, about 30px | Lines beside the headings reached past the edge | `resources/sass/main-site.scss` |
| R03 | Medium | Staff login, registration, forgotten password | 320 | Fixed box width | `resources/sass/guest.scss` |
| R04 | Medium | Customer edit | All phones, up to 155px | Wide tables | Tables scroll inside their card |
| R05 | Medium | Inventory, Profit & Loss, Resellers | 320–360 | Boxes and filter rows could not wrap | `_responsive-fixes.scss` |
| R06 | Medium | SMS gateways | Phones | Table without scrolling | Scrolling table |
| R07 | Low | Customer list and profile | 320 | Toolbar and table too wide | Toolbar wraps, table scrolls |
| R08 | Medium | Customer edit | 768–1600 | One long value without spaces stretched the table | Long values wrap |
| R09 | Low | Firewall | 320–375 | Toolbar could not wrap | Toolbar wraps |

Touch: small buttons are at least 34px on touch screens.

## Limits

- Screen sizes were simulated in a desktop browser. No real phone or tablet was used.
- Long tables still scroll sideways inside their card on phones. This is intended.
- Pages were measured with the test data described in `PERFORMANCE_REPORT.md`; other data could be wider.
- "Find a page" and the account menu were looked at in screenshots, not tested by touch.
