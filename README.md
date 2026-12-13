# PerpusKu

> Perpustakaan: katalog buku, anggota, pinjam & denda otomatis

PerpusKu adalah aplikasi perpustakaan skala sekolah/komunitas: katalog buku per kategori dan rak, keanggotaan, serta sirkulasi pinjam-kembali dengan batas 7 hari dan denda keterlambatan otomatis Rp1.000 per hari.

## Latar belakang & tujuan

Perpustakaan kecil sering mencatat peminjaman di buku tulis sehingga stok di rak tidak akurat dan denda keterlambatan dihitung manual dari ingatan. PerpusKu mengotomatiskan keduanya: stok berkurang saat buku keluar dan bertambah saat kembali, jatuh tempo selalu 7 hari sejak pinjam, dan denda terhitung pasti oleh sistem di bagian Kelola Sirkulasi maupun laporan keterlambatan.

## Target pengguna

Perpustakaan sekolah, perpustakaan desa/komunitas, dan pojok baca yang dikelola guru atau relawan.

## Fitur utama

- Katalog buku dengan kategori, pengarang, penerbit, tahun terbit, stok eksemplar, dan kode rak.
- Keanggotaan siswa, guru, dan umum beserta kontaknya.
- Peminjaman satu form dengan batas otomatis 7 hari; buku habis stok tidak dapat dipinjamkan.
- Pengembalian satu klik dengan perhitungan denda keterlambatan otomatis Rp1.000/hari dan stok buku pulih otomatis.
- Penanda visual keterlambatan pada dashboard, daftar sirkulasi, dan laporan khusus terlambat.
- Statistik: buku terlaris dari catatan sirkulasi dan total denda terkumpul dari pengembalian selesai.
- Modul Kategori Buku: tambah, tampil daftar, cari, ubah, hapus data kategori. Klasifikasi koleksi perpustakaan.
- Modul Buku: tambah, tampil daftar, cari, ubah, hapus data buku. Koleksi buku beserta stok eksemplar di rak.
- Modul Anggota: tambah, tampil daftar, cari, ubah, hapus data anggota. Pengunjung terdaftar peminjam buku.
- Modul Peminjaman: tambah, tampil daftar, cari, ubah, hapus data peminjaman. Arsip sirkulasi buku: pinjam, jatuh tempo, kembali, dan denda.
- Menu Pinjam Buku (`?r=custom&c=pinjam`).
- Menu Kelola Sirkulasi (`?r=custom&c=kelola`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Pustakawan / Admin | Pustakawan Utama |
| `staff` | `staff123` | Petugas | Rudi Petugas |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `kategori_buku` — Kategori Buku: `id`, `nama` (text), `keterangan` (text), `created_at`, `updated_at`.
- `buku` — Buku: `id`, `judul` (text), `pengarang` (text), `penerbit` (text), `tahun` (number), `kategori_id` (ref), `stok` (number), `rak` (text), `created_at`, `updated_at`.
- `anggota` — Anggota: `id`, `nama` (text), `jenis` (options), `telepon` (text), `alamat` (textarea), `created_at`, `updated_at`.
- `peminjaman` — Peminjaman: `id`, `buku_id` (ref), `anggota_id` (ref), `tanggal_pinjam` (date), `jatuh_tempo` (date), `tanggal_kembali` (date), `denda` (money), `status` (options), `created_at`, `updated_at`.

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-kategori_buku.png](docs/screenshots/03-kategori_buku.png)
![04-buku.png](docs/screenshots/04-buku.png)
![05-anggota.png](docs/screenshots/05-anggota.png)
![06-peminjaman.png](docs/screenshots/06-peminjaman.png)
![07-pinjam.png](docs/screenshots/07-pinjam.png)
![08-kelola.png](docs/screenshots/08-kelola.png)
![09-form-tambah.png](docs/screenshots/09-form-tambah.png)
![10-laporan.png](docs/screenshots/10-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- M
- a
- s
- a
-  
- p
- i
- n
- j
- a
- m
-  
- t
- e
- t
- a
- p
-  
- 7
-  
- h
- a
- r
- i
-  
- d
- a
- n
-  
- t
- a
- r
- i
- f
-  
- d
- e
- n
- d
- a
-  
- t
- e
- t
- a
- p
-  
- R
- p
- 1
- .
- 0
- 0
- 0
- /
- h
- a
- r
- i
-  
- u
- n
- t
- u
- k
-  
- s
- e
- m
- u
- a
-  
- j
- e
- n
- i
- s
-  
- a
- n
- g
- g
- o
- t
- a
-  
- p
- a
- d
- a
-  
- v
- e
- r
- s
- i
-  
- i
- n
- i
- ;
-  
- p
- e
- n
- y
- e
- s
- u
- a
- i
- a
- n
-  
- p
- e
- r
-  
- g
- o
- l
- o
- n
- g
- a
- n
-  
- a
- n
- g
- g
- o
- t
- a
-  
- d
- a
- p
- a
- t
-  
- d
- i
- l
- a
- k
- u
- k
- a
- n
-  
- p
- e
- n
- g
- e
- m
- b
- a
- n
- g
- .
-  
- P
- e
- r
- p
- a
- n
- j
- a
- n
- g
- a
- n
-  
- m
- a
- s
- a
-  
- p
- i
- n
- j
- a
- m
-  
- (
- r
- e
- n
- e
- w
- a
- l
- )
-  
- b
- e
- l
- u
- m
-  
- t
- e
- r
- s
- e
- d
- i
- a
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.
