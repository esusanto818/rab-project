const { chromium } = require('playwright');
const path = require('path');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();
    const outDir = '/home/myadmin/proyekgmn-dev/tmp_bak/playwright_modern_ui';
    
    await page.goto('http://127.0.0.1/rab-project/dev/login.php');
    await page.fill('input[name=\"username\"]', 'admin');
    await page.fill('input[name=\"password\"]', 'admin');
    await page.click('button[type=\"submit\"]');
    await page.waitForTimeout(3000);

    const targets = [
        { name: 'balance_sheet', url: 'http://127.0.0.1/rab-project/dev/views/router.php?id=127' },
        { name: 'profit_loss', url: 'http://127.0.0.1/rab-project/dev/views/router.php?id=128' },
        { name: 'grn', url: 'http://127.0.0.1/rab-project/dev/views/grn.php' }
    ];

    for (const t of targets) {
        await page.goto(t.url, { waitUntil: 'networkidle' });
        await page.screenshot({ path: path.join(outDir, `${t.name}.png`), fullPage: true });
    }
    await browser.close();
})();
