#!/usr/bin/env python3
"""RAB-Project CSS-only audit patch. DEV only; guarded, backed up, and idempotent."""
from pathlib import Path
from datetime import datetime
import shutil
import subprocess
import sys
import re

DEV_ROOT = Path('/home/myadmin/proyekgmn-dev')
LIVE_ROOT = Path('/home/myadmin/proyekgmn')
FILES = ('css/app-theme.css', 'css/logWdw.css', 'css/popUp.css', 'css/theme-sync.css')

DASHBOARD_MARKER = '/* ===== PALETTE DEFINITION (DARK - TIDAK DIUBAH) ===== */'


def fail(message):
    raise RuntimeError(message)


def strip_css_style_wrapper(text, rel):
    opens = len(re.findall(r'<style\s*>', text, flags=re.I))
    closes = len(re.findall(r'</style\s*>', text, flags=re.I))
    if opens == 0 and closes == 0:
        return text
    if opens != 1 or closes != 1:
        fail(f'{rel}: wrapper <style> tidak berpasangan/tidak tunggal ({opens}/{closes})')
    # These two legacy files are expected to have a wrapper at the first and last line.
    text2 = re.sub(r'^\s*<style\s*>\s*', '', text, count=1, flags=re.I)
    text2 = re.sub(r'\s*</style\s*>\s*$', '\n', text2, count=1, flags=re.I)
    if re.search(r'</?style\b', text2, flags=re.I):
        fail(f'{rel}: masih ada tag style setelah pembersihan')
    return text2


def transform_app_theme(text):
    # A missing CSS custom property invalidates the whole background-color declaration.
    old_primary = 'background-color: var(--accent-primary);'
    new_primary = 'background-color: var(--accent-primary, #0d9488);'
    old_hover = 'background-color: var(--accent-hover);'
    new_hover = 'background-color: var(--accent-primary-hover, #0f766e);'

    if old_primary in text:
        if text.count(old_primary) != 1 or new_primary in text:
            fail('app-theme.css: kondisi token --accent-primary tidak sesuai snapshot')
        text = text.replace(old_primary, new_primary, 1)
    elif text.count(new_primary) != 1:
        fail('app-theme.css: deklarasi tombol .btn-primary tidak ditemukan/ambigu')

    if old_hover in text:
        if text.count(old_hover) != 1 or new_hover in text:
            fail('app-theme.css: kondisi token hover tidak sesuai snapshot')
        text = text.replace(old_hover, new_hover, 1)
    elif text.count(new_hover) != 1:
        fail('app-theme.css: deklarasi hover .btn-primary tidak ditemukan/ambigu')

    # Do not deduplicate repeated dashboard blocks in this patch: their later position
    # may intentionally restore dashboard styles after intervening button rules.
    return text


def transform_log_css(text, rel):
    text = strip_css_style_wrapper(text, rel)
    old = '    color            : #FFF;\n    background-color : #FFF;'
    new = ('    color            : var(--app-text, #f1eee8);\n'
           '    background-color : var(--app-surface, #1e293b);')
    if old in text:
        if text.count(old) != 1 or new in text:
            fail(f'{rel}: blok kontras #logFormMain tidak sesuai snapshot')
        text = text.replace(old, new, 1)
    elif new not in text:
        fail(f'{rel}: blok #logFormMain tidak ditemukan')
    return text


def transform_theme_sync(text):
    pairs = (
        ('[data-theme="dark-warm-obsidian"] {',
         '[data-theme="dark-warm-obsidian"], html[data-theme="dark"] {'),
        ('[data-theme="light-soft-sage"] {',
         '[data-theme="light-soft-sage"], html[data-theme="light"] {'),
    )
    for old, new in pairs:
        old_count = text.count(old)
        new_count = text.count(new)
        if old_count:
            if new_count or old_count != 2:
                fail(f'theme-sync.css: jumlah selector {old!r} tidak sesuai ({old_count})')
            text = text.replace(old, new)
        elif new_count != 2:
            fail(f'theme-sync.css: selector canonical {new!r} tidak ditemukan/ambigu')
    return text


def transform_file(rel, text):
    if rel == 'css/app-theme.css':
        return transform_app_theme(text)
    if rel == 'css/logWdw.css':
        return transform_log_css(text, rel)
    if rel == 'css/popUp.css':
        return strip_css_style_wrapper(text, rel)
    if rel == 'css/theme-sync.css':
        return transform_theme_sync(text)
    fail(f'File di luar whitelist: {rel}')


def main():
    try:
        root = Path.cwd().resolve()
        if root != DEV_ROOT.resolve():
            fail(f'Jalankan hanya dari {DEV_ROOT}; direktori sekarang: {root}')
        if root == LIVE_ROOT.resolve() or LIVE_ROOT.resolve() in root.parents:
            fail('Direktori LIVE terdeteksi; patch dibatalkan')
        if not (root / '.git').exists():
            fail('Folder .git tidak ditemukan; bukan working tree DEV yang diharapkan')
        branch = subprocess.run(['git', 'branch', '--show-current'], cwd=root,
                                text=True, capture_output=True, check=True).stdout.strip()
        if branch != 'dev':
            fail(f'Branch harus dev, ditemukan: {branch!r}')

        originals = {}
        changed = {}
        for rel in FILES:
            path = root / rel
            if not path.is_file():
                fail(f'File tidak ditemukan: {rel}')
            before = path.read_text(encoding='utf-8')
            after = transform_file(rel, before)
            originals[rel] = before
            changed[rel] = after

        changed = {rel: value for rel, value in changed.items() if value != originals[rel]}
        if not changed:
            print('Tidak ada perubahan diperlukan; patch sudah diterapkan.')
            return 0

        stamp = datetime.now().strftime('%Y%m%d_%H%M%S')
        backup_dir = root / 'backups' / f'css_audit_{stamp}'
        backup_dir.mkdir(parents=True, exist_ok=False)
        for rel in changed:
            dst = backup_dir / rel
            dst.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(root / rel, dst)

        # All assertions and transformations are complete before the first write.
        for rel, content in changed.items():
            (root / rel).write_text(content, encoding='utf-8')

        # Optional full parser check; patch itself does not depend on tinycss2.
        try:
            import tinycss2
            for rel in FILES:
                parsed = tinycss2.parse_stylesheet(changed.get(rel, originals[rel]),
                                                   skip_whitespace=True, skip_comments=True)
                errors = [r for r in parsed if r.type == 'error']
                if errors:
                    fail(f'{rel}: CSS parser error: ' + '; '.join(e.message for e in errors[:5]))
        except ImportError:
            print('INFO: tinycss2 tidak tersedia; validasi parser dilewati.')

        check = subprocess.run(['git', 'diff', '--check'], cwd=root,
                               text=True, capture_output=True)
        if check.returncode != 0:
            print(check.stdout)
            print(check.stderr, file=sys.stderr)
            fail('git diff --check gagal. Backup tersedia; jangan lanjutkan sebelum diperiksa.')

        print('PATCH CSS DEV BERHASIL')
        print('Branch:', branch)
        print('Backup:', backup_dir)
        print('File berubah:')
        for rel in changed:
            print(' -', rel)
        print('\nValidasi: transformasi terverifikasi; git diff --check: OK')
        print('Catatan: belum menggantikan uji visual dashboard, modal, tombol, dan grid.')
        return 0
    except Exception as exc:
        print('PATCH DIBATALKAN:', exc, file=sys.stderr)
        return 1


if __name__ == '__main__':
    sys.exit(main())
