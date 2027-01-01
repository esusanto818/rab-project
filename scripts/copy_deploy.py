import shutil
import os
import sys

def copy_files(src_root, dest_root):
    # Dapatkan file dari git status (file yang dimodifikasi atau baru)
    files_to_copy = [
        "php-crud/", "js/", "css/app-theme.css", "includes/",
        "scripts/", "sql/migrations/", "php-func/", "views/"
    ]

    # Exclude list
    exclude_dirs = [
        ".git", "uploads", "tmp_bak", "node_modules",
        "config.php", "koneksi.php", ".env"
    ]

    for item in files_to_copy:
        src_path = os.path.join(src_root, item)
        dest_path = os.path.join(dest_root, item)

        if os.path.isdir(src_path):
            if not os.path.exists(dest_path):
                os.makedirs(dest_path, exist_ok=True)
            for root, dirs, files in os.walk(src_path):
                # Filter dirs
                dirs[:] = [d for d in dirs if d not in exclude_dirs]

                for file in files:
                    # Skip config files
                    if file in ["config.php", "koneksi.php", ".env"]:
                        continue

                    src_file = os.path.join(root, file)
                    rel_path = os.path.relpath(src_file, src_root)
                    dest_file = os.path.join(dest_root, rel_path)

                    os.makedirs(os.path.dirname(dest_file), exist_ok=True)
                    shutil.copy2(src_file, dest_file)
        else:
            # File individual
            os.makedirs(os.path.dirname(dest_path), exist_ok=True)
            shutil.copy2(src_path, dest_path)

copy_files("/home/myadmin/proyekgmn-dev", "/home/myadmin/proyekgmn")
