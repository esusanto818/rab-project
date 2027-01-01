const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();

    const consoleErrors = [];
    const pageErrors = [];

    page.on('console', msg => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', err => {
        pageErrors.push(err.message);
    });

    const results = {};
    const outDir = '/home/myadmin/proyekgmn-dev/tmp_bak/playwright_ui_check';
    if (!fs.existsSync(outDir)) fs.mkdirSync(outDir, { recursive: true });

    try {
        console.log('[E2E] Navigating to login...');
        await page.goto('http://127.0.0.1/rab-project/dev/login.php', { waitUntil: 'networkidle' });
        
        // Login
        await page.fill('input[name="username"]', 'admin');
        await page.fill('input[name="password"]', 'admin');
        await page.click('button[type="submit"], input[type="submit"]');
        await page.waitForTimeout(2000);

        const pagesToTest = [
            { name: 'grn', url: 'http://127.0.0.1/rab-project/dev/views/grn.php' },
            { name: 'smart_grn', url: 'http://127.0.0.1/rab-project/dev/views/smart_grn.php' },
            { name: 'whrcv', url: 'http://127.0.0.1/rab-project/dev/views/whrcv.php' },
            { name: 'warehouse_issuing', url: 'http://127.0.0.1/rab-project/dev/views/warehouse.issuing.php' },
            { name: 'material_leftover', url: 'http://127.0.0.1/rab-project/dev/views/material.leftover.php' },
            { name: 'subcon', url: 'http://127.0.0.1/rab-project/dev/views/subcon.php' },
            { name: 'project_invoice', url: 'http://127.0.0.1/rab-project/dev/views/project.invoice.php' }
        ];

        for (const t of pagesToTest) {
            console.log(`[E2E] Testing page: ${t.name} (${t.url})`);
            try {
                await page.goto(t.url, { waitUntil: 'domcontentloaded', timeout: 10000 });
                await page.waitForTimeout(1500);
                const finalUrl = page.url();
                const screenshotPath = path.join(outDir, `${t.name}.png`);
                await page.screenshot({ path: screenshotPath, fullPage: true });
                results[t.name] = { status: 'PASS', finalUrl };
            } catch (err) {
                console.error(`[E2E] Error on ${t.name}:`, err.message);
                results[t.name] = { status: 'FAIL', error: err.message };
            }
        }

    } catch (e) {
        console.error('[E2E] Critical error:', e);
    } finally {
        await browser.close();
        console.log(JSON.stringify({ results, consoleErrors, pageErrors }, null, 2));
    }
})();
