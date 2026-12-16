#!/usr/bin/env node
/**
 * Playwright E2E Test for API Key Show/Hide Toggle
 * Target: router?id=173 (AI Provider Settings)
 *
 * Verifies:
 * 1. Edit button is visible
 * 2. API Key input field with Show button appears in edit form
 * 3. Clicking Show button reveals the input (type="text")
 * 4. Clicking Hide button re-hides the input (type="password")
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const BASE = (process.env.BASE_URL || 'http://127.0.0.1/rab-project/dev/').replace(/\/?$/, '/');
const OUT_DIR = path.join(__dirname, 'out_173');
const SCREENSHOT_DIR = path.join(OUT_DIR, 'api_key_toggle_screenshots');
const REPORT_FILE = path.join(OUT_DIR, 'api_key_toggle_report.json');

// Test credentials - from feature documentation
const TEST_USER = {
  username: 'admin',
  password: '789'
};

async function run() {
  console.log('=== Playwright E2E Test: API Key Show/Hide Toggle ===\n');
  console.log('Base URL:', BASE);
  console.log('Target URL:', BASE + 'router.php?id=173');
  console.log('');

  const results = {
    page_errors: [],
    console_errors: [],
    console_warnings: [],
    request_failed: [],
    http_status: [],
    screenshots: {},
    computed_styles: {},
    assertions: []
  };

  fs.mkdirSync(OUT_DIR, { recursive: true });
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

  const browser = await chromium.launch({ headless: true });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();

  // Event listeners
  page.on('pageerror', e => {
    results.page_errors.push(e.message);
    console.log('[PAGE ERROR]', e.message);
  });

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

  page.on('requestfailed', req => {
    const url = req.url();
    const failure = req.failure();
    results.request_failed.push({ url: url, error: failure?.errorText || 'unknown' });
    console.log('[REQUEST FAILED]', url, '-', failure?.errorText);
  });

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
    await page.waitForURL('**/dashboard.php', { timeout: 15000 }).catch(() => {});

    if (!page.url().includes('dashboard.php')) {
      console.log('Attempting to access dashboard...');
      await page.goto(BASE + 'dashboard.php', { waitUntil: 'networkidle' });
    }
    console.log('Login complete.\n');

    // Step 2: Open router?id=173
    console.log('Step 2: Navigating to router?id=173 (AI Provider Settings)...');
    await page.goto(BASE + 'router.php?id=173', { waitUntil: 'networkidle', timeout: 30000 });

    const screenshotPath = path.join(SCREENSHOT_DIR, 'page_173_after_login.png');
    await page.screenshot({ path: screenshotPath, fullPage: true });
    results.screenshots['page_173'] = screenshotPath;
    console.log('Screenshot saved:', screenshotPath);

    // Step 3: Verify page loaded
    const headerText = await page.locator('#mainHeaderText').textContent().catch(() => null);
    if (headerText && headerText.includes('AI')) {
      console.log('✓ Page header verified:', headerText.trim());
      results.assertions.push({ step: 'page_header', status: 'PASS', value: headerText.trim() });
    } else {
      console.log('✗ Page header NOT found or incorrect');
      results.assertions.push({ step: 'page_header', status: 'FAIL', value: headerText });
    }

    // Step 4: Find and click Edit button on first grid row
    console.log('\nStep 3: Finding Edit button...');
    const editButtons = await page.locator('button[xtype="button"]').filter({ hasText: /Edit/i }).count();
    console.log(`Found ${editButtons} Edit button(s)`);

    if (editButtons > 0) {
      await page.locator('button[xtype="button"]').filter({ hasText: /Edit/i }).first().click();
      console.log('✓ Clicked Edit button');
      results.assertions.push({ step: 'edit_button_click', status: 'PASS' });
    } else {
      console.log('✗ No Edit button found');
      results.assertions.push({ step: 'edit_button_click', status: 'FAIL', reason: 'No Edit button found' });

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'no_edit_button.png'), fullPage: true });
    }

    // Wait for form to load
    await page.waitForTimeout(1000);

    // Step 5: Verify Show button is visible next to API Key field
    console.log('\nStep 4: Verifying Show/Hide API Key button...');

    const showButton = await page.locator('button', { hasText: 'Show' }).first();
    const hasShowButton = await showButton.count() > 0;

    if (hasShowButton) {
      console.log('✓ Show button found next to API Key field');
      results.assertions.push({ step: 'show_button_visible', status: 'PASS' });

      const buttonStyles = await showButton.evaluate(el => {
        const cs = window.getComputedStyle(el);
        return {
          color: cs.color,
          backgroundColor: cs.backgroundColor,
          width: cs.width,
          height: cs.height
        };
      });
      console.log('Button computed styles:', buttonStyles);
      results.computed_styles['show_button'] = buttonStyles;

      // Take screenshot before clicking
      await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'before_show_click.png'), fullPage: true });

      // Step 6: Click Show button - input should become type="text"
      console.log('\nStep 5: Clicking Show button...');
      await showButton.click();
      await page.waitForTimeout(200);

      const inputTypeAfterShow = await page.locator('input[name="api_key"]').getAttribute('type');
      console.log('Input type after Show click:', inputTypeAfterShow);

      if (inputTypeAfterShow === 'text') {
        console.log('✓ Input type changed to "text" after clicking Show');
        results.assertions.push({ step: 'input_becomes_text', status: 'PASS', value: inputTypeAfterShow });
      } else {
        console.log('✗ Input type is NOT "text":', inputTypeAfterShow);
        results.assertions.push({ step: 'input_becomes_text', status: 'FAIL', value: inputTypeAfterShow });
      }

      const buttonTextAfterShow = await page.locator('button', { hasText: 'Hide' }).count();
      if (buttonTextAfterShow > 0) {
        console.log('✓ Button text changed to "Hide"');
        results.assertions.push({ step: 'button_text_hide', status: 'PASS' });
      }

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'after_show_click.png'), fullPage: true });

      // Step 7: Click Hide button - input should become type="password"
      console.log('\nStep 6: Clicking Hide button...');
      const hideButton = await page.locator('button', { hasText: 'Hide' });
      await hideButton.click();
      await page.waitForTimeout(200);

      const inputTypeAfterHide = await page.locator('input[name="api_key"]').getAttribute('type');
      console.log('Input type after Hide click:', inputTypeAfterHide);

      if (inputTypeAfterHide === 'password') {
        console.log('✓ Input type changed back to "password"');
        results.assertions.push({ step: 'input_becomes_password', status: 'PASS', value: inputTypeAfterHide });
      } else {
        console.log('✗ Input type is NOT "password":', inputTypeAfterHide);
        results.assertions.push({ step: 'input_becomes_password', status: 'FAIL', value: inputTypeAfterHide });
      }

      const buttonTextAfterHide = await page.locator('button', { hasText: 'Show' }).count();
      if (buttonTextAfterHide > 0) {
        console.log('✓ Button text changed back to "Show"');
        results.assertions.push({ step: 'button_text_show', status: 'PASS' });
      }

      await page.screenshot({ path: path.join(SCREENSHOT_DIR, 'after_hide_click.png'), fullPage: true });
    } else {
      console.log('✗ Show button NOT found');
      results.assertions.push({ step: 'show_button_visible', status: 'FAIL', reason: 'Show button not found' });

      const editorContent = await page.locator('#editorWdw').innerHTML().catch(() => 'NOT FOUND');
      console.log('Editor content preview:', editorContent.substring(0, 1000));
    }

    // Step 8: Close form
    console.log('\nStep 7: Closing form...');
    await page.keyboard.press('Escape').catch(() => {});
    await page.waitForTimeout(500);

  } catch (error) {
    console.log('[ERROR]', error.message);
    console.log('[STACK]', error.stack);
    results.page_errors.push(error.message);
  }

  await browser.close();

  // Generate report
  const report = {
    target_id: 173,
    target_name: 'AI Provider Settings',
    php_url: 'ai_provider_settings.php',
    js_url: 'js/ai_provider_settings.js',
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

  const passed = results.assertions.filter(a => a.status === 'PASS').length;
  const failed = results.assertions.filter(a => a.status === 'FAIL').length;
  console.log('Assertions - PASS:', passed, 'FAIL:', failed);

  console.log('\nAssertions details:');
  results.assertions.forEach(a => {
    console.log(`  - ${a.step}: ${a.status}${a.value ? ` (${a.value})` : ''}${a.reason ? ` - ${a.reason}` : ''}`);
  });

  process.exit(failed > 0 ? 1 : 0);
}

run().catch(e => {
  console.error('Fatal error:', e);
  process.exit(1);
});