# Panduan Menjalankan CBT Sekolah di Windows Localhost

Panduan lengkap menjalankan sistem **CBT Sekolah (Laravel 13 + Livewire + REST API + Flutter)** dari nol di Windows 10/11.

---

## 1. Prasyarat di Windows
- **PHP 8.3+** (disarankan Laragon PHP 8.3.16 di `C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64` dengan ekstensi `gd`, `pdo_mysql`, `zip`, `mbstring`, `intl`, `openssl`, `curl`, `fileinfo` aktif).
- **MySQL 8 / MariaDB 10.4+** aktif pada port `3306` (Laragon atau XAMPP).
- **Composer 2.8+** dan **Node.js 22+ / npm**.
- **Flutter SDK** (untuk aplikasi mobile di `./mobile-flutter`).

---

## 2. Persiapan Database & Backend Laravel (`./backend-laravel`)

Buka PowerShell di folder proyek:

```powershell
# Pastikan PHP 8.3 Laragon diprioritaskan di PATH sesi ini
$env:PATH = "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64;" + $env:PATH

cd D:\INFORMATICS\FREELANCE\cbt-sekolah-antigravity-pack\backend-laravel

# 1. Pastikan database cbt_sekolah tersedia, lalu jalankan migrasi & seeder demo (termasuk 10 soal simulasi 10 menit)
php artisan migrate:fresh --seed

# 2. Pastikan storage symlink terhubung (untuk gambar soal & opsi terkompresi)
php artisan storage:link

# 3. Build aset frontend (Tailwind CSS + Chart.js + KaTeX offline)
npm install
npm run build
```

---

## 3. Akun Demo & Data Simulasi Ujian (Siap Pakai)

| Role | Email / NISN | Password / Token | Keterangan |
| :--- | :--- | :--- | :--- |
| **Super Admin (Admin CBT)** | `admin@cbt.local` | `password` | Kelola multi-sekolah (NPSN), pantauan bank soal & laporan lintas sekolah |
| **Admin Sekolah** | `adminsekolah@cbt.local` | `password` | Sekolah Demo NPSN `235432423`, TA Aktif `2025/2026 Genap` |
| **Guru (Wali Kelas VII A & Pengawas)** | `guru@cbt.local` | `password` | `Sari Anggraini` — akses Buat Soal, Jadwal Mengawas, Monitoring, Koreksi Essay, Data Murid & Nilai Murid |
| **Guru 2 (Wali Kelas II A)** | `guru2@cbt.local` | `password` | `Budi Santoso` |
| **Murid Peserta Ujian (Kelas VII A)** | NISN `12121212` (`Angga`), `12121213` (`Nadia Putri`), `12121214` (`Rizky Pratama`) | Token `CBT26X` (atau klik **Generate Token** di Panel Pengawas) | Jadwal **Matematika Kelas VII A**, **10 soal lengkap 5 tipe**, durasi **10 menit**, KKM `75` |

---

## 4. Menjalankan Server Localhost / LAN

### Opsi A — Otomatis via `start-dev.ps1`
Dari root folder `D:\INFORMATICS\FREELANCE\cbt-sekolah-antigravity-pack`:

```powershell
# Jalankan sekali jika PowerShell memblokir skrip lokal
Set-ExecutionPolicy -Scope CurrentUser RemoteSigned

# Nyalakan Laravel Server (0.0.0.0:8000), Vite, dan Scheduler Auto-Submit sekaligus
.\start-dev.ps1
```

> **Catatan:** Jika default `php` di Windows masih mengarah ke PHP 8.2 (XAMPP), tambahkan `C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64` ke urutan teratas **System/User Environment Variables -> PATH**.

### Opsi B — Manual di PowerShell
```powershell
$env:PATH = "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64;" + $env:PATH
cd D:\INFORMATICS\FREELANCE\cbt-sekolah-antigravity-pack\backend-laravel

# Terminal 1: Web & API LAN Server
php artisan serve --host=0.0.0.0 --port=8000

# Terminal 2: Scheduler Auto-Submit Sesi Kedaluwarsa (berjalan tiap menit)
php artisan schedule:work
```

### Akses URL Penting
- **Halaman Login Web:** `http://127.0.0.1:8000/login`
- **Portal Ujian Murid (Web):** `http://127.0.0.1:8000/ujian/masuk`
- **Dokumentasi OpenAPI (Scramble):** `http://127.0.0.1:8000/docs/api`
- **API Ping Healthcheck:** `http://127.0.0.1:8000/api/v1/ping`

---

## 5. Koneksi Jaringan LAN untuk HP Android / Flutter
1. Cek IP Wi-Fi laptop di PowerShell dengan perintah `ipconfig` (ambil alamat **IPv4 Address**, misal `192.168.1.15`).
2. Jika HP fisik di satu Wi-Fi belum bisa mengakses port `8000`, jalankan PowerShell **Run as Administrator**:
   ```powershell
   New-NetFirewallRule -DisplayName "Laravel CBT Localhost 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow
   ```
3. Alamat server untuk Flutter:
   - **Android Emulator:** `http://10.0.2.2:8000`
   - **HP Android Fisik (1 Wi-Fi):** `http://<IP_LAPTOP>:8000`

---

## 6. Menjalankan Pengujian Otomatis
```powershell
$env:PATH = "C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64;" + $env:PATH
cd D:\INFORMATICS\FREELANCE\cbt-sekolah-antigravity-pack\backend-laravel
php artisan test
```
Seluruh rekaman video hasil pengujian E2E CRUD & simulasi ujian CBT (`.mp4`) tersimpan di folder `test-recordings/`.
