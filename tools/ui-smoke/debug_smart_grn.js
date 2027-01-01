/**
 * Debug Smart GRN - Capture ALL errors
 */
const { chromium } = require('playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext();
    const page = await context.newPage();

    // Capture ALL errors
    const errors = {
        pageErrors: [],
        consoleErrors: [],
        networkErrors: [],
        warnings: []
    };

    page.on('pageerror', err => errors.pageErrors.push(err.message));
    page.on('console', msg => {
        if (msg.type() === 'error') errors.consoleErrors.push(msg.text());
        if (msg.type() === 'warning') errors.warnings.push(msg.text());
    });
    page.on('requestfailed', req => {
        if (req.response()) {
            const status = req.response().status();
            if (status >= 400) {
                errors.networkErrors.push({
                    url: req.url(),
                    status: status,
                    text: req.failure()?.errorText || 'Unknown error'
                });
            }
        } else {
            errors.networkErrors.push({
                url: req.url(),
                status: 0,
                text: req.failure()?.errorText || 'Request failed'
            });
        }
    });

    try {
        // Navigate to login page
        await page.goto('http://127.0.0.1/rab-project/dev/login__.php');

        // Login as admin using correct field names
        await page.fill('input[name="loginUsername"]', 'admin');
        await page.fill('input[name="loginPassword"]', 'admin123');
        await page.click('button[type="submit"], input[type="submit"]');
        await page.waitForURL('**/menu.php', { timeout: 15000 }).catch(() => {});

        console.log('=== LOGIN COMPLETE ===\n');

        // Navigate to Smart GRN
        await page.goto('http://127.0.0.1/rab-project/dev/views/router?id=175', {
            waitUntil: 'networkidle'
        });

        // Check URL after navigation
        console.log('Current URL:', page.url());

        // Wait for page to load
        await page.waitForTimeout(3000);

        // Check Ext.onReady completion
        const onReadyComplete = await page.evaluate(() => {
            try {
                return typeof window.mainDs !== 'undefined';
            } catch (e) {
                return false;
            }
        });

        // Check editorWdw display
        const editorWdwDisplay = await page.evaluate(() => {
            try {
                const el = document.getElementById('editorWdw');
                return el ? getComputedStyle(el).display : 'NOT_FOUND';
            } catch (e) {
                return 'ERROR: ' + e.message;
            }
        });

        // Check page title
        const pageTitle = await page.title();

        // Check for ExtJS grid
        const hasGrid = await page.locator('.x-grid3').count() > 0;

        // Print results
        console.log('=== VERIFICATION RESULTS ===\n');
        console.log('Page Title:', pageTitle);
        console.log('Ext.onReady Complete (mainDs):', onReadyComplete);
        console.log('editorWdw display:', editorWdwDisplay);
        console.log('Has ExtJS Grid (.x-grid3):', hasGrid);
        console.log('\n=== ERRORS ===\n');
        console.log('Page Errors:', errors.pageErrors.length > 0 ? errors.pageErrors : 'None');
        console.log('Console Errors:', errors.consoleErrors.length > 0 ? errors.consoleErrors : 'None');
        console.log('Network Errors:', errors.networkErrors.length > 0 ? errors.networkErrors : 'None');

        if (errors.warnings.length > 0) {
            console.log('Warnings:', errors.warnings);
        }

        // Take screenshot if there are errors
        if (errors.pageErrors.length > 0 || errors.consoleErrors.length > 0) {
            await page.screenshot({ path: '/tmp/smart_grn_debug.png', fullPage: true });
            console.log('\nScreenshot saved: /tmp/smart_grn_debug.png');
        }

        process.exit(errors.pageErrors.length > 0 || errors.consoleErrors.length > 0 ? 1 : 0);

    } catch (e) {
        console.error('Script Error:', e.message);
        console.error('Stack:', e.stack);
        process.exit(1);
    } finally {
        await browser.close();
    }
})();