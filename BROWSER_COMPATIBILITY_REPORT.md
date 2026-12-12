# Browser compatibility report

Date: 13 December 2026. Tool: Playwright. 94 pages per browser: 66 admin, 7 reseller, 8 customer portal, 13 public.

| Browser | What was really tested | Sizes | Pages opened | Too wide | Browser errors | Failed requests |
|---|---|---|---|---|---|---|
| Chrome | Installed Google Chrome | 14 | 94 of 94 | 0 * | 0 | 0 |
| Edge | Installed Microsoft Edge | 1280×800, 390×844 | 94 of 94 | 0 | 0 | 0 |
| Firefox | Playwright's Firefox build | 1280×800, 390×844 | 94 of 94 | 0 | 0 | 0 |
| Safari engine | Playwright's WebKit on Windows | 1280×800, 390×844 | 94 of 94 | 0 | 3 ** | 3 ** |
| Safari on Mac | **Not tested** | | | | | |
| Safari on iPhone or iPad | **Not tested** | | | | | |
| Chrome on an Android phone | **Not tested** (only simulated sizes) | | | | | |

\* After the two corrections described in `RESPONSIVE_DESIGN_REPORT.md`.
\** Background requests that were cancelled because the test left the page. Seen on the VPN page, the collections report, the portal dashboard and change password. The pages themselves displayed correctly.

## Found and fixed

| Severity | Issue | Root cause | Fix |
|---|---|---|---|
| High | Icons missing in every browser when the site runs at a domain root | Folder name fixed in the build | Relative paths in `vite.config.js` |
| High | Portal menu over the content, fields without borders | Style order | `resources/css/portal.css` |

## Limits

- Opening a page and checking its layout is not the same as using every function in it. The customer, payment, package and suspension workflows were run only in Chrome.
- WebKit on Windows is close to Safari but not the same. Please check the portal's login and Pay bill pages on a real iPhone.
