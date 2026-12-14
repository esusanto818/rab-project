#!/usr/bin/env python3
"""doc_extract.py - ekstrak FAKTA dari kode untuk bahan dokumentasi (tanpa menebak).
Pakai (dari root repo):  python3 tools/doc_extract.py
Hasil: docs/_facts/<modul>.md  +  docs/_facts/_INDEX.md  +  docs/_facts/_MATRIX.md
Modul = pasangan  php-crud/<x>CRD.php  (+ js/<x>.js bila ada).  Read-only terhadap kode."""
import os, re, glob, collections
ROOT = os.getcwd()
OUT = os.path.join(ROOT, 'docs', '_facts'); os.makedirs(OUT, exist_ok=True)
rd = lambda p: open(p, encoding='utf-8', errors='ignore').read()
def lines_of(txt, rx):
    res = []
    for i, l in enumerate(txt.split('\n'), 1):
        m = re.search(rx, l)
        if m: res.append((i, m))
    return res
SQLW = [('INSERT', r'INSERT\s+INTO\s+(?:public\.)?([a-z_0-9]+)'), ('UPDATE', r'\bUPDATE\s+(?:public\.)?([a-z_0-9]+)\s+SET'),
        ('DELETE', r'DELETE\s+FROM\s+(?:public\.)?([a-z_0-9]+)')]
SQLR = r'(?:FROM|JOIN)\s+(?:public\.)?([a-z_][a-z_0-9]*)'
crds = sorted(f for f in glob.glob('php-crud/*CRD.php') if 'allV001' not in f)
matrix = collections.defaultdict(lambda: {'W': set(), 'R': set(), 'rules': set(), 'reftypes': set(), 'calls': set()})
index = []
for f in crds:
    mod = os.path.basename(f)[:-7]
    t = rd(f); nl = t.count('\n') + 1
    out = ['# FAKTA KODE: %s' % mod, '_(otomatis; jangan edit. Sumber: %s, %d baris)_' % (f, nl), '']
    # file terkait
    js = [p for p in ('js/%s.js' % mod, 'js/%s.js' % mod.replace('.', '_')) if os.path.exists(p)]
    vw = [p for p in glob.glob('views/%s.php' % mod)]
    out += ['## File terkait', '- backend: `%s`' % f] + ['- js: `%s`' % p for p in js] + ['- view: `%s`' % p for p in vw] + ['']
    # action/task
    acts = sorted(set(re.findall(r"case\s+'([a-z_0-9]+)'\s*:", t)))
    out += ['## Action/task yang tersedia', ', '.join('`%s`' % a for a in acts) or '-', '']
    # tabel ditulis / dibaca
    W = collections.OrderedDict(); R = set()
    for verb, rx in SQLW:
        for ln, m in lines_of(t, rx):
            W.setdefault(m.group(1), []).append('%s@%d' % (verb, ln))
    for ln, m in lines_of(t, SQLR):
        n = m.group(1)
        if n not in ('select', 'lateral', 'unnest', 'generate_series') and n not in W: R.add(n)
    out += ['## Tabel DITULIS (verb@baris)'] + ['- `%s`: %s' % (k, ', '.join(v[:6])) for k, v in W.items()] + ['']
    out += ['## Tabel DIBACA saja', ', '.join('`%s`' % x for x in sorted(R)) or '-', '']
    # jurnal
    rules = sorted(set(re.findall(r"'(?:rule_code)'\s*=>\s*'([A-Z_0-9]+)'", t)) | set(re.findall(r"\b(?:AutoPostJournal|JrnPost)\(\s*'([A-Z_0-9]+)'", t)))
    refs = sorted(set(re.findall(r"reference_type'\s*=>\s*'([a-z_]+)'", t)) | set(re.findall(r"define\(\s*'[A-Z_]*REF[A-Z_]*'\s*,\s*'([a-z_]+)'", t)))
    posts = [(i, m.group(0)) for i, m in lines_of(t, r'AutoPostJournal\(|JrnPost\(|JrnReverseByRef\(|ReverseJournalByReference\(|PostStockMovement\(|WhPostMovement\(|ReverseStockMovementByReference\(|WhDeleteMovementsByRef\(')]
    out += ['## Autoposting / stok', '- rule_code terlihat: %s' % (', '.join('`%s`' % x for x in rules) or '-'),
            '- reference_type: %s' % (', '.join('`%s`' % x for x in refs) or '-')]
    out += ['- `%s` @baris %d' % (n, i) for i, n in posts[:40]] + ['']
    # status
    st = sorted(set(re.findall(r"'(Draft|Diajukan|Disetujui|Selesai|Dibatalkan|Dikirim|Diganti|Kredit|posted|reversed|open|closed|void|paid|partial|released|Berjalan)'", t)))
    trans = re.findall(r"(\w*TRANSITIONS\w*)", t)
    out += ['## Status/literal yang dipakai', ', '.join('`%s`' % x for x in st) or '-', ('- peta transisi: ' + ', '.join(sorted(set(trans)))) if trans else '', '']
    # panggilan lintas modul
    req = sorted(set(re.findall(r"require(?:_once)?\s+['\"]([^'\"]+)['\"]", t)))
    sess = sorted(set(re.findall(r"sessionStorage\.(?:get|set)Item\('([^']+)'", rd(js[0]) if js else '')))
    ctl = sorted(set(re.findall(r"router\?id=(\d+)", (rd(js[0]) if js else '') + t)))
    out += ['## Hubungan lintas modul (terdeteksi)', '- include/require: %s' % (', '.join('`%s`' % x for x in req) or '-'),
            '- sessionStorage antar-halaman: %s' % (', '.join('`%s`' % x for x in sess) or '-'),
            '- pindah halaman router?id=: %s' % (', '.join(ctl) or '-'), '']
    # aturan validasi (pesan error = aturan bisnis tertulis)
    msgs = []
    for ln, m in lines_of(t, r"(?:throw new \w+|PoBusinessError|WhException)\(\s*['\"]([^'\"]{12,160})"): msgs.append('- baris %d: %s' % (ln, m.group(1)))
    out += ['## Aturan validasi tertulis di kode (pesan error)'] + (msgs[:60] or ['-']) + ['']
    out += ['## Transaksi DB', '- BEGIN: %d, COMMIT: %d, ROLLBACK: %d' % (len(re.findall(r'BEGIN|beginTransaction', t)), len(re.findall(r'COMMIT|commit\(', t)), len(re.findall(r'ROLLBACK|rollBack', t))), '']
    open(os.path.join(OUT, mod + '.md'), 'w', encoding='utf-8').write('\n'.join(out))
    m = matrix[mod]; m['W'] = set(W); m['R'] = R; m['rules'] = set(rules); m['reftypes'] = set(refs)
    index.append((mod, nl, len(acts), len(W), len(rules)))
