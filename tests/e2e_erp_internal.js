const { chromium } = require('playwright');
(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();
    await page.goto('http://127.0.0.1/rab-project/dev/login.php');
    console.log('Page content:', await page.content());
    await browser.close();
})();
