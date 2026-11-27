// @ts-check
const { test, expect, devices } = require('@playwright/test');
const path = require('path');
const fs = require('fs');

const BASE_URL = 'http://billing.localhost';
const LOGIN_EMAIL = process.env.ADMIN_EMAIL || 'admin@admin.com';
const LOGIN_PASS  = process.env.ADMIN_PASS  || 'password';
const SS_DIR = path.join(__dirname, 'screenshots');

if (!fs.existsSync(SS_DIR)) fs.mkdirSync(SS_DIR, { recursive: true });

async function login(page) {
    await page.goto(`${BASE_URL}/login`);
    await page.fill('#loginEmail', LOGIN_EMAIL);
    await page.fill('#loginPassword', LOGIN_PASS);
    await page.click('button[type=submit]');
    await page.waitForURL(u => !u.toString().includes('/login'), { timeout: 10000 });
}

// ── Desktop ──────────────────────────────────────────────────────────────────
test.describe('Address page – Desktop (1280×800)', () => {
    test.use({ viewport: { width: 1280, height: 800 } });

    test('loads and renders correctly', async ({ page }) => {
        const errors = [];
        const failedReqs = [];
        page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
        page.on('requestfailed', r => failedReqs.push(r.url()));

        await login(page);
        await page.goto(`${BASE_URL}/address`);
        await page.waitForLoadState('networkidle');

        // Screenshot
        await page.screenshot({ path: path.join(SS_DIR, 'address-desktop.png'), fullPage: true });

        // No horizontal overflow
        const overflow = await page.evaluate(() =>
            document.documentElement.scrollWidth > document.documentElement.clientWidth
        );
        expect(overflow, 'Horizontal overflow on desktop').toBe(false);

        // Page title / heading visible
        await expect(page.locator('text=Address Setup')).toBeVisible();

        // Form card visible
        await expect(page.locator('.card').first()).toBeVisible();

        // Label Name input
        await expect(page.locator('input[wire\\:model*="label"], input[name="label"]').first()).toBeVisible();

        // Save button
        await expect(page.locator('button:has-text("Save")').first()).toBeVisible();

        // JS errors
        expect(errors, `JS console errors: ${errors.join('; ')}`).toHaveLength(0);

        // Failed requests
        const badReqs = failedReqs.filter(u => !u.includes('favicon'));
        expect(badReqs, `Failed requests: ${badReqs.join(', ')}`).toHaveLength(0);

        console.log('✅ Desktop: page OK, no overflow, no JS errors');
    });
});

// ── Mobile ────────────────────────────────────────────────────────────────────
test.describe('Address page – Mobile (390×844)', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test('loads without overflow on mobile', async ({ page }) => {
        await login(page);
        await page.goto(`${BASE_URL}/address`);
        await page.waitForLoadState('networkidle');

        await page.screenshot({ path: path.join(SS_DIR, 'address-mobile.png'), fullPage: true });

        const overflow = await page.evaluate(() =>
            document.documentElement.scrollWidth > document.documentElement.clientWidth
        );
        expect(overflow, 'Horizontal overflow on mobile').toBe(false);

        // Cards stack vertically on mobile
        const cards = page.locator('.card');
        await expect(cards.first()).toBeVisible();

        console.log('✅ Mobile: page OK, no overflow');
    });
});

// ── Login page ────────────────────────────────────────────────────────────────
test.describe('Login page', () => {
    test.use({ viewport: { width: 1280, height: 800 } });

    test('AdminLTE login-box renders correctly', async ({ page }) => {
        const errors = [];
        page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });

        await page.goto(`${BASE_URL}/login`);
        await page.waitForLoadState('networkidle');
        await page.screenshot({ path: path.join(SS_DIR, 'login-desktop.png') });

        // AdminLTE classes
        await expect(page.locator('.login-box')).toBeVisible();
        await expect(page.locator('.login-card-body')).toBeVisible();

        // Fields
        await expect(page.locator('#loginEmail')).toBeVisible();
        await expect(page.locator('#loginPassword')).toBeVisible();
        await expect(page.locator('button:has-text("Sign In")')).toBeVisible();

        // No overflow
        const overflow = await page.evaluate(() =>
            document.documentElement.scrollWidth > document.documentElement.clientWidth
        );
        expect(overflow, 'Horizontal overflow on login').toBe(false);

        // Body background = AdminLTE bg-body-secondary
        const bodyBg = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
        expect(bodyBg).toBe('rgb(233, 236, 239)');

        expect(errors).toHaveLength(0);
        console.log('✅ Login page: AdminLTE style confirmed');
    });

    test('mobile login (390×844)', async ({ page }) => {
        test.use({ viewport: { width: 390, height: 844 } });
        await page.goto(`${BASE_URL}/login`);
        await page.waitForLoadState('networkidle');
        await page.screenshot({ path: path.join(SS_DIR, 'login-mobile.png') });

        const overflow = await page.evaluate(() =>
            document.documentElement.scrollWidth > document.documentElement.clientWidth
        );
        expect(overflow, 'Horizontal overflow on mobile login').toBe(false);
        console.log('✅ Login mobile: no overflow');
    });
});
