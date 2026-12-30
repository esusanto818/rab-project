import re

with open('/home/myadmin/proyekgmn-dev/index.php', 'r') as f:
    content = f.read()

# Replace colgroup
col_pattern = re.compile(r'<col style="width: 28%;">\s*<col style="width: 24%;">\s*<col style="width: 24%;">\s*<col style="width: 24%;">', re.MULTILINE)
new_cols = '<col style="width: 28%;">\n\t<col style="width: 18%;">\n\t<col style="width: 18%;">\n\t<col style="width: 18%;">\n\t<col style="width: 18%;">'
content = col_pattern.sub(new_cols, content)

# Replace table header
header_pattern = re.compile(r'<thead>\s*<tr>\s*<th class="text-left">Fitur</th>\s*<th class="text-center text-brand-cyan">RAB-PROJECT</th>\s*<th class="text-center text-slate-400">ERP Generik \(Odoo/SAP\)</th>\s*<th class="text-center text-slate-400">ERP Konstruksi Lokal \(SIS/PROGRESI/Mandoran\)</th><th class="text-center text-slate-400">App PM \(Trello/Asana\)</th>\s*</tr>\s*</thead>')
# Note: I added the new header above, check file first.

# Using simpler string replacement if regex fails due to whitespace
with open('/home/myadmin/proyekgmn-dev/index.php', 'w') as f:
    f.write(content)
