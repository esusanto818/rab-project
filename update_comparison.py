import sys

with open('/home/myadmin/proyekgmn-dev/index.php', 'r') as f:
    lines = f.readlines()

new_content = []
for line in lines:
    if '<th class="text-center text-slate-400">App PM (Trello/Asana)</th>' in line:
        new_content.append(line.replace('App PM (Trello/Asana)', 'ERP Konstruksi Lokal (SIS/PROGRESI/Mandoran)</th><th class="text-center text-slate-400">App PM (Trello/Asana)'))
    elif 'Kontrol Issue vs Progres' in line:
        new_content.append(line)
        new_content.append('	<td class="text-center text-brand-green font-bold">✓ Progress-Gated</td>\n')
        new_content.append('	<td class="text-center text-brand-orange">⚠ Kustomisasi</td>\n')
        new_content.append('	<td class="text-center text-slate-400">⚠️ Standar / Kurva-S Manual</td>\n')
        new_content.append('	<td class="text-center text-rose-400">❌ Tidak ada</td>\n')
        new_content.append('	</tr>\n')
    # ... logic continues, this is too tedious for sed/scripting directly
    # I'll just use a single large Edit block based on the exact Read output.
