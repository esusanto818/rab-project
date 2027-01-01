#!/usr/bin/env node
/**
 * Playwright test khusus untuk verifikasi PagingToolbar ExtJS 3.4.1
 * Targets: router?id=173, 174, 18
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = (process.env.BASE_URL || 'http://127.0.0.1/rab-project/dev/views/').replace(/\/?$/, '/');
const OUT_DIR = path.join(__dirname, 'out_pagingtoolbar');
const SCREENSHOT_DIR = path.join(OUT_DIR, 'screenshots');
const REPORT_FILE = path.join(OUT_DIR, 'report.json');

// Login credentials (dari seed script)
const TEST_USER = { username: 'admin', password: '789' };

const TARGET_IDS = [
  { id: 173, name: 'Purchase Order', path: 'router.php?id=173' },
  { id: 174, name: 'RAB Input', path: 'router.php?id=174' },
  { id: 18, name: 'Dashboard', path: 'router.php?id=18' }
];

async function run() {
  console.log('=== Playwright E2E PagingToolbar Test ===\n');
  console.log('Base URL:', BASE);
  console.log('');

  const results = {
    summary: {},
    pagingToolbar: {}
  };

  fs.mkdirSync(OUT_DIR, { recursive: true });
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

  const browser = await chromium.launch({ headless: true });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();

  // Event listeners
  page.on('pageerror', e => {
    console.log('[PAGE ERROR]', e.message);
  });

  page.on('console', msg => {
    if (msg.type() === 'error') {
      console.log('[CONSOLE ERROR]', msg.text());
    }
  });

  page.on('requestfailed', req => {
    console.log('[REQUEST FAILED]', req.url(), '-', req.failure()?.errorText);
  });

  try {
    // Step 1: Login
    console.log('Step 1: Logging in...');
    await page.goto(BASE + 'login.php', { waitUntil: 'networkidle' });
    await page.fill('input[name="username"]', TEST_USER.username);
    await page.fill('input[name="password"]', TEST_USER.password);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 10000 }).catch(() => {}),
      page.click('button[type="submit"]')
    ]);

    // Check if already on dashboard
    if (!page.url().includes('dashboard.php')) {
      console.log('Attempting to access dashboard...');
      await page.goto(BASE + 'dashboard.php', { waitUntil: 'networkidle' });
    }

    // Step 2: Test each target
    for (const target of TARGET_IDS) {
      console.log(`\n--- Testing ${target.name} (id=${target.id}) ---`);

      try {
        await page.goto(BASE + target.path, { waitUntil: 'networkidle', timeout: 30000 });

        // Take screenshot
        const screenshotPath = path.join(SCREENSHOT_DIR, `paging_${target.id}.png`);
        await page.screenshot({ path: screenshotPath, fullPage: true });
        console.log('Screenshot saved:', screenshotPath);

        // Get PagingToolbar elements
        const pagingToolbarStyles = await page.evaluate(() => {
          const styles = {};

          // Target the paging toolbar buttons
          const buttonSelectors = [
            '.x-tbar-page-first',
            '.x-tbar-page-prev',
            '.x-tbar-page-next',
            '.x-tbar-page-last',
            '.x-tbar-loading'
          ];

          for (const selector of buttonSelectors) {
            const el = document.querySelector(selector);
            if (el) {
              const cs = getComputedStyle(el);
              styles[selector] = {
                width: cs.width,
                height: cs.height,
                padding: cs.padding,
                border: cs.border,
                'background-image': cs.backgroundImage,
                'background-repeat': cs.backgroundRepeat,
                'background-position': cs.backgroundPosition,
                'border-width': cs.borderWidth
              };
            } else {
              styles[selector] = 'NOT_FOUND';
            }
          }

          // Also check the toolbar container
          const toolbar = document.querySelector('.x-toolbar');
          if (toolbar) {
            const cs = getComputedStyle(toolbar);
            styles['.x-toolbar'] = {
              'background-color': cs.backgroundColor,
              'border-style': cs.borderStyle,
              'border-width': cs.borderWidth
            };
          }

          return styles;
        });

        console.log('PagingToolbar Styles:', JSON.stringify(pagingToolbarStyles, null, 2));

        // Verify icon is not repeating
        const iconIssues = await page.evaluate(() => {
          const issues = [];
          const buttonSelectors = [
            '.x-tbar-page-first',
            '.x-tbar-page-prev',
            '.x-tbar-page-next',
            '.x-tbar-page-last'
          ];

          for (const selector of buttonSelectors) {
            const el = document.querySelector(selector);
            if (el) {
              const cs = getComputedStyle(el);
              // Check if background-repeat is not 'no-repeat'
              if (cs.backgroundRepeat && cs.backgroundRepeat !== 'no-repeat' && cs.backgroundRepeat !== 'repeat no-repeat') {
                issues.push(`${selector}: background-repeat is '${cs.backgroundRepeat}'`);
              }
            }
          }
          return issues;
        });

        results.pagingToolbar[target.id] = {
          name: target.name,
          screenshot: screenshotPath,
          styles: pagingToolbarStyles,
          iconIssues: iconIssues,
          pass: iconIssues.length === 0
        };

      } catch (error) {
        console.log(`[ERROR] ${target.name}:`, error.message);
        results.pagingToolbar[target.id] = {
          name: target.name,
          error: error.message,
          pass: false
        };
      }
    }

    // Summary
    const allPass = Object.values(results.pagingToolbar).every(r => r.pass === true);
    results.summary = {
      total: TARGET_IDS.length,
      passed: Object.values(results.pagingToolbar).filter(r => r.pass).length,
      failed: Object.values(results.pagingToolbar).filter(r => !r.pass).length,
      overall: allPass ? 'PASS' : 'FAIL'
    };

    console.log('\n=== SUMMARY ===');
    console.log('Total tests:', results.summary.total);
    console.log('Passed:', results.summary.passed);
    console.log('Failed:', results.summary.failed);
    console.log('Overall:', results.summary.overall);

  } catch (error) {
    console.log('[ERROR]', error.message);
    results.error = error.message;
  }

  await browser.close();

  // Generate report
  fs.writeFileSync(REPORT_FILE, JSON.stringify(results, null, 2));
  console.log('\n=== Report saved to:', REPORT_FILE, '===');

  process.exit(results.summary?.overall === 'PASS' ? 0 : 1);
}

run().catch(e => {
  console.error('Fatal error:', e);
  process.exit(1);
});