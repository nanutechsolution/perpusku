#!/usr/bin/env python3
"""Uji alur khusus PerpusKu: pinjam buku -> kembali (denda dihitung sistem)."""
import http.cookiejar, re, sys, time, urllib.parse, urllib.request

PORT = sys.argv[1] if len(sys.argv) > 1 else "8797"
BASE = f"http://127.0.0.1:{PORT}"
CJ = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(CJ))

def req(method, path, data=None):
    last = None
    for _ in range(3):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(BASE + path, data=body, method=method)
        r.add_header("Connection", "close")
        if body: r.add_header("Content-Type", "application/x-www-form-urlencoded")
        try:
            with op.open(r, timeout=12) as resp:
                return resp.geturl(), resp.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return BASE + path, e.read().decode("utf-8", "replace")
        except Exception as ex:
            last = ex; time.sleep(1.5)
    raise last

def csrf(html):
    m = re.search(r'name="csrf" value="([a-f0-9]{32,})"', html)
    return m.group(1) if m else ""

ok = True
url, html = req("GET", "/index.php?r=login")
url, html = req("POST", "/index.php?r=login", {"csrf": csrf(html), "username": "admin", "password": "admin123"})
print("PASS login" if "dashboard" in url else "FAIL login"); ok = ok and "dashboard" in url

url, html = req("GET", "/index.php?r=custom&c=pinjam")
m = re.search(r'name="buku_id".*?<option value="(\d+)"', html, re.S)
bid = m.group(1) if m else None
m2 = re.search(r'name="anggota_id".*?<option value="(\d+)"', html, re.S)
aid = m2.group(1) if m2 else None
print(("PASS" if bid and aid else "FAIL") + f" buku & anggota tersedia ({bid},{aid})"); ok = ok and bool(bid and aid)

url, html = req("POST", "/index.php?r=custom&c=pinjam_simpan", {"csrf": csrf(html), "buku_id": bid, "anggota_id": aid})
passed = "Dipinjam" in html and "Jatuh tempo" in html or "dipinjamkan" in html
print(("PASS" if passed else "FAIL") + " peminjaman tercatat"); ok = ok and passed

m3 = re.search(r'c=kembali&id=(\d+)', html)
print(("PASS" if m3 else "FAIL") + " tombol kembali tersedia"); ok = ok and bool(m3)
if m3:
    url, html2 = req("GET", "/index.php?r=custom&c=kelola")
    url, html2 = req("POST", f"/index.php?r=custom&c=kembali&id={m3.group(1)}", {"csrf": csrf(html2)})
    passed2 = "diterima kembali" in html2
    print(("PASS" if passed2 else "FAIL") + " pengembalian tercatat (pesan sistem)"); ok = ok and passed2
print("extra_test:", "OK" if ok else "GAGAL")
sys.exit(0 if ok else 1)
