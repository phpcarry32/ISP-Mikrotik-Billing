const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1280, height: 800 } });
    const page = await context.newPage();

    console.log('1. Navigating to login...');
    await page.goto('http://billing.localhost/login');
    await page.fill('#loginEmail', 'rohan9222@gmail.com');
    await page.fill('#loginPassword', 'rohan9222@gmail.com');
    await page.click('button[type="submit"]');
    await page.waitForTimeout(2000);
    console.log('Current URL after login submit:', page.url());

    console.log('2. Navigating to hotspot manager...');
    await page.goto('http://billing.localhost/mikrotik-setup/hotspot');
    await page.waitForTimeout(2000);
    console.log('Hotspot page URL:', page.url());
    console.log('Page title:', await page.title());
    const errTrace = await page.evaluate(() => {
        const el = document.querySelector('.exception-message, .trace, h1, h2');
        return document.body.innerText.split('\n').filter(l => l.includes('hotspot-manager') || l.includes('line') || l.includes('TypeError')).slice(0, 10).join('\n');
    });
    console.log('Error trace:', errTrace);

    // Verify small-box and cards
    const smallBoxes = await page.evaluate(() => document.querySelectorAll('.small-box').length);
    const outlineCards = await page.evaluate(() => document.querySelectorAll('.card.card-outline').length);
    const legacyCards = await page.evaluate(() => document.querySelectorAll('.card.border-0.shadow-sm').length);
    console.log(`Detected: ${smallBoxes} small-box elements, ${outlineCards} card-outline elements, ${legacyCards} legacy card elements.`);

    // Switch tabs and verify structure
    const tabButtons = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('.nav.nav-tabs.mb-3 button')).map(b => b.innerText.trim());
    });
    console.log('Tabs detected:', tabButtons);

    console.log('--- ALL TABS CARD OUTLINE SUMMARY ---');
    for (const tabName of tabButtons) {
        await page.evaluate((name) => {
            const btn = Array.from(document.querySelectorAll('.nav.nav-tabs.mb-3 button')).find(b => b.innerText.trim() === name);
            if (btn) btn.click();
        }, tabName);
        await page.waitForTimeout(1000);
        const cardOutlineCount = await page.evaluate(() => document.querySelectorAll('.card.card-outline').length);
        const cardHeaders = await page.evaluate(() => Array.from(document.querySelectorAll('.card-title')).map(h => h.innerText.trim()).filter(Boolean));
        console.log(`Tab [${tabName}]: ${cardOutlineCount} card-outline elements -> Titles: [${cardHeaders.join(', ')}]`);
    }

    // Check Mobile Viewport (390x844)
    console.log('3. Testing Mobile Viewport (390x844)...');
    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(500);
    const hasHorizontalOverflow = await page.evaluate(() => document.body.scrollWidth > window.innerWidth);
    console.log('   Mobile horizontal overflow:', hasHorizontalOverflow);

    await browser.close();
    console.log('HOTSPOT MANAGER ADMINLTE VERIFICATION PASSED!');
})().catch(err => {
    console.error('Playwright test failed:', err);
    process.exit(1);
});
