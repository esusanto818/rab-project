# Dipakai semua patch. Hanya DEV.
set -euo pipefail
ROOT="$(realpath "${RAB_ROOT:-/home/myadmin/proyekgmn-dev}")"
die(){ echo "GAGAL: $*" >&2; exit 1; }
[ "$(basename "$ROOT")" != "proyekgmn" ] || die "ini folder LIVE"
cd "$ROOT"
[ "$(git rev-parse --abbrev-ref HEAD)" = "dev" ] || die "branch bukan dev"
BK="$ROOT/backups/patch_audit/$(basename "$0" .sh)_$(date +%Y%m%d_%H%M%S)"
FILES=()
backup(){ mkdir -p "$BK/$(dirname "$1")"; cp -p "$1" "$BK/$1"; FILES+=("$1"); }
restore(){ for f in "${FILES[@]}"; do cp -p "$BK/$f" "$f"; done; echo "Dikembalikan dari $BK" >&2; }
# edit <file> <mode: replace|cut> ; argumen lewat env A (dicari) dan B (pengganti / batas akhir)
edit(){
  php -r '
  [$f,$m]=[$argv[1],$argv[2]]; $s=file_get_contents($f); $a=getenv("A"); $b=getenv("B");
  if($m==="replace" && $b!=="" && strpos($s,$b)!==false){echo "sudah diterapkan: $f\n";exit(0);}
  $n=substr_count($s,$a);
  if($m==="cut" && $n===0){echo "sudah diterapkan: $f\n";exit(0);}
  if($n!==1){fwrite(STDERR,"anchor ditemukan $n kali di $f\n");exit(1);}
  if($m==="replace"){$s=str_replace($a,$b,$s);}
  else{$i=strpos($s,$a);$j=strpos($s,$b,$i);if($j===false){fwrite(STDERR,"batas akhir tidak ada\n");exit(1);}$s=substr($s,0,$i).substr($s,$j);}
  file_put_contents($f,$s); echo "diubah: $f\n";' "$1" "$2"
}
lint(){ for f in "${FILES[@]}"; do case "$f" in *.php) php -l "$f" >/dev/null || { restore; die "syntax error $f"; };; esac; done; echo "OK. Backup: $BK"; }
trap 'rc=$?; [ $rc -ne 0 ] && [ ${#FILES[@]} -gt 0 ] && restore' EXIT
