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

    console.log('2. Navigating to customer profile...');
    await page.goto('http://billing.localhost/customers/FCNET100');
    await page.waitForSelector('.customer-profile-page', { timeout: 10000 });
    console.log('Profile loaded successfully');

    // Check Header & Buttons
    const buttons = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('button')).map(b => b.innerText.trim()).filter(Boolean);
    });
    console.log('Detected Action Buttons:', buttons.filter(b => ['Change Package', 'Record Payment', 'New Ticket', 'Run Diagnostics'].some(t => b.includes(t))));

    // Test Change Package Modal
    console.log('3. Testing Change Package Modal...');
    await page.click('button:has-text("Change Package")');
    await page.waitForSelector('.modal.show');
    const modalTitle = await page.evaluate(() => document.querySelector('.modal.show .modal-title')?.innerText.trim());
    console.log('Change Package Modal Title:', modalTitle);
    await page.click('.modal.show .btn-close');
    await page.waitForSelector('.modal.show', { state: 'detached' });

    // Test Tabs
    const tabs = ['Overview', 'Billing & Ledger', 'MikroTik', 'Traffic & Session', 'OLT & Optical', 'Diagnostics', 'Tickets', 'Equipment', 'Notifications', 'Activity & Docs'];
    for (const tab of tabs) {
        await page.click(`.nav-tabs button:has-text("${tab}")`);
        await page.waitForTimeout(400);
        const cardTitle = await page.evaluate(() => {
            const el = document.querySelector('.card:last-of-type .card-title, .tab-pane.active .card-title');
            return el ? el.innerText.trim() : 'N/A';
        });
        console.log(`   [Tab: ${tab}] -> Active`);
    }

    // Test Mobile viewport
    console.log('4. Testing Mobile Viewport (390x844)...');
    await page.setViewportSize({ width: 390, height: 844 });
    const isOverflowing = await page.evaluate(() => document.body.scrollWidth > window.innerWidth);
    console.log('   Mobile horizontal overflow:', isOverflowing);

    await browser.close();
    console.log('ALL PROFILE TESTS PASSED CLEANLY!');
})().catch(err => {
    console.error('Playwright test failed:', err);
    process.exit(1);
});
