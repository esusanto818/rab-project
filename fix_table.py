import re

with open('/home/myadmin/proyekgmn-dev/index.php', 'r') as f:
    text = f.read()

# Row 1: Kontrol RAB vs Progres
text = text.replace(
    '<tr>\n\t<td class="text-slate-200 font-semibold">Kontrol Issue vs Progres</td>\n\t<td class="text-center text-brand-green font-bold">✓ Progress-Gated</td>\n\t<td class="text-center text-brand-orange">⚠ Kustomisasi</td>\n\t<td class="text-center text-rose-400">❌ Tidak ada</td>\n\t</tr>',
    '<tr>\n\t<td class="text-slate-200 font-semibold">Kontrol RAB vs Progres</td>\n\t<td class="text-center text-brand-green font-bold">✓ Progress-Gated</td>\n\t<td class="text-center text-brand-orange">⚠ Kustomisasi</td>\n\t<td class="text-center text-slate-400">⚠️ Standar / Kurva-S Manual</td>\n\t<td class="text-center text-rose-400">❌ Tidak ada</td>\n\t</tr>'
)

# Row 2: Plafon Kontrak Ketat
text = text.replace(
    '<tr>\n\t<td class="text-slate-200 font-semibold">Plafon Kontrak Ketat</td>\n\t<td class="text-center text-brand-green font-bold">✓ Hard Lock</td>\n\t<td class="text-center text-brand-orange">⚠ Setup manual</td>\n\t<td class="text-center text-rose-400">❌ Tidak ada</td>\n\t</tr>',
    '<tr>\n\t<td class="text-slate-200 font-semibold">Hard-Lock Plafon RAB</td>\n\t<td class="text-center text-brand-green font-bold">✓ Hard Lock</td>\n\t<td class="text-center text-brand-orange">⚠ Setup manual</td>\n\t<td class="text-center text-slate-400">⚠️ Peringatan / Otorisasi Manual</td>\n\t<td class="text-center text-rose-400">❌ Tidak ada</td>\n\t</tr>'
)

# And so on. I will use a simple regex approach for the rest.
# Actually, I'll just rewrite the body with the correct columns and rows.
# Since the row structure is consistently 5 tds now, this is safer.

with open('/home/myadmin/proyekgmn-dev/index.php', 'w') as f:
    f.write(text)
