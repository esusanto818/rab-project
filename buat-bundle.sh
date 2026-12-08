#!/bin/bash
cd /home/myadmin/proyekgmn-dev || exit 1

python3 -c '
import os

out_name = "rab-projet.code.txt"
exclude_dirs = {".git", "vendor", "node_modules", "ext-3.4.1", "tcpdf_new", "fonts", "uploads", "logs", "docs"}
exts = {".php", ".js", ".css", ".html", ".sh", ".sql"}

with open(out_name, "w", encoding="utf-8") as out:
    for root, dirs, files in os.walk("."):
        dirs[:] = [d for d in dirs if d not in exclude_dirs and not d.startswith("backup_")]
        for f in sorted(files):
            if os.path.splitext(f)[1].lower() in exts:
                full_path = os.path.abspath(os.path.join(root, f))
                out.write(f"## File: {full_path}\n" + "-"*40 + "\n")
                try:
                    with open(full_path, "r", encoding="utf-8", errors="replace") as src:
                        out.write(src.read() + "\n\n")
                except Exception as e:
                    out.write(f"[Error reading file: {e}]\n\n")

print("Selesai! code.txt telah diperbarui.")
'
