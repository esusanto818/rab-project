import os, re, glob, json, urllib.request, urllib.error

HOST = "https://" + "generativelanguage" + ".googleapis.com"
BASE_URL = HOST + "/v1beta/models"

def cari_api_key():
    for p in glob.glob(os.path.expanduser("~/.claude-code-router/*.json")) + glob.glob(os.path.expanduser("~/.ccr/*.json")):
        try:
            with open(p, "r", encoding="utf-8", errors="ignore") as f:
                m = re.search(r'(AIza[0-9A-Za-z\-_]{35})', f.read())
                if m:
                    return m.group(1), p
        except Exception:
            pass
    return None, None

api_key, sumber = cari_api_key()
if not api_key:
    api_key = input("Tempel API Key Gemini Anda lalu tekan Enter: ").strip()
    sumber = "Input Manual"

print(f"\n[OK] API Key dari: {sumber} ({api_key[:8]}...{api_key[-4:]})")
print("Mengambil daftar model dari Google AI Studio...\n")

list_url = f"{BASE_URL}?key={api_key}"
try:
    with urllib.request.urlopen(list_url, timeout=15) as res:
        data = json.loads(res.read().decode("utf-8"))
except urllib.error.HTTPError as e:
    print(f"Gagal mengambil daftar model. HTTP {e.code}: {e.read().decode('utf-8')}")
    exit(1)

models = [
    m["name"].replace("models/", "")
    for m in data.get("models", [])
    if "generateContent" in m.get("supportedGenerationMethods", [])
    and "gemini" in m["name"].lower()
]

print(f"{'NAMA MODEL':<32} | {'STATUS':<16} | {'KETERANGAN'}")
print("-" * 75)

usable = []
for model in models:
    test_url = f"{BASE_URL}/{model}:generateContent?key={api_key}"
    payload = json.dumps({
        "contents": [{"parts": [{"text": "OK"}]}],
        "generationConfig": {"maxOutputTokens": 5}
    }).encode("utf-8")
    req = urllib.request.Request(test_url, data=payload, headers={"Content-Type": "application/json"}, method="POST")
    try:
        with urllib.request.urlopen(req, timeout=10) as res:
            if res.status == 200:
                print(f"{model:<32} | BISA DIPAKAI     | Siap digunakan")
                usable.append(model)
    except urllib.error.HTTPError as e:
        if e.code == 429:
            print(f"{model:<32} | LIMIT (429)      | Kuota gratis habis / Rate limit")
        elif e.code == 404:
            print(f"{model:<32} | TIDAK ADA (404)  | Nama model tidak valid")
        else:
            print(f"{model:<32} | ERROR ({e.code})      | Gagal diakses")
    except Exception as e:
        print(f"{model:<32} | TIMEOUT/ERR      | {str(e)[:25]}")

print("\n" + "=" * 75)
print("MODEL YANG BISA DIPASANG DI AI PROVIDER SETTINGS & CCR:")
for m in usable:
    print(f"  - Default Model (RAB-Project) : {m}")
    print(f"  - CCR Routing                 : GEMINI/{m}\n")
