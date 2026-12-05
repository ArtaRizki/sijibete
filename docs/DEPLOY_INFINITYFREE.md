# Panduan Deploy CBT Sekolah (Web-Only Demo) ke InfinityFree

> [!IMPORTANT]
> Panduan ini khusus untuk **demo Web via browser (1–2 penguji)**.
> Aplikasi **Flutter Mobile (`/api/v1/*`) tidak dapat terhubung** ke InfinityFree gratis karena proteksi anti-bot JavaScript (`aes.js`) dari InfinityFree memblokir request HTTP client non-browser.

---

## Yang Sudah Disiapkan Otomatis

1. **Perbaikan di Kode Laravel (`backend-laravel/`):**
   - **Route Fallback `/storage/{path}`** di `routes/web.php` (pengganti `php artisan storage:link` karena `symlink()` diblokir di InfinityFree), lengkap dengan proteksi path-traversal.
   - Menonaktifkan konflik route `storage.local` di `config/filesystems.php` (`'serve' => false`) agar gambar soal di `storage/app/public/` tidak kena `403 Forbidden`.
   - **`trustProxies('*')`** di `bootstrap/app.php` dan **`URL::forceScheme('https')`** otomatis di `AppServiceProvider.php` jika `APP_URL` menggunakan `https://` (mencegah error Mixed Content / 419 Livewire di belakang proxy SSL).
2. **Folder Siap Upload (`deploy-infinityfree/`):**
   - `deploy-infinityfree/htdocs/` — Paket produksi lengkap (`vendor/` sudah `--no-dev --optimize-autoloader`, aset Vite `public/build/` sudah di-build, `.htaccess` root & `storage/.htaccess` sudah terpasang, `.env` sudah terisi `APP_KEY` baru, tanpa cache path Windows).
     - **Total Inodes:** `10.362` (aman jauh di bawah batas InfinityFree `30.019`).
     - **Total Ukuran:** `48,94 MB` (file terbesar `1,20 MB`, jauh di bawah batas `10 MB`/file).
   - `deploy-infinityfree/cbt_sekolah_infinityfree.sql` — Dump database bersih (`50 KB`, 27 tabel + data demo, sudah diuji import sukses dan bebas `CREATE DATABASE` / `DEFINER`).

---

## Langkah 1 — Buat Database MySQL & Import `.sql`

1. Login ke **InfinityFree Client Area** -> pilih akun hosting -> buka **Control Panel (VistaPanel)**.
2. Masuk ke menu **MySQL Databases**.
3. Buat database baru (misalnya `cbt`), lalu catat 4 informasi ini:
   - **MySQL Hostname:** contoh `sql308.infinityfree.com`
   - **Database Name:** contoh `if0_38123456_cbt`
   - **MySQL Username:** contoh `if0_38123456`
   - **MySQL Password:** lihat di **Client Area -> Account Details -> Password (Show/Hide)** (sama dengan password akun FTP/hosting).
4. Masih di menu **MySQL Databases**, klik tombol **phpMyAdmin** di sebelah database yang baru dibuat.
5. Di phpMyAdmin, klik tab **Import** -> pilih file `deploy-infinityfree/cbt_sekolah_infinityfree.sql` -> klik **Import / Go** di bagian bawah.
6. Pastikan 27 tabel berhasil ter-import tanpa error.

---

## Langkah 2 — Edit File `.env` Sebelum Upload

Buka file `deploy-infinityfree/htdocs/.env` dengan Notepad / VS Code, lalu ubah **5 baris** ini saja (`APP_KEY` sudah terisi otomatis, jangan dihapus):

```dotenv
APP_URL=https://namadomainanda.rf.gd

DB_HOST=sqlXXX.infinityfree.com
DB_DATABASE=if0_XXXXXXXX_cbt
DB_USERNAME=if0_XXXXXXXX
DB_PASSWORD=PASSWORD_HOSTING_ANDA
```

> [!TIP]
> - Jika **belum** mengaktifkan Free SSL di InfinityFree, gunakan `http://namadomainanda.rf.gd` di `APP_URL`.
> - Jika **sudah** mengaktifkan Free SSL, gunakan `https://namadomainanda.rf.gd` — Laravel akan otomatis memaksa skema HTTPS untuk semua aset & Livewire.
> - Driver `SESSION_DRIVER=file`, `CACHE_STORE=file`, dan `QUEUE_CONNECTION=sync` sudah diset agar hemat koneksi MySQL InfinityFree.

