#!/usr/bin/env node
/*
 * Smoke test tampilan RAB-Project.
 *   node smoke.js --login      login manual sekali, simpan sesi (auth.json)
 *   node smoke.js --discover   isi pages.txt dari link menu di dashboard
 *   node smoke.js              cek semua halaman -> out/report.md (exit 1 kalau ada anomali)
 *   node smoke.js --baseline   simpan screenshot sebagai baseline (jalankan saat tampilan sudah benar)
 *   node smoke.js --compare    bandingkan screenshot dengan baseline
 *   node smoke.js --shots      simpan screenshot ke out/ saja
 * Env: BASE_URL (default http://127.0.0.1/rab-project/dev/views/)
 */
const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const readline = require('readline');

const BASE = (process.env.BASE_URL || 'http://127.0.0.1/rab-project/dev/views/').replace(/\/?$/, '/');
const DIR = __dirname;
const STATE = path.join(DIR, 'auth.json');
const OUT = path.join(DIR, 'out');
const BASELINE = path.join(DIR, 'baseline');
const PAGES = path.join(DIR, 'pages.txt');
const args = new Set(process.argv.slice(2));

const ask = q => new Promise(res => {
  const rl = readline.createInterface({ input: process.stdin, output: process.stdout });
  rl.question(q, a => { rl.close(); res(a); });
});

function readPages() {
  return fs.readFileSync(PAGES, 'utf8').split('\n').map(l => l.trim())
    .filter(l => l && !l.startsWith('#'))
    .map(l => { const [label, p] = l.split('|').map(s => s.trim()); return { label, path: p }; });
}

async function login() {
  const browser = await chromium.launch({ headless: false });
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  await page.goto(BASE + 'dashboard.php');
  await ask('Login di browser sampai dashboard tampil, lalu tekan Enter di sini... ');
  await ctx.storageState({ path: STATE });
  await browser.close();
  console.log('Sesi disimpan di', STATE, '(jangan di-commit)');
}

async function discover() {
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ storageState: STATE });
  const page = await ctx.newPage();
  await page.goto(BASE + 'dashboard.php', { waitUntil: 'networkidle' });
  const links = await page.$$eval('a[href*="router?id="]', as =>
    as.map(a => ({ t: (a.textContent || '').trim().replace(/\s+/g, ' '), h: a.getAttribute('href') })));
  const seen = new Map();
  for (const l of links) {
    const m = (l.h || '').match(/router\?id=(\d+)/);
    if (m && l.t && !seen.has(m[1])) seen.set(m[1], l.t);
  }
  const slug = s => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
  const lines = ['# label|path (hasil --discover)', 'dashboard|dashboard.php',
    ...[...seen].map(([id, t]) => `${slug(t)}-${id}|router?id=${id}`)];
  fs.writeFileSync(PAGES, lines.join('\n') + '\n');
  await browser.close();
  console.log(`pages.txt diisi: ${seen.size} halaman menu ditemukan.`);
}

