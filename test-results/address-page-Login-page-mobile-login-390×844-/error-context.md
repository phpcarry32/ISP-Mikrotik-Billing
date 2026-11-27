# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: address-page.spec.cjs >> Login page >> mobile login (390×844)
- Location: tests\playwright\address-page.spec.cjs:126:5

# Error details

```
Error: Playwright Test did not expect test.use() to be called here.
Most common reasons include:
- You are calling test.use() in a configuration file.
- You are calling test.use() in a file that is imported by the configuration file.
- You have two different versions of @playwright/test. This usually happens
  when one of the dependencies in your package.json depends on @playwright/test.
- You are calling test.use() from an async test.describe() block. Only sync ones are supported.
```

# Test source

```ts
  27  |         const failedReqs = [];
  28  |         page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
  29  |         page.on('requestfailed', r => failedReqs.push(r.url()));
  30  | 
  31  |         await login(page);
  32  |         await page.goto(`${BASE_URL}/address`);
  33  |         await page.waitForLoadState('networkidle');
  34  | 
  35  |         // Screenshot
  36  |         await page.screenshot({ path: path.join(SS_DIR, 'address-desktop.png'), fullPage: true });
  37  | 
  38  |         // No horizontal overflow
  39  |         const overflow = await page.evaluate(() =>
  40  |             document.documentElement.scrollWidth > document.documentElement.clientWidth
  41  |         );
  42  |         expect(overflow, 'Horizontal overflow on desktop').toBe(false);
  43  | 
  44  |         // Page title / heading visible
  45  |         await expect(page.locator('text=Address Setup')).toBeVisible();
  46  | 
  47  |         // Form card visible
  48  |         await expect(page.locator('.card').first()).toBeVisible();
  49  | 
  50  |         // Label Name input
  51  |         await expect(page.locator('input[wire\\:model*="label"], input[name="label"]').first()).toBeVisible();
  52  | 
  53  |         // Save button
  54  |         await expect(page.locator('button:has-text("Save")').first()).toBeVisible();
  55  | 
  56  |         // JS errors
  57  |         expect(errors, `JS console errors: ${errors.join('; ')}`).toHaveLength(0);
  58  | 
  59  |         // Failed requests
  60  |         const badReqs = failedReqs.filter(u => !u.includes('favicon'));
  61  |         expect(badReqs, `Failed requests: ${badReqs.join(', ')}`).toHaveLength(0);
  62  | 
  63  |         console.log('✅ Desktop: page OK, no overflow, no JS errors');
  64  |     });
  65  | });
  66  | 
  67  | // ── Mobile ────────────────────────────────────────────────────────────────────
  68  | test.describe('Address page – Mobile (390×844)', () => {
  69  |     test.use({ viewport: { width: 390, height: 844 } });
  70  | 
  71  |     test('loads without overflow on mobile', async ({ page }) => {
  72  |         await login(page);
  73  |         await page.goto(`${BASE_URL}/address`);
  74  |         await page.waitForLoadState('networkidle');
  75  | 
  76  |         await page.screenshot({ path: path.join(SS_DIR, 'address-mobile.png'), fullPage: true });
  77  | 
  78  |         const overflow = await page.evaluate(() =>
  79  |             document.documentElement.scrollWidth > document.documentElement.clientWidth
  80  |         );
  81  |         expect(overflow, 'Horizontal overflow on mobile').toBe(false);
  82  | 
  83  |         // Cards stack vertically on mobile
  84  |         const cards = page.locator('.card');
  85  |         await expect(cards.first()).toBeVisible();
  86  | 
  87  |         console.log('✅ Mobile: page OK, no overflow');
  88  |     });
  89  | });
  90  | 
  91  | // ── Login page ────────────────────────────────────────────────────────────────
  92  | test.describe('Login page', () => {
  93  |     test.use({ viewport: { width: 1280, height: 800 } });
  94  | 
  95  |     test('AdminLTE login-box renders correctly', async ({ page }) => {
  96  |         const errors = [];
  97  |         page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
  98  | 
  99  |         await page.goto(`${BASE_URL}/login`);
  100 |         await page.waitForLoadState('networkidle');
  101 |         await page.screenshot({ path: path.join(SS_DIR, 'login-desktop.png') });
  102 | 
  103 |         // AdminLTE classes
  104 |         await expect(page.locator('.login-box')).toBeVisible();
  105 |         await expect(page.locator('.login-card-body')).toBeVisible();
  106 | 
  107 |         // Fields
  108 |         await expect(page.locator('#loginEmail')).toBeVisible();
  109 |         await expect(page.locator('#loginPassword')).toBeVisible();
  110 |         await expect(page.locator('button:has-text("Sign In")')).toBeVisible();
  111 | 
  112 |         // No overflow
  113 |         const overflow = await page.evaluate(() =>
  114 |             document.documentElement.scrollWidth > document.documentElement.clientWidth
  115 |         );
  116 |         expect(overflow, 'Horizontal overflow on login').toBe(false);
  117 | 
  118 |         // Body background = AdminLTE bg-body-secondary
  119 |         const bodyBg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
  120 |         expect(bodyBg).toBe('rgb(233, 236, 239)');
  121 | 
  122 |         expect(errors).toHaveLength(0);
  123 |         console.log('✅ Login page: AdminLTE style confirmed');
  124 |     });
  125 | 
  126 |     test('mobile login (390×844)', async ({ page }) => {
> 127 |         test.use({ viewport: { width: 390, height: 844 } });
      |              ^ Error: Playwright Test did not expect test.use() to be called here.
  128 |         await page.goto(`${BASE_URL}/login`);
  129 |         await page.waitForLoadState('networkidle');
  130 |         await page.screenshot({ path: path.join(SS_DIR, 'login-mobile.png') });
  131 | 
  132 |         const overflow = await page.evaluate(() =>
  133 |             document.documentElement.scrollWidth > document.documentElement.clientWidth
  134 |         );
  135 |         expect(overflow, 'Horizontal overflow on mobile login').toBe(false);
  136 |         console.log('✅ Login mobile: no overflow');
  137 |     });
  138 | });
  139 | 
```