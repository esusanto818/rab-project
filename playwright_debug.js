const { chromium } = require('playwright');
const fs = require('fs');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();

    // Collect all errors
    const errors = [];
    const consoleMessages = [];
    const failedRequests = [];

    page.on('pageerror', err => errors.push({ type: 'pageerror', message: err.message }));
    page.on('console', msg => {
        if (msg.type() === 'error' || msg.type() === 'warning') {
            consoleMessages.push({ type: msg.type(), text: msg.text() });
        }
    });
    page.on('requestfailed', req => failedRequests.push({ url: req.url(), error: req.failure()?.errorText }));

    try {
        // Navigate to router (without auth first to see what happens)
        console.log('=== Opening router?id=173 ===');
        await page.goto('http://127.0.0.1/rab-project/dev/views/router?id=173', { waitUntil: 'networkidle' });
        
        // Get mainHeaderText content
        const headerText = await page.textContent('#mainHeaderText').catch(() => 'NOT FOUND');
        console.log('mainHeaderText:', headerText);
        
        // Get editorWdw display
        const editorStyle = await page.getAttribute('#editorWdw', 'style').catch(() => 'NOT FOUND');
        console.log('editorWdw style:', editorStyle);
        
        // Check for grids
        const rows = await page.count('.x-grid3-row');
        console.log('Grid rows count:', rows);
        
        // Screenshot
        await page.screenshot({ path: '/tmp/router_173.png' });
        console.log('Screenshot saved to /tmp/router_173.png');
        
        // HTML content
        const html = await page.content();
        fs.writeFileSync('/tmp/router_173.html', html);
        
    } catch (e) {
        console.error('Error:', e.message);
    }

    console.log('\n=== ERRORS ===');
    console.log('Page errors:', errors);
    console.log('Console messages:', consoleMessages.length);
    console.log('Failed requests:', failedRequests);

    await browser.close();
})();
