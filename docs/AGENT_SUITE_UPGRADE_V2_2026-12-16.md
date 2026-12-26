# Audit & Upgrade Agent Suite v2.1.0

## Ringkasan Audit
**Tanggal:** 2026-12-16  
**Tujuan:** Audit dan upgrade menyeluruh pada konfigurasi agent & skill di `~/.claude-templates/agent-suite/` serta sinkronisasi ke `/home/myadmin/proyekgmn-dev/.claude/` agar error pada Tahap 0 tidak pernah terulang lagi.

## File yang Diubah

| File | Status |
|------|--------|
| `.claude-templates/agent-suite/.claude/agents/feature-architect-builder.md` | Diperbarui |
| `.claude-templates/agent-suite/.claude/agents/fullstack-patcher.md` | Diperbarui |
| `.claude-templates/agent-suite/.claude/agents/db-code-auditor.md` | Diperbarui |
| `.claude-templates/agent-suite/.claude/agents/qa-test-engineer.md` | Diperbarui |
| `.claude-templates/agent-suite/.claude/skills/rab-playwright-e2e/SKILL.md` | Dibuat |
| `.claude/agents/feature-architect-builder.md` | Diperbarui |
| `.claude/agents/fullstack-patcher.md` | Diperbarui |
| `.claude/agents/db-code-auditor.md` | Diperbarui |
| `.claude/agents/qa-test-engineer.md` | Diperbarui |

## Temuan & Guardrail yang Ditambahkan

### 1. Stack Proyek Guardrail (proyekGMN)
 ditambahkan ke `feature-architect-builder` dan `fullstack-patcher`:

- **URL Dev Aktual:** `http://127.0.0.1/rab-project/dev/views/router?id=<menu_id>`
- **Database Dev:** `proyekGMN_test` (cek konfigurasi di `php-func/function.all.php`)
- **Acuan Wajib UI & Backend:**
  - `views/m.fiscalconfig.php`, `js/m.fiscalconfig.js`, `php-crud/fiscalconfigCRD.php`

### 2. Hard Gate Larangan Keras
 ditambahkan ke template agent:

- `flex: 1` - tidak boleh digunakan di ExtJS komponen
- `Ext.tab.Panel` - tidak boleh digunakan
- `Ext.form.CompositeField` - tidak boleh digunakan
- `Ext.ux.*` - tidak boleh digunakan tanpa cek dulu di `includes/many-template-icn.php`

### 3. Ekspresi JavaScript Wajib
 ditambahkan ke template agent:

- Gunakan `mainDs` sebagai variabel global (tanpa `var`/`let`) untuk store utama
- Proporsi tinggi grid vs detail panel harus seimbang
- Baris akhir `Ext.onReady`: `document.getElementById('editorWdw').style.display = 'none';`

### 4. Database Idempotency Guardrail
 ditambahkan ke `db-code-auditor`:

- Setiap migrasi SQL wajib `UNIQUE KEY` pada kolom unik
- Gunakan `INSERT INTO table (...) VALUES (...) ON CONFLICT (unique_column) DO NOTHING`
- Pastikan data seed idempotent

### 5. QA Test Engineer Protokol Verifikasi
 ditambahkan ke `qa-test-engineer`:

- Wajib jalankan Playwright headless full-flow:
  1. Login dan role-based landing page
  2. Pastikan modal `SAVE/DISCARD` tertutup
  3. Klik baris -> klik Edit -> uji tombol form
  4. Pastikan 0 `pageerror` & 0 `console.error`
- Visual check wajib sebelum klaim "selesai"

### 6. Skill `rab-playwright-e2e`
 dibuat di template dengan pedoman:

- Target DEV only: `http://127.0.0.1/rab-project/dev/`
- Test journey lengkap: Login -> Create -> Edit -> Verify -> Logout
- Evidence: getComputedStyle() untuk verifikasi warna CSS
- Cache busting wajib: `?v=<?php echo @filemtime(...); ?>`

## Langkah Verifikasi

1. **Syntax Check:** Semua file PHP sudah melewati `php -l`
2. **Diff Check:** Menggunakan `git diff --stat` untuk memverifikasi perubahan
3. **Status:** `git status -s` menunjukkan 9 file yang diubah

## Koneksi ke Memory

- Memperluas [[dash-01-dashboard-sync]] dengan guardrail yang lebih ketat
- Menyimpan referensi ke [[env-verification]] untuk dev URL yang benar