---

## Langkah 3 — Upload ke `/htdocs/` via FileZilla (FTP)

> [!WARNING]
> **Jangan gunakan Web File Manager bawaan browser** untuk meng-upload ~8.900 file karena pasti timeout. Gunakan **FileZilla Client**.

1. Buka **FileZilla** dan isi koneksi FTP dari **Client Area InfinityFree -> FTP Details**:
   - **Host:** `ftpupload.net`
   - **Username:** `if0_XXXXXXXX`
   - **Password:** password akun hosting
   - **Port:** `21`
2. Atur **Edit -> Settings -> Transfers -> Maximum simultaneous transfers = `2` atau `3`** (agar FTP tidak diputus otomatis oleh InfinityFree).
3. Di panel kanan (Remote site), masuk ke folder `/htdocs/`. Hapus file bawaan `index2.html` jika ada.
4. Di panel kiri (Local site), buka folder `deploy-infinityfree/htdocs/`.
5. Pilih **semua isi** di dalam `deploy-infinityfree/htdocs/` (termasuk file tersembunyi `.htaccess` dan `.env`), lalu drag & upload langsung ke `/htdocs/` di server.
   - Struktur akhir di server harus seperti ini:
     - `/htdocs/.htaccess`
     - `/htdocs/.env`
     - `/htdocs/app/`
     - `/htdocs/bootstrap/`
     - `/htdocs/public/`
     - `/htdocs/storage/`
     - `/htdocs/vendor/`
6. Setelah upload selesai, pastikan folder `/htdocs/storage/` (beserta subfoldernya) dan `/htdocs/bootstrap/cache/` memiliki permission `755` (atau `775`).

---

## Langkah 4 — Uji Akses & Login Akun Demo

Buka browser dan kunjungi:
- **Panel Admin / Guru:** `https://namadomainanda.rf.gd/login`
- **Portal Ujian Murid:** `https://namadomainanda.rf.gd/ujian/masuk`

### Akun Demo (Sudah Ada di SQL Dump)

| Role | Email / NISN | Password / Token | Keterangan |
| --- | --- | --- | --- |
| **Super Admin** | `admin@cbt.local` | `password` | Kelola sekolah, bank soal & laporan lintas sekolah |
| **Admin Sekolah** | `adminsekolah@cbt.local` | `password` | NPSN `235432423`, TA `2025/2026 Genap` |
| **Guru / Wali Kelas / Pengawas** | `guru@cbt.local` | `password` | Sari Anggraini (Wali Kelas `VII A` & Pengawas) |
| **Guru 2** | `guru2@cbt.local` | `password` | Budi Santoso |
| **Murid (Siap Ujian)** | NISN `12121213` (`Nadia Putri`) / `12121214` (`Rizky Pratama`) | Token `CBT26X` | 10 soal (5 tipe), durasi 10 menit |
| **Murid (Sudah Submit)** | NISN `12121212` (`Angga`) | — | Sampel hasil ujian untuk demo Koreksi Essay & Nilai |

> [!NOTE]
> **Jika muncul pesan jadwal ujian belum dimulai / sudah lewat saat murid memasukkan token `CBT26X`:**
> Tanggal jadwal demo di SQL dump adalah `2026-12-03`. Login sebagai **Admin Sekolah** (`adminsekolah@cbt.local`), buka menu **Jadwal Ujian -> Detail**, lalu ubah **Tanggal Ujian** (dan rentang tanggal Periode Ujian jika perlu) ke tanggal hari ini di server.

---

## Troubleshooting Singkat

- **Error 500 Blank:** Ubah sementara `APP_DEBUG=true` di `/htdocs/.env` untuk melihat pesan error detailnya, atau baca `/htdocs/storage/logs/laravel.log` lewat FileZilla. Jangan lupa kembalikan `APP_DEBUG=false` setelah selesai.
- **Error 419 Page Expired saat Login / Livewire:** Pastikan `APP_URL` di `.env` persis sama dengan protokol yang dibuka di browser (`http://` vs `https://`), dan folder `/htdocs/storage/framework/sessions/` writable.
- **Upload Gambar Soal Tidak Muncul:** Tidak perlu menjalankan `storage:link` — gambar soal di `/htdocs/storage/app/public/questions/` otomatis disajikan melalui route fallback `/storage/{path}`.
