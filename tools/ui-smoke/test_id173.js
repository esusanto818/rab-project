#!/usr/bin/env node
/**
 * Playwright test khusus untuk id=173 (Purchase Order)
 * Mengetes: router?id=173 -> purchase.order.php
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = (process.env.BASE_URL || 'http://127.0.0.1/rab-project/dev/views/').replace(/\/?$/, '/');
const OUT_DIR = path.join(__dirname, 'out_173');
const SCREENSHOT_DIR = path.join(OUT_DIR, 'screenshots');
const REPORT_FILE = path.join(OUT_DIR, 'report.json');

// Login credentials (dari create_admin.sql di feature-monitor)
const TEST_USER = {
  username: 'admin',
  password: '789'
};

async function run() {
  console.log('=== Playwright E2E Test for id=173 (Purchase Order) ===\n');
  console.log('Base URL:', BASE);
  console.log('Target URL:', BASE + 'router.php?id=173');
  console.log('');

  // Create output directories
  fs.mkdirSync(OUT_DIR, { recursive: true });
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

  const browser = await chromium.launch({ headless: true });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();

  const results = {
    page_errors: [],
    console_errors: [],
    console_warnings: [],
    request_failed: [],
    http_status: [],
    screenshots: {},
    innerHTML: {}
  };

  // Collect page errors
  page.on('pageerror', e => {
    results.page_errors.push(e.message);
    console.log('[PAGE ERROR]', e.message);
  });

  // Collect console messages
  page.on('console', msg => {
    const text = msg.text().slice(0, 500);
    if (msg.type() === 'error') {
      results.console_errors.push(text);
      console.log('[CONSOLE ERROR]', text);
    } else if (msg.type() === 'warning') {
      results.console_warnings.push(text);
      console.log('[CONSOLE WARN]', text);
    }
  });

  // Collect request failures
  page.on('requestfailed', req => {
    const url = req.url();
    const failure = req.failure();
    results.request_failed.push({ url: url, error: failure?.errorText || 'unknown' });
    console.log('[REQUEST FAILED]', url, '-', failure?.errorText);
  });

  // Collect HTTP status for .js and .php requests
  page.on('response', resp => {
    const url = resp.url();
    if (url.includes('.js') || url.includes('.php') || url.includes('router')) {
      const status = resp.status();
      results.http_status.push({ url: url, status: status });
      if (status >= 400) {
        console.log('[HTTP ERROR]', status, url);
      }
    }
  });

  try {
    // Step 1: Login
    console.log('Step 1: Logging in...');
    await page.goto(BASE + 'login.php', { waitUntil: 'networkidle' });
    await page.fill('input[name="username"]', TEST_USER.username);
    await page.fill('input[name="password"]', TEST_USER.password);
    await page.click('button[type="submit"]');
    await page.waitForURL('**/dashboard.php', { timeout: 10000 }).catch(() => {
      console.log('Login may have failed or redirected differently');
    });

    // Check if already on dashboard
    if (!page.url().includes('dashboard.php')) {
      console.log('Attempting to access dashboard...');
      await page.goto(BASE + 'dashboard.php', { waitUntil: 'networkidle' });
    }

    // Step 2: Open router?id=173
    console.log('Step 2: Navigating to router?id=173...');
    await page.goto(BASE + 'router.php?id=173', { waitUntil: 'networkidle', timeout: 30000 });

    // Take screenshot
    const screenshotPath = path.join(SCREENSHOT_DIR, 'page_173.png');
    await page.screenshot({ path: screenshotPath, fullPage: true });
    results.screenshots['page_173'] = screenshotPath;
    console.log('Screenshot saved:', screenshotPath);

    // Get innerHTML of specific elements
    const headerText = await page.locator('#mainHeaderText').innerHTML().catch(() => null);
    const editorContent = await page.locator('#editorWdw').innerHTML().catch(() => null);

    if (headerText) {
      results.innerHTML['mainHeaderText'] = headerText;
      console.log('\n#mainHeaderText innerHTML:', headerText);
    }
    if (editorContent) {
      results.innerHTML['editorWdw'] = editorContent;
      console.log('\n#editorWdw innerHTML (truncated):', editorContent.substring(0, 500) + '...');
    }

    // Wait a bit for any async JS
    await page.waitForTimeout(2000);

    // Check for session expiry
    const passwordField = await page.locator('input[type="password"]');
    const hasPasswordField = await passwordField.count();
    if (hasPasswordField > 0) {
      console.log('\n[WARNING] Password field found - session may have expired');
      results.page_errors.push('Session expired - login page shown');
    }

    // Get computed styles for verification (if elements exist)
    const computedStyles = await page.evaluate(() => {
      const styles = {};
      const header = document.querySelector('#mainHeaderText');
      if (header) {
        const cs = getComputedStyle(header);
        styles.mainHeaderText = {
          color: cs.color,
          backgroundColor: cs.backgroundColor,
          fontSize: cs.fontSize
        };
      }
      const body = document.body;
      if (body) {
        const cs = getComputedStyle(body);
        styles.body = {
          backgroundColor: cs.backgroundColor,
          color: cs.color
        };
      }
      return styles;
    });
    console.log('\nComputed Styles:', JSON.stringify(computedStyles, null, 2));

  } catch (error) {
    console.log('[ERROR]', error.message);
    results.page_errors.push(error.message);
  }

  await browser.close();

  // Generate report
  const report = {
    target_id: 173,
    target_name: 'Purchase Order',
    php_url: 'purchase.order.php',
    js_url: 'purchase.order.js',
    test_results: results,
    timestamp: new Date().toISOString()
  };

  fs.writeFileSync(REPORT_FILE, JSON.stringify(report, null, 2));
  console.log('\n=== Report saved to:', REPORT_FILE, '===');

  // Summary
  console.log('\n=== SUMMARY ===');
  console.log('Page Errors:', results.page_errors.length);
  console.log('Console Errors:', results.console_errors.length);
  console.log('Console Warnings:', results.console_warnings.length);
  console.log('Request Failures:', results.request_failed.length);
  console.log('HTTP 4xx/5xx:', results.http_status.filter(s => s.status >= 400).length);

  process.exit(0);
}

run().catch(e => {
  console.error('Fatal error:', e);
  process.exit(1);
});