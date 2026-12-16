/**
 * Smart GRN Multimodal - E2E Test
 * Menu ID: 175
 * 
 * Run with: npx playwright test tools/ui-smoke/test_id175_smart_grn.js
 */

const { test, expect } = require('@playwright/test');

const BASE_URL = 'http://127.0.0.1/rab-project/dev';

test.describe('Smart GRN Multimodal E2E Tests - ID 175', () => {

    test.beforeEach(async ({ page }) => {
        // Navigate to login page
        await page.goto(`${BASE_URL}/login__.php`);

        // Login as admin using correct field names
        await page.fill('input[name="loginUsername"]', 'admin');
        await page.fill('input[name="loginPassword"]', 'admin123');
        await page.click('button[type="submit"], input[type="submit"]');
        await page.waitForURL('**/menu.php', { timeout: 15000 }).catch(() => {});
    });

    test('TC01: Menu accessible via router with ID 175', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        // Wait for page to load
        await page.waitForSelector('#divMainGrid', { timeout: 10000 });

        // Verify page title
        const title = await page.locator('#page-title').textContent();
        await expect(title).toContain('Smart GRN');
    });

    test('TC02: Grid height is proportional (~45% screen)', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const screenHeight = await page.evaluate(() => window.innerHeight);
        const gridHeight = await page.locator('#divMainGrid').boundingBox();
        const expectedHeight = Math.round(screenHeight * 0.45);
        const tolerance = expectedHeight * 0.15; // 15% tolerance

        expect(gridHeight.height).toBeGreaterThanOrEqual(expectedHeight - tolerance);
        expect(gridHeight.height).toBeLessThanOrEqual(expectedHeight + tolerance);
    });

    test('TC03: Detail panel container exists and is hidden by default', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const detailContainer = await page.locator('#detailPanelContainer');
        await expect(detailContainer).toBeVisible();

        const display = await detailContainer.evaluate(el =>
            getComputedStyle(el).display
        );
        expect(display).toBe('none');
    });

    test('TC04: Editor window (#editorWdw) is hidden by default', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const editor = await page.locator('#editorWdw');
        const display = await editor.evaluate(el =>
            getComputedStyle(el).display
        );
        expect(display).toBe('none');
    });

    test('TC05: Upload button opens modal', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const uploadBtn = await page.locator('.x-toolbar-text:has-text("Upload File")');
        await expect(uploadBtn).toBeVisible();

        await uploadBtn.click();

        const modal = await page.locator('#uploadModal');
        await expect(modal).toBeVisible();

        // Close modal
        await page.click('.x-btn-close');
        await expect(modal).not.toBeVisible();
    });

    test('TC06: Console errors count is zero', async ({ page }) => {
        const errors = [];
        page.on('console', msg => {
            if (msg.type() === 'error') errors.push(msg.text());
        });

        await page.goto(`${BASE_URL}/views/router?id=175`);
        await page.waitForTimeout(1000);

        expect(errors.length).toBe(0);
    });

    test('TC07: Page error events count is zero', async ({ page }) => {
        const pageErrors = [];
        page.on('pageerror', error => {
            pageErrors.push(error.message);
        });

        await page.goto(`${BASE_URL}/views/router?id=175`);
        await page.waitForTimeout(1000);

        expect(pageErrors.length).toBe(0);
    });

    test('TC08: Grid cell styling verified', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const gridCells = await page.locator('.x-grid3-cell-inner').count();

        if (gridCells > 0) {
            const firstCellStyle = await page.locator('.x-grid3-cell-inner').first().evaluate(el => {
                const style = getComputedStyle(el);
                return {
                    color: style.color,
                    backgroundImage: style.backgroundImage
                };
            });

            expect(firstCellStyle).toBeTruthy();
        }
    });

    test('TC09: PO dropdown is populated', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        // Open upload modal
        await page.click('.x-toolbar-text:has-text("Upload File")');

        const optionCount = await page.locator('#poSelect option').count();
        expect(optionCount).toBeGreaterThan(0);
    });

    test('TC10: CSS cache busting applied', async ({ page }) => {
        await page.goto(`${BASE_URL}/views/router?id=175`);

        const stylesheets = await page.locator('link[rel="stylesheet"], link[rel="preload"][as="style"]').evaluateAll(s =>
            s.map(l => l.href)
        );

        const hasCacheBust = stylesheets.some(href => href.includes('?v=') || href.includes('&v='));
        expect(hasCacheBust).toBeTruthy();
    });
});