async function domChecks(page, when) {
  const found = await page.evaluate(() => {
    const out = [];
    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
    const seen = new Set();
    let n;
    while ((n = walker.nextNode())) {
      const el = n.parentElement;
      if (!el || ['SCRIPT', 'STYLE', 'NOSCRIPT'].includes(el.tagName)) continue;
      const cs = getComputedStyle(el);
      if (cs.display === 'none' || cs.visibility === 'hidden') continue;
      const t = n.nodeValue.trim();
      if (!t || seen.has(t)) continue;
      seen.add(t);
      if (/^[a-z0-9]+(_[a-z0-9]+)+$/.test(t) && t.length < 30)
        out.push('teks snake_case terlihat (font ikon gagal dimuat?): ' + t);
      if (/\b(tbody|thead|tfoot)\b/i.test(t))
        out.push('sisa tag tampil sebagai teks: ' + t.slice(0, 60));
      if (/(Warning|Notice|Fatal error|Parse error|Deprecated):/.test(t) || /\[object Object\]|\bundefined\b|\bNaN\b/.test(t))
        out.push('teks error/kosong: ' + t.slice(0, 80));
    }
    const ff = getComputedStyle(document.body).fontFamily.toLowerCase();
    if (/^"?times/.test(ff) || ff === 'serif')
      out.push('font body jatuh ke serif default: ' + ff);
    const blue = [...document.querySelectorAll('a')].filter(a =>
      a.offsetParent && getComputedStyle(a).color === 'rgb(0, 0, 238)').length;
    if (blue) out.push(`${blue} link bergaya default browser (biru polos; CSS tema tidak termuat?)`);
    return out;
  });
  return found.map(f => `[${when}] ${f}`);
}

function compare(label) {
  const { PNG } = require('pngjs');
  const pixelmatch = require('pixelmatch');
  const a = path.join(BASELINE, label + '.png');
  const b = path.join(OUT, label + '.png');
  if (!fs.existsSync(a)) return 'baseline belum ada (jalankan --baseline saat tampilan benar)';
  const A = PNG.sync.read(fs.readFileSync(a));
  const B = PNG.sync.read(fs.readFileSync(b));
  if (A.width !== B.width || A.height !== B.height) return 'ukuran screenshot beda dari baseline';
  const diff = new PNG({ width: A.width, height: A.height });
  const n = pixelmatch(A.data, B.data, diff.data, A.width, A.height, { threshold: 0.15 });
  const ratio = n / (A.width * A.height);
  if (ratio > 0.02) {
    fs.writeFileSync(path.join(OUT, label + '.diff.png'), PNG.sync.write(diff));
    return `tampilan berubah ${(ratio * 100).toFixed(1)}% vs baseline (lihat out/${label}.diff.png)`;
  }
  return null;
}

async function checkPage(ctx, { label, path: p }) {
  const page = await ctx.newPage();
  const issues = new Set();
  page.on('response', r => {
    const s = r.status();
    if (s >= 400 && !/favicon/.test(r.url())) issues.add(`HTTP ${s}: ${r.url()}`);
  });
  page.on('requestfailed', r => {
    if (!/favicon/.test(r.url())) issues.add(`REQUEST GAGAL: ${r.url()} (${r.failure() && r.failure().errorText})`);
  });
  page.on('pageerror', e => issues.add('JS error: ' + e.message));
  page.on('console', m => { if (m.type() === 'error') issues.add('console.error: ' + m.text().slice(0, 200)); });

  await page.goto(BASE + p, { waitUntil: 'networkidle', timeout: 45000 })
    .catch(e => issues.add('LOAD: ' + e.message));
  await page.waitForTimeout(1200);

  if (await page.locator('input[type=password]').count())
    issues.add('SESI HABIS: jalankan node smoke.js --login lagi');

  (await domChecks(page, 'load')).forEach(i => issues.add(i));

  // klik baris pertama grid ExtJS 3 supaya panel detail ikut dirender
  const row = page.locator('.x-grid3-row').first();
  if (await row.count()) {
    await row.click({ timeout: 3000 }).catch(() => {});
    await page.waitForTimeout(1000);
    (await domChecks(page, 'setelah klik baris')).forEach(i => issues.add(i));
  }

  if (args.has('--shots') || args.has('--compare') || args.has('--baseline')) {
    const dest = args.has('--baseline') ? BASELINE : OUT;
    fs.mkdirSync(dest, { recursive: true });
    await page.screenshot({ path: path.join(dest, label + '.png') });
    if (args.has('--compare')) {
      const c = compare(label);
      if (c) issues.add('VISUAL: ' + c);
    }
  }
  await page.close();
  return { label, path: p, issues: [...issues] };
}

(async () => {
  if (args.has('--login')) return login();
  if (!fs.existsSync(STATE)) {
    console.error('Belum login. Jalankan: node smoke.js --login');
    process.exit(2);
  }
  if (args.has('--discover')) return discover();

  fs.mkdirSync(OUT, { recursive: true });
  const browser = await chromium.launch();
  const ctx = await browser.newContext({ storageState: STATE, viewport: { width: 1366, height: 768 } });
  const results = [];
  for (const pg of readPages()) {
    const r = await checkPage(ctx, pg);
    results.push(r);
    console.log(`${r.issues.length ? 'ANOMALI' : 'ok     '}  ${r.label}  (${r.issues.length})`);
  }
  await browser.close();

  const bad = results.filter(r => r.issues.length);
  const md = ['# UI smoke report', `Dibuat: ${new Date().toISOString()}`, `Base: ${BASE}`, '',
    `Halaman dicek: ${results.length}, bermasalah: ${bad.length}`, ''];
  for (const r of bad) {
    md.push(`## ${r.label} (${r.path})`);
    r.issues.forEach(i => md.push('- ' + i));
    md.push('');
  }
  fs.writeFileSync(path.join(OUT, 'report.md'), md.join('\n'));
  fs.writeFileSync(path.join(OUT, 'report.json'), JSON.stringify(results, null, 2));
  console.log('\nLaporan: tools/ui-smoke/out/report.md');
  process.exit(bad.length ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
