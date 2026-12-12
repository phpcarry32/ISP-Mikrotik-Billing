# Performance report

Date: 13 December 2026. Computer: the development PC (Windows, XAMPP, PHP 8.3, MariaDB 10.4). Data: a copy of the database filled with invented customers, six receipts and six bills each. A live server will give different times.

## Page time by number of customers

Time to build the page on the server, in milliseconds (median of 3 runs, no browser).

| Page | 107 | 507 | 1,007 | 5,007 | Queries (same at every size) |
|---|---|---|---|---|---|
| Dashboard | 207 | 175 | 174 | 495 | 66 |
| Customers (page) | 99 | 102 | 73 | 108 | 41 |
| Customer profile | 87 | 116 | 106 | 105 | 54 |
| Payment collection | 99 | 89 | 85 | 86 | 38 |
| Profit & Loss | 96 | 137 | 148 | 322 | 48 |
| Resellers | 79 | 91 | 110 | 148 | 40 |
| DIS report (page) | 77 | 79 | 110 | 89 | 38 |
| Reseller dashboard | 147 | 97 | 99 | 91 | 47 |

The number of queries does not grow with the data, so no page has a query-per-row (N+1) problem. About 18 queries per page are cache reads, because the test used the database cache. The project itself uses the file cache.

## Large tables at 5,007 customers (real Chrome)

These tables load the whole list, because search, totals and exports work on it in the browser.

| Table | Before | After | Data before | Data after |
|---|---|---|---|---|
| Customers (2,861 active) | 13.8 s | 3.7 s | 18.0 MB | 13.1 MB |
| Collections report (5,000 receipts) | 10.0 s | 6.9–7.4 s | 10.3 MB | 2.0 MB |
| DIS report | 4.1 s | 3.9 s | 5.9 MB | not changed |

| Issue | Severity | Root cause | Fix |
|---|---|---|---|
| P01 Customer list very slow | High | Each row built the reseller's whole login account, with photo address, and repeated the same permission checks | Names and permissions are looked up once; only the displayed fields are sent. Server time 11.0 s → 1.5 s |
| P02 Collections report too large | Medium | Full customer records with every receipt; invoice prefix read for each row | Only the displayed fields; prefix read once |
| P03 A dead router slowed every page | High | It was dialled for each read | Not dialled again for 10 seconds |
| P04 Missing database indexes | Medium | Status, mobile and collection date had no index | Added in the migration |

Files: `app/Livewire/CustomerList.php`, `app/Livewire/Reseller/ResellerCustomerList.php`, `app/Http/Controllers/CollectionReportController.php`, `app/Http/Controllers/MikrotikController.php`, the migration.

## Scheduled jobs at 5,007 customers

| Job | Time | Queries | Memory |
|---|---|---|---|
| Month-end bills (2,861 bills) | 68 s | 45,074 | 49 MB |
| Automatic suspension (router work goes to the queue) | 3.9 s | 2,392 | 55 MB |

Both were rolled back after measuring. Month-end starts at 23:45, so there is room up to about 60,000 customers at this speed.

## Parallel payments

Ten separate processes paid at the same moment. With one shared transaction ID: 1 credited, 9 refused. With ten different IDs: all 10 credited, each with its own invoice number, and the balance was correct.

## Remaining limits

| Priority | Limit | Recommendation |
|---|---|---|
| **High** | The customer table needed up to 146 MB of PHP memory in this test. The limit on this PC is 128 MB, so it can fail near 5,000 customers | Set `memory_limit = 256M` in `php.ini` |
| Medium | Tables still load the full list | Above about 5,000 customers, change to server-side paging. Search, totals and exports must be rewritten with it, otherwise exports would silently contain only one page |
| Medium | The main script file is 3.8 MB (1.5 MB compressed) | Load PDF, Excel and chart code only on pages that use them |
| Low | 66 queries on the dashboard | Cache the yearly chart for a few minutes |

Not tested: many people browsing at the same time, the live server, and 5,000 customers on a real router.
