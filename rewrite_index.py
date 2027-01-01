with open('/home/myadmin/proyekgmn-dev/index.php', 'r') as f:
    lines = f.readlines()

# Ganti bagian tabel
new_lines = []
in_table = False
table_start = False
for line in lines:
    if '<thead>' in line and '<th class="text-left">Fitur</th>' in lines[lines.index(line)+1]:
        table_start = True
    
    if table_start:
        if '</table>' in line:
            new_lines.append("""<thead>
	<tr>
	<th class="text-left">Fitur</th>
	<th class="text-center text-brand-cyan">RAB-PROJECT</th>
	<th class="text-center text-slate-400">ERP Generik (Odoo/SAP)</th>
	<th class="text-center text-slate-400">ERP Konstruksi Lokal (SIS/PROGRESI/Mandoran)</th>
	<th class="text-center text-slate-400">App PM (Trello/Asana)</th>
	</tr>
	</thead>
	<tbody>
	<tr>
	<td class="text-slate-200 font-semibold">Kontrol RAB vs Progres</td>
	<td class="text-center text-brand-green font-bold">✓ Progress-Gated</td>
	<td class="text-center text-brand-orange">⚠ Kustomisasi</td>
	<td class="text-center text-slate-400">⚠️ Standar / Kurva-S Manual</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Hard-Lock Plafon RAB</td>
	<td class="text-center text-brand-green font-bold">✓ Hard Lock</td>
	<td class="text-center text-brand-orange">⚠ Setup manual</td>
	<td class="text-center text-slate-400">⚠️ Peringatan / Otorisasi Manual</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">AI Task Breakdown</td>
	<td class="text-center text-brand-green font-bold">✓ Otomatis</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">AI Variance Analysis</td>
	<td class="text-center text-brand-green font-bold">✓ + Rekomendasi</td>
	<td class="text-center text-brand-orange">⚠ Angka mentah</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Auto-Jurnal Konstruksi</td>
	<td class="text-center text-brand-green font-bold">✓ Auto-Posting</td>
	<td class="text-center text-brand-orange">⚠ Mapping COA</td>
	<td class="text-center text-slate-400">⚠️ Sebagian / Perlu Mapping</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Konteks Konstruksi ID</td>
	<td class="text-center text-brand-green font-bold">🎯 Lokal ID (AHSP/PPN)</td>
	<td class="text-center text-slate-400">🌐 Umum</td>
	<td class="text-center text-brand-green">✅ Lokal ID (AHSP/PPN)</td>
	<td class="text-center text-slate-400">🌐 Umum</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Smart GRN & AI OCR</td>
	<td class="text-center text-brand-green font-bold">✓ Otomatis OCR & Match</td>
	<td class="text-center text-brand-orange">⚠ Integrasi Pihak ke-3</td>
	<td class="text-center text-rose-400">❌ Input Manual</td>
	<td class="text-center text-rose-400">❌ Tidak ada</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Validasi Visual Progress by AI</td>
	<td class="text-center text-brand-green font-bold">✓ Validasi Visual AI</td>
	<td class="text-center text-brand-orange">⚠ Lampiran pasif</td>
	<td class="text-center text-rose-400">❌ Lampiran Foto Biasa</td>
	<td class="text-center text-rose-400">❌ Hanya upload manual</td>
	</tr>
	<tr>
	<td class="text-slate-200 font-semibold">Biaya Kepemilikan</td>
	<td class="text-center text-brand-green font-bold">✓ Self-Hosted (Free)</td>
	<td class="text-center text-brand-orange">⚠ Lisensi Mahal</td>
	<td class="text-center text-brand-orange">⚠️ SaaS Bulanan (~Rp 2 Jt+/bln) / Lisensi</td>
	<td class="text-center text-brand-orange">⚠ Berlangganan</td>
	</tr>
	</table>""")
            table_start = False
        continue
    new_lines.append(line)

with open('/home/myadmin/proyekgmn-dev/index.php', 'w') as f:
    f.writelines(new_lines)
