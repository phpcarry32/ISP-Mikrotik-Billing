
const { chromium } = require('playwright');
const path = require('path');
const fs = require('fs');

const BASE = 'http://billing.localhost';
const EMAIL = 'rohan9222@gmail.com';
const PASS  = 'rohan9222@gmail.com';
const SS    = 'C:/Users/SARA V2/AppData/Local/hermes/cache/scratch';

async function login(page) {
    await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
    await page.fill('#loginEmail', EMAIL);
    await page.fill('#loginPassword', PASS);
    // Click submit and wait for URL to change away from /login
    await Promise.all([
        page.waitForURL(url => !url.toString().includes('/login'), { timeout: 20000 }),
        page.click('button[type=submit]')
    ]);
    return true;
}

(async () => {
    const report = {
        loginOk: false,
        loginPageTitle: '',
        addressPageTitle: '',
        desktopOverflow: null,
        mobileOverflow: null,
        consoleErrors: [],
        failedRequests: [],
        screenshotPaths: []
    };

    const browser = await chromium.launch({ headless: true });

    // --- Login page screenshot (no auth needed) ---
    {
        const page = await browser.newPage();
        await page.setViewportSize({ width: 1280, height: 800 });
        await page.goto(BASE + '/login', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(1500);
        const ss = path.join(SS, 'login-desktop.png');
        await page.screenshot({ path: ss, fullPage: true });
        report.screenshotPaths.push(ss);
        report.loginPageTitle = await page.title();
        await page.close();
    }

    // --- Desktop: login + address page ---
    {
        const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 } });
        const page = await ctx.newPage();
        const errors = [];
        const failed = [];
        page.on('console', m => { if (m.type() === 'error') errors.push(m.text()); });
        page.on('requestfailed', r => failed.push(r.url()));

        try {
            report.loginOk = await login(page);
        } catch(e) {
            report.loginOk = false;
            report.consoleErrors.push('LOGIN FAILED: ' + e.message);
            await browser.close();
            console.log(JSON.stringify(report, null, 2));
            return;
        }

        await page.goto(BASE + '/address', { waitUntil: 'domcontentloaded' });
        await page.waitForTimeout(3000);

        report.addressPageTitle = await page.title();

        const ss = path.join(SS, 'address-desktop.png');
        await page.screenshot({ path: ss, fullPage: true });
        report.screenshotPaths.push(ss);

        report.desktopOverflow = await page.evaluate(() =>
            document.documentElement.scrollWidth > document.documentElement.clientWidth
        );
        report.consoleErrors = errors;
        report.failedRequests = failed.filter(u => !u.includes('favicon'));
        await ctx.close();
    }

    // --- Mobile: login + address page ---
    {
        const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const page = await ctx.newPage();
        try {
            await login(page);
            await page.goto(BASE + '/address', { waitUntil: 'domcontentloaded' });
            await page.waitForTimeout(2000);
            const ss = path.join(SS, 'address-mobile.png');
            await page.screenshot({ path: ss, fullPage: true });
            report.screenshotPaths.push(ss);
            report.mobileOverflow = await page.evaluate(() =>
                document.documentElement.scrollWidth > document.documentElement.clientWidth
            );
        } catch(e) {
            report.mobileOverflow = 'ERROR: ' + e.message;
        }
        await ctx.close();
    }

    await browser.close();
    console.log(JSON.stringify(report, null, 2));
})();
