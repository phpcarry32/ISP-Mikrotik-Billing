// @ts-check
const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
    testDir: './tests/playwright',
    timeout: 30000,
    retries: 0,
    use: {
        headless: true,
        channel: 'chrome',
        baseURL: 'http://billing.localhost',
        screenshot: 'only-on-failure',
        video: 'off',
    },
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'tests/playwright/report' }]],
});