# INDEX
iv = ['# INDEKS MODUL (otomatis)', '', '| Modul | Baris | #Action | #Tabel ditulis | #Rule jurnal |', '|---|---|---|---|---|'] + ['| %s | %d | %d | %d | %d |' % r for r in index]
open(os.path.join(OUT, '_INDEX.md'), 'w').write('\n'.join(iv))
# MATRIX hubungan: modul A menulis tabel yang dibaca modul B
writers = collections.defaultdict(set); readers = collections.defaultdict(set)
for mod, m in matrix.items():
    for tb in m['W']: writers[tb].add(mod)
    for tb in m['R']: readers[tb].add(mod)
mx = ['# MATRIX KETERGANTUNGAN DATA (otomatis)', '_Modul penulis -> tabel -> modul pembaca (hasil analisis statis; lengkapi dengan telaah manusia)._', '',
      '| Tabel | Ditulis oleh | Dibaca oleh (modul lain) |', '|---|---|---|']
for tb in sorted(set(writers) | set(readers)):
    if not writers[tb]: continue
    other = sorted(readers[tb] - writers[tb])
    mx.append('| `%s` | %s | %s |' % (tb, ', '.join(sorted(writers[tb])), ', '.join(other) or '-'))
mx += ['', '## Rule jurnal per modul', '| Modul | rule_code | reference_type |', '|---|---|---|']
for mod, m in sorted(matrix.items()):
    if m['rules'] or m['reftypes']: mx.append('| %s | %s | %s |' % (mod, ', '.join(sorted(m['rules'])) or '-', ', '.join(sorted(m['reftypes'])) or '-'))
open(os.path.join(OUT, '_MATRIX.md'), 'w').write('\n'.join(mx))
print('OK: %d modul -> %s' % (len(crds), OUT))